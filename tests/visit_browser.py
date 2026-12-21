"""Local HTTPS Chromium integration using only the temporary admin QA fixture."""
import base64
import csv
import zipfile
from xml.etree import ElementTree
import hashlib
import json
import os
import re
import http.client
import ssl
import sqlite3
import subprocess
import tempfile
import threading
from contextlib import ExitStack, closing
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path

from playwright.sync_api import expect, sync_playwright


def verify(directory, address, db, password, fixture_env):
    class Proxy(BaseHTTPRequestHandler):
        def log_message(self, *args):
            pass

        def do_GET(self):
            try:
                self.forward()
            except (BrokenPipeError, ConnectionResetError, ConnectionAbortedError, ssl.SSLEOFError):
                self.close_connection = True

        def forward(self):
            with closing(http.client.HTTPConnection(address, timeout=30)) as conn:
                headers = dict(self.headers)
                headers["Connection"] = "close"
                conn.request(self.command, self.path, self.rfile.read(int(self.headers.get("Content-Length", 0))), headers)
                result = conn.getresponse()
                self.send_response(result.status)
                for name, value in result.getheaders():
                    if name.lower() not in ("connection", "transfer-encoding"):
                        self.send_header(name, value)
                self.end_headers()
                self.wfile.write(result.read())

        do_POST = do_GET
        do_PUT = do_GET

    cert, key = Path(directory, "qa.crt"), Path(directory, "qa.key")
    config = Path(directory, "qa.cnf")
    config.write_text("[req]\ndistinguished_name=dn\n[dn]\n")
    subprocess.run([os.environ.get("QA_OPENSSL", "openssl"), "req", "-config", config, "-x509", "-newkey", "rsa:2048", "-nodes",
                    "-days", "1", "-subj", "/CN=localhost", "-keyout", key, "-out", cert],
                   check=True, stderr=subprocess.PIPE)
    pub = subprocess.check_output([os.environ.get("QA_OPENSSL", "openssl"), "pkey", "-in", key, "-pubout", "-outform", "DER"])
    pin = base64.b64encode(hashlib.sha256(pub).digest()).decode()
    tls = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    tls.load_cert_chain(cert, key)
    with ThreadingHTTPServer(("127.0.0.1", 0), Proxy) as proxy, closing(sqlite3.connect(db)) as data, sync_playwright() as engine, ExitStack() as cleanup:
        proxy.socket = tls.wrap_socket(proxy.socket, server_side=True)
        threading.Thread(target=proxy.serve_forever, daemon=True).start()
        cleanup.callback(proxy.shutdown)
        origin = f"https://127.0.0.1:{proxy.server_port}"
        browser = engine.chromium.launch(args=["--ignore-certificate-errors-spki-list=" + pin])
        def count():
            return data.execute("select count(*) from storefront_visits").fetchone()[0]

        for headers in [{"DNT": "1"}, {"Sec-GPC": "1"}, {"Purpose": "prefetch"}, {"User-Agent": "ExampleBot"}]:
            page = browser.new_page(user_agent=headers.pop("User-Agent", "QA Browser"), extra_http_headers=headers)
            assert page.goto(origin).ok
            assert count() == 0, headers
            page.close()
        buyer = browser.new_page(user_agent="QA Browser")
        assert buyer.goto(origin).ok
        def cookie():
            return next(x for x in buyer.context.cookies() if x["name"] == "market_visit")
        first = cookie()
        assert first["secure"] and first["httpOnly"] and first["sameSite"] == "Lax"
        assert "market_visit" not in buyer.evaluate("document.cookie")
        assert buyer.goto(origin + "/cart").ok
        assert cookie()["value"] == first["value"] and count() == 1
        with data:
            data.execute("update storefront_visits set started_at=datetime('now','-8 days'),seen_at=datetime('now','-31 minutes')")
        assert buyer.goto(origin).ok
        assert cookie()["value"] != first["value"] and count() == 2
        assert 1750 < cookie()["expires"] - buyer.evaluate("Date.now()/1000") <= 1805
        with data:
            data.execute("insert into seller_settlements(seller_account_id,created_by,status,net_minor,created_at,updated_at) values(1,1,'approved',875,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)")
            data.execute("insert into settlement_entries(seller_settlement_id,ledger_id,claimed_ledger_id) values(1,1,1)")
            data.execute("insert into seller_settlements(seller_account_id,created_by,status,net_minor,created_at,updated_at) values(1,2,'pending',1,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)")
            data.execute("insert into visit_quotes(visit_id,checkout_session_id) values(2,1)")
        other = browser.new_page(user_agent="QA Browser")
        assert other.goto(origin).ok and count() == 3
        with data:
            data.execute("update storefront_visits set started_at=datetime('now','-6 minutes'), seen_at=datetime('now','-5 minutes') where id=3")
        page = browser.new_page(user_agent="QA Browser")
        page.goto(origin + "/admin")
        page.get_by_label("Email").fill("staff@example.test")
        page.get_by_label("Password", exact=True).fill(password)
        page.get_by_role("button", name="Sign in").click()
        expect(page.get_by_role("heading", name="Overview")).to_be_visible()
        assert page.goto(origin).ok and count() == 3
        for width in (() if os.getenv("QA_FIELDS_ONLY") == "1" else (390, 768, 1440)):
            page.set_viewport_size({"width": width, "height": 850})
            assert page.goto(origin + "/admin").ok
            expect(page.get_by_text("Period comparison", exact=False)).to_contain_text("UTC")
            expect(page.get_by_text("People online", exact=False)).to_contain_text("\u00b7 1")
            expect(page.get_by_text("Coverage may be partial", exact=False)).to_be_visible()
            for label, stats in [("Selected period", "Visits 2 \u00b7 Converted 1 \u00b7 Conversion 50.00%"),
                                 ("Previous period", "Visits 1 \u00b7 Converted 0 \u00b7 Conversion 0.00%")]:
                expect(page.get_by_role("region", name=label)).to_contain_text(stats)
            assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
            for section, field in [("ledger", "event_key"), ("settlements", "seller_account_id"),
                                   ("payouts", "request_key"), ("payments", "provider_payment_id"),
                                   ("transactions", "provider_transaction_id"), ("adjustments", "kind"),
                                   ("issued-invoices", "number"), ("credit-notes", "number"),
                                   ("order-summaries", "number"), ("gst-review", "status"), ("seller-gst", "status")]:
                assert page.goto(origin + "/admin/finance/" + section).ok
                if section == "gst-review":
                    expect(page.locator("main")).to_contain_text("Review historical pricing")
                if section in ("issued-invoices", "credit-notes"):
                    expect(page.locator('input[name="seller_account_id"]')).to_be_visible()
                control = page.locator(f'input[name="{field}"]')
                expect(control).to_have_accessible_name(field.replace("_", " ").title())
                control.fill("99" if section == "settlements" else "qa-absent")
                with page.expect_navigation():
                    control.press("Enter")
                expect(page.get_by_text("No matching records.", exact=True)).to_be_visible()
                expect(page.get_by_role("link", name="Export filtered CSV")).to_have_attribute(
                    "href", re.compile(field + "=" + control.input_value()))
                assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
            assert page.goto(origin + "/admin/settlements/1").ok
            expect(page.get_by_text("Ledger total and claims match this statement.")).to_be_visible()
            expect(page.get_by_text("Review required. Ledger entries", exact=False)).to_be_visible()
            expect(page.locator('select[name=status] option[value=approved]')).to_have_count(0)
            with page.expect_download() as statement:
                page.get_by_role("link", name="Statement #1 CSV").click()
            with open(statement.value.path(), encoding="utf-8-sig", newline="") as stream:
                lines = list(csv.DictReader(stream))
                assert len(lines) == 1 and lines[0]["net_minor"] == "875"
            for resource, term, column, prefix in [("orders", "QA-MESSAGE", "order_number", ""),
                                                    ("products", "Browser", "name", "Catalogue ")]:
                for search, expected in [(term, 2), ("unknown", 1)]:
                    assert page.goto(origin + "/admin/" + resource + "?search=" + search).ok
                    for ext in ("csv", "xlsx"):
                        with page.expect_download() as download:
                            page.get_by_role("link", name=prefix + ext.upper(), exact=True).click()
                        path = download.value.path()
                        if ext == "csv":
                            with open(path, encoding="utf-8-sig", newline="") as stream:
                                rows = list(csv.reader(stream))
                        else:
                            with zipfile.ZipFile(path) as workbook:
                                sheet = ElementTree.fromstring(workbook.read("xl/worksheets/sheet1.xml"))
                                rows = [["".join(cell.itertext()) for cell in row] for row in sheet.findall(".//{*}row")]
                        assert len(rows) == expected and column in rows[0]
                        assert not any("address" in field for field in rows[0])
                        if expected == 2:
                            assert term in rows[1][rows[0].index(column)]
            assert page.goto(origin + "/admin/vouchers").ok
            page.get_by_text("Create voucher draft", exact=True).click()
            recipient = f"fixture-{width}@example.test"
            page.get_by_label("Recipient email").fill(recipient)
            page.get_by_label("Value in paise").fill(str(width))
            page.get_by_label("Planned issue date").fill("2030-01-10")
            page.get_by_label("Expiry date (optional)").fill("2030-02-10")
            page.locator("details[open] input[name=current_password]").fill(password)
            page.get_by_role("button", name="Save draft", exact=True).click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            expect(page.get_by_role("status")).to_have_text("Voucher draft saved. Redemption remains disabled.")
            expect(page.locator("main")).to_contain_text(f"Face value {width} / Unused draft amount {width}")
            expect(page.locator("main")).to_contain_text("2030-01-10 through 2030-02-10")
            assert recipient not in page.content()
            saved = data.execute("select recipient,currency,enabled from gift_vouchers where value_minor=?", (width,)).fetchone()
            assert saved[0] != recipient and saved[1:] == ("INR", 0)
            assert data.execute("select count(*) from marketplace_audits where action='admin.voucher.draft' and actor_id=1").fetchone()[0] == data.execute("select count(*) from gift_vouchers").fetchone()[0]
            print("HTTPS analytics and finance passed", width)
        with data:
            for position, label in enumerate(["Format preference", "Reading preference"], start=1):
                data.execute("insert into customer_fields(context,label,kind,choices,required,active,position) values('profile',?,'text','[]',0,1,?)", (label, position))
        user = browser.new_page(viewport={"width": 390, "height": 850})
        user.goto(origin)
        token = user.evaluate("""async password => {
            const response = await fetch('/api/v1/auth/login', {method:'POST',
                headers:{'Content-Type':'application/json','Accept':'application/json'},
                body: JSON.stringify({login:'author@example.test',password})})
            if (!response.ok) return false
            sessionStorage.setItem('marketplace_access_token', (await response.json()).data.access_token)
            return true
        }""", password)
        assert token
        user.goto(origin + "/account/profile")
        user.get_by_label("First name").fill("Reader")
        user.get_by_label("Reading preference").fill("Monthly")
        user.get_by_role("button", name="Save profile").click()
        expect(user.get_by_text("Profile saved.", exact=True)).to_be_visible()
        page.goto(origin + "/admin/customer-fields")
        for width, active in [(390, False), (768, True), (1440, True)]:
            page.set_viewport_size({"width": width, "height": 850})
            user.set_viewport_size({"width": width, "height": 850})
            box = page.locator("main details").filter(has_text="Reading preference")
            box.locator("summary").click()
            box.get_by_label("Display order").fill("0")
            box.locator("select[name=required]").select_option("1")
            box.locator("select[name=active]").select_option("1" if active else "0")
            box.get_by_role("button", name="Update field").click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            expect(page.get_by_role("status")).to_have_text("Customer field saved.")
            user.reload()
            expect(user.get_by_label("Format preference")).to_be_visible()
            if active:
                answer = user.get_by_label("Reading preference (required)", exact=True)
                expect(answer).to_have_value("Monthly")
                assert answer.evaluate("(el) => el.required")
                assert answer.bounding_box()["y"] <= user.get_by_label("Format preference").bounding_box()["y"]
            else:
                expect(user.get_by_label("Reading preference")).to_have_count(0)
                user.get_by_role("button", name="Save profile").click()
                expect(user.get_by_text("Profile saved.", exact=True)).to_be_visible()
        print("Profile field retirement, preservation, ordering and requirement passed")
        with data:
            for sku, reserved in [("qa-ready", 1), ("qa-reserved", 3)]:
                variant = data.execute("insert into product_variants(product_id,name) values(1,?)", (sku,))
                offer = data.execute("insert into seller_offers(seller_account_id,product_variant_id,seller_sku,price,status) values(1,?,?,10,'active')", (variant.lastrowid, sku))
                data.execute("insert into inventory_items(seller_offer_id,quantity_on_hand,quantity_reserved,quantity_damaged) values(?,4,?,1)", (offer.lastrowid, reserved))
            data.execute("insert into order_items(seller_order_id,product_variant_id,product_name,seller_name,seller_sku,quantity,unit_price,line_total) values(1,?,'Sample book','Sample Books','qa-reserved',10,1,10)", (variant.lastrowid,))
            for state in ["requested", "accepted", "refunded"]:
                case = data.execute("insert into order_adjustments(seller_order_id,requested_by,kind,status,previous_status,amount_minor,shipping_minor,lines,created_at,updated_at) values(1,2,'return',?,'delivered',100,0,?,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)", (state, json.dumps({"1":{"quantity":1,"amount_minor":100}}) if state == "refunded" else "[]"))
                data.execute("insert into adjustment_events(order_adjustment_id,actor_id,status,reason,created_at) values(?,2,?,'Original fixture reason',CURRENT_TIMESTAMP)", (case.lastrowid, state))
            number = data.execute("select order_number from orders where id=1").fetchone()[0]
            document = {"order": number, "key": f"credit-{case.lastrowid}", "number": "QA-CN", "type": "Credit note",
                        "total": 100, "groups": [{"number": "QA-S1", "amount": 100, "shipping": 0, "freight": [],
                        "rows": [{"amount": 100, "parts": {"cgst": 0, "sgst": 0, "utgst": 0, "igst": 12}}]}]}
            encrypt = r"""require 'vendor/autoload.php';
                $cipher = new Illuminate\Encryption\Encrypter(base64_decode(substr(getenv('APP_KEY'), 7)), 'AES-256-CBC');
                echo $cipher->encryptString(stream_get_contents(STDIN));"""
            snapshot = subprocess.check_output(["php", "-r", encrypt], input=json.dumps(document),
                                               text=True, env=fixture_env)
            for version, reference, payload in [(1, "QA-CN", snapshot), (2, "QA-BAD", "unreadable")]:
                data.execute("insert into invoice_versions(order_id,seller_order_id,document_key,version,number,snapshot,created_at) values(1,1,?,?,?,?,CURRENT_TIMESTAMP)",
                             (document["key"], version, reference, payload))
        staff = browser.new_page(user_agent="QA Browser")
        staff.goto(origin)
        assert staff.evaluate("""async password => {
            const response = await fetch('/api/v1/auth/login',{method:'POST',
                headers:{'Content-Type':'application/json','Accept':'application/json'},
                body:JSON.stringify({login:'staff@example.test',password})})
            if (!response.ok) return false
            sessionStorage.setItem('marketplace_access_token',(await response.json()).data.access_token)
            return true
        }""", password)
        for width in (390, 768, 1440):
            page.set_viewport_size({"width":width,"height":850})
            staff.set_viewport_size({"width":width,"height":850})
            user.set_viewport_size({"width":width,"height":850})
            page.goto(origin + "/admin/finance/credit-notes?seller_account_id=1")
            matched = page.get_by_role("row").filter(has_text="QA-CN")
            expect(matched).to_contain_text("Credit amount matched")
            expect(matched.get_by_role("cell", name="12", exact=True)).to_be_visible()
            expect(page.get_by_role("row").filter(has_text="QA-BAD")).to_contain_text("Review credit history")
            assert snapshot not in page.content()
            assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
            page.goto(origin + "/admin/settings")
            page.get_by_text("Stock and order display labels, returns and actions", exact=True).click()
            for key, label in {"in_stock":"Stock available", "out_of_stock":"Nothing available", "return_requested":"Review pending", "return_accepted":"Awaiting parcel",
                               "return_refunded":"Case complete", "refund_completed":"Refund recorded",
                               "pending_payment":"Awaiting payment"}.items():
                page.locator(f'input[name="display_labels[{key}][label]"]').fill(label)
            page.locator('input[name="display_labels[pending_payment][description]"]').fill("Check order")
            page.locator('select[name="display_labels[pending_payment][active]"]').select_option("0" if width == 768 else "1")
            page.locator('input[name="display_labels[in_stock][position]"]').fill("9" if width == 768 else "0")
            page.locator('input[name="display_labels[out_of_stock][position]"]').fill("1")
            for key in ["arrival","faulty","order_error","other","wrong_item"]:
                page.locator(f'select[name="return_reasons[{key}]"]').select_option("disabled" if width == 768 else "required")
            page.get_by_label("Current password").fill(password)
            page.get_by_role("button", name="Save settings").click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            expect(page.get_by_role("status")).to_have_text("Marketplace settings saved.")
            user.goto(origin + "/account/orders/1")
            orders = user.locator("[data-orders]")
            expect(orders).to_contain_text("Pending payment" if width == 768 else "Awaiting payment / Check order")
            reasons = orders.evaluate("el => JSON.parse(el.dataset.returnReasons)")
            if width == 768:
                assert not reasons
                expect(orders).not_to_contain_text("Check order")
            else:
                assert set(reasons) == {"arrival","faulty","order_error","other","wrong_item"}
                assert all(item["details"] for item in reasons.values())
            staff.goto(origin + "/account/cancellations")
            cases = staff.locator("[data-adjustments]")
            for text in ["Review pending", "Awaiting parcel", "Case complete Refund recorded", "Original fixture reason"]:
                expect(cases).to_contain_text(text)
            assert data.execute("select count(*) from adjustment_events").fetchone()[0] == 3
            page.goto(origin + "/admin/inventory")
            expect(page.locator("main")).to_contain_text("Stock available")
            expect(page.locator("main")).to_contain_text("Nothing available")
            options = page.locator('select[name="state"] option').all_text_contents()
            labels = ["Stock available", "Nothing available"]
            assert options[1:3] == (labels[::-1] if width == 768 else labels)
            page.get_by_label("Stock status").select_option("available")
            page.get_by_role("button", name="Filter inventory").click()
            expect(page.locator("main")).to_contain_text("qa-ready")
            expect(page.locator("main")).not_to_contain_text("qa-reserved")
            page.goto(origin + "/admin/inventory?state=empty")
            expect(page.locator("main")).to_contain_text("qa-reserved")
            expect(page.locator("main")).not_to_contain_text("qa-ready")
            if width == 390:
                page.goto(origin + "/admin/locations")
                page.get_by_text("New location", exact=True).click()
                for name, value in {"code":"branch","name":"Seller branch","seller_account_id":"1","address":"Test Street",
                                    "hours":"Weekdays","contact":"desk@example.test","current_password":password}.items():
                    page.locator(f'details[open] input[name="{name}"]').fill(value)
                page.locator("details[open] select[name=active]").select_option("1")
                page.get_by_role("button", name="Save location").click()
                page.get_by_role("button", name="Confirm", exact=True).click()
                expect(page.get_by_role("status")).to_have_text("Location saved.")
            page.goto(origin + "/admin/locations?seller=1")
            page.get_by_text("Seller branch / branch / Active").click()
            expect(page.get_by_text("Seller #1", exact=True)).to_be_visible()
            page.goto(origin + "/locations")
            expect(page.get_by_role("heading", name="Seller branch")).to_be_visible()
            print("Order and return display settings passed", width)
        from pypdf import PdfReader
        with data:
            data.execute("insert into order_status_history(order_id,to_status,source,created_at) values(1,'confirmed','qa',CURRENT_TIMESTAMP)")
            data.execute("insert into carts(user_id,status) values(2,'converted')")
            data.execute("insert into checkout_sessions(public_id,user_id,cart_id,subtotal,grand_total,pricing_snapshot,expires_at) values('00000000-0000-4000-8000-000000000002',2,2,10,10,'{}',CURRENT_TIMESTAMP)")
            data.execute("insert into orders(order_number,user_id,checkout_session_id,payment_method,subtotal,grand_total,shipping_address_snapshot,placed_at,created_at) values('QA-OTHER',2,2,'cod',10,10,'{}',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)")
            document.update(issued="2026-12-21", placed="2026-12-20", original="QA-INVOICE", original_date="2026-12-21",
                            address=dict(recipient_name="Fixture recipient", address_line_1="Test lane", city="Test city", state="Test state", postal_code="000000"))
            group = document["groups"][0]
            group.update(seller="Sample Books", gstin=None, seller_address="Fixture address")
            row = group["rows"][0]
            row.update(name="Sample book", units=1, unit=100, hsn="QA", rate=None, mode="inclusive")
            row["parts"]["discount"] = 0
            def issue(payload, version):
                encrypted = subprocess.check_output(["php", "-r", encrypt], input=json.dumps(payload), text=True, env=fixture_env)
                data.execute("insert into invoice_versions(order_id,seller_order_id,document_key,version,number,snapshot,created_at) values(1,1,?,?,?,?,CURRENT_TIMESTAMP)",
                             (payload["key"], version, payload["number"], encrypted))
            group["rows"] = {"1": row}
            invoice = dict(document, key="invoice-1", type="GST invoice", number="QA-INVOICE", total=1000)
            invoice.pop("original")
            invoice["groups"] = [dict(group, amount=1000, rows={"1":dict(row, amount=1000, units=10, parts=dict(row["parts"], igst=120))})]
            issue(invoice, 1)
        page.goto(origin + "/admin/orders")
        page.locator("summary").filter(has_text="QA-MESSAGE").click()
        def post_document(order_id):
            return page.evaluate("""async id => {
                const form = document.querySelector('input[name=credit_id]').form;
                const response = await fetch('/admin/orders/'+id+'/document', {method:'POST',body:new FormData(form)});
                return response.status;
            }""", order_id)
        assert post_document(1) == 409
        assert post_document(2) == 404
        with data:
            document["number"] = "QA-CREDIT"
            issue(document, 3)
        def versions():
            return data.execute("select id,snapshot from invoice_versions order by id").fetchall()
        before = versions()
        for width in (390, 768, 1440):
            page.set_viewport_size({"width":width,"height":850})
            for label, filename, amount in [("Download seller invoice","QA-INVOICE.pdf","Total INR 10.00"),
                                            (f"Download credit note #{case.lastrowid}","QA-CREDIT.pdf","Credit INR 1.00")]:
                with page.expect_download(timeout=15000) as pending:
                    page.get_by_role("button", name=label, exact=True).click()
                pdf = pending.value
                assert pdf.suggested_filename == filename
                content = " ".join(PdfReader(pdf.path()).pages[0].extract_text().split())
                assert amount in content and "QA-MESSAGE" in content and "QA-OTHER" not in content
                if filename == "QA-CREDIT.pdf":
                    assert "QA-INVOICE" in content
            page.goto(origin + "/admin/finance/invoice-gst?seller_account_id=1")
            expect(page.locator("main")).to_contain_text("Invoice GST 120 ? Credited GST 12 ? Net GST 108 paise")
            assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
            with page.expect_download() as report:
                page.get_by_role("link", name="Export filtered CSV").click()
            with open(report.value.path(), encoding="utf-8-sig", newline="") as stream:
                rows = list(csv.DictReader(stream))
                assert len(rows) == 1 and rows[0]["net_igst_minor"] == "108" and rows[0]["net_amount_minor"] == "900"
            page.goto(origin + "/admin/orders")
            page.locator("summary").filter(has_text="QA-MESSAGE").click()
            print("Seller GST reconciliation, export and PDFs passed", width)
        assert before == versions()
        accesses = data.execute("select entities from marketplace_audits where action='admin.document.access' and actor_id=1 order by id").fetchall()
        assert [json.loads(r[0]) for r in accesses] == [{"order":1,"seller_order_id":1},{"order":1,"seller_order_id":1,"credit_id":case.lastrowid}]*3
        browser.close()



if __name__ == "__main__":
    from admin_browser import run
    with tempfile.TemporaryDirectory(prefix="visit-qa-") as folder:
        run(folder, analytics=True)
