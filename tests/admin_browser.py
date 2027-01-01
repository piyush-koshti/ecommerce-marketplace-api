"""Run from the API directory after building Vite assets. Requires Playwright Chromium."""
import base64
from contextlib import closing
import csv
import zipfile
from xml.etree import ElementTree
import os
import re
import secrets
import socket
import sqlite3
import subprocess
import tempfile
from pathlib import Path

from playwright.sync_api import sync_playwright, expect


def check_campaign(page, origin, password, env):
    page.locator('[data-filter-toggle]').click()
    page.locator('select[name=topic]').select_option(label="marketing")
    page.get_by_role("button", name="Load settings").click()
    expect(page.get_by_text("Draft email preview only.", exact=False)).to_be_visible()
    page.get_by_label("Template name").fill("Reader email")
    page.get_by_label("Email subject").fill("Hello :name")
    expect(page.locator("[data-subject-preview]")).to_have_text("Hello Sample customer")
    html = page.locator("textarea[name=html_body]")
    html.fill("<img src=x>")
    assert page.locator("[data-html-preview] img").count() == 0
    html.fill("<p>Hello :name. Preferences :link</p>")
    expect(page.locator("[data-html-preview] p")).to_have_text("Hello Sample customer. Preferences https://example.test/preview")
    page.locator("textarea[name=body]").fill("Hello :name. Preferences :link")
    expect(page.locator("[data-template-preview]")).to_have_text("Hello Sample customer. Preferences https://example.test/preview")
    page.get_by_label("Current password").first.fill(password)
    page.get_by_role("button", name="Save template").click()
    page.get_by_role("button", name="Confirm", exact=True).click()
    expect(page.get_by_text("Template version saved. No message sent.", exact=True)).to_be_visible()
    page.goto(origin + "/admin/marketing")
    page.get_by_role("link", name="Campaign drafts").click()
    page.get_by_role("link", name="Add New campaign draft").click()
    page.get_by_label("Campaign name").fill("Browser campaign")
    page.get_by_label("Current password").fill(password)
    page.get_by_role("button", name="Save draft", exact=True).click()
    page.get_by_role("button", name="Confirm", exact=True).click()
    expect(page.get_by_text("Campaign draft saved.")).to_be_visible()
    page.locator("tbody .admin-more summary").click()
    page.locator("tbody input[name=current_password]").fill(password)
    page.get_by_role("button", name="Test in memory").click()
    page.get_by_role("button", name="Confirm", exact=True).click()
    expect(page.get_by_text("Test captured in memory. No external message sent.")).to_be_visible()
    page.locator("tbody .admin-more summary").click()
    page.locator("tbody input[name=current_password]").fill(password)
    page.get_by_label("Eligible customer ID for queue test").fill("2")
    page.get_by_role("button", name="Queue simulation").click()
    page.get_by_role("button", name="Confirm", exact=True).click()
    expect(page.get_by_text("Simulation queued (1)", exact=True)).to_be_visible()
    with closing(sqlite3.connect(env["DB_DATABASE"])) as qa:
        pending = qa.execute("select queue,payload from jobs").fetchall()
        if len(pending) != 1 or "DeliverOrderNotice" not in pending[0][1]:
            raise AssertionError("Expected only the campaign test job")
        assert qa.execute("select channel,status from notice_deliveries").fetchall() == [("campaign_test", "queued")]
    subprocess.run(["php", "artisan", "queue:work", "database", "--once", "--queue=" + pending[0][0],
                    "--no-interaction", "--quiet"], env=env, check=True, timeout=120)
    page.reload()
    expect(page.get_by_text("Captured in memory (1)", exact=True)).to_be_visible()
    with closing(sqlite3.connect(env["DB_DATABASE"])) as qa, qa:
        assert qa.execute("select count(*) from campaign_simulation_receipts").fetchone()[0] == 1
        assert qa.execute("update notice_deliveries set status='review' where channel='campaign_test' and status='simulated'").rowcount == 1
    page.reload()
    for width in (768, 1440, 390):
        page.set_viewport_size({"width": width, "height": 850})
        expect(page.get_by_role("button", name="Check capture receipt")).to_be_visible()
        assert page.evaluate("document.documentElement.scrollWidth<=innerWidth")
    page.get_by_label("Current password for simulation").fill(password)
    page.get_by_role("button", name="Check capture receipt").click()
    page.get_by_role("button", name="Confirm", exact=True).click()
    expect(page.get_by_text("Captured in memory (1)", exact=True)).to_be_visible()
    with closing(sqlite3.connect(env["DB_DATABASE"])) as qa:
        assert qa.execute("select status,attempts from notice_deliveries").fetchall() == [("simulated",1)]
        assert qa.execute("select count(*) from jobs").fetchone()[0] == 0


def check_admin_navigation(page):
    catalogue = page.locator('#administration details').filter(has_text='Catalogue').first
    expect(catalogue).to_have_attribute('open', '')
    assert catalogue.locator('a').all_text_contents() == ['Categories', 'Products', 'Brands', 'Attributes', 'Inventory', 'Storefront content']
    operations = page.locator('#administration details').filter(has_text='Operations').first
    assert operations.locator('a').all_text_contents() == ['Customers', 'Orders', 'Sellers', 'Order Statuses', 'Shipping rules', 'GST rules', 'Support', 'Coupons']
    account = page.locator('#account-menu summary')
    heading = page.locator('h1').first
    top = heading.bounding_box()['y']
    account.press('ArrowDown')
    expect(page.locator('#account-panel a')).to_be_focused()
    expect(account).to_have_attribute('aria-expanded', 'true')
    assert heading.bounding_box()['y'] == top
    page.keyboard.press('Escape')
    expect(account).to_be_focused()
    account.click()
    heading.click()
    expect(account).to_have_attribute('aria-expanded', 'false')


def check_workspace(browser, origin, password, db):
    cover = Path(db).parent / 'storage/app/public/products/1/journal.png'
    cover.parent.mkdir(parents=True, exist_ok=True)
    art = browser.new_page(viewport={'width': 180, 'height': 220})
    art.set_content('<body style="margin:0;background:#15415b;color:#fff3cd;text-align:center;border-left:10px solid #09253e;padding-top:35px;font:22px Georgia">TRAVEL<br>JOURNAL<div style="margin:22px auto;width:68px;height:68px;background:#eeac55;border-radius:50%"></div></body>')
    art.screenshot(path=cover)
    art.close()
    output = Path('storage/app/admin-qa/final-ui/after')
    output.mkdir(parents=True, exist_ok=True)
    with closing(sqlite3.connect(db)) as connection, connection:
        connection.execute(
            "insert into order_items(seller_order_id,product_variant_id,product_name,variant_name,seller_name,"
            "seller_sku,quantity,unit_price,line_total,tax_snapshot) values(1,1,'Travel journal','Blue / A5',"
            "'Sample Books','JOURNAL-A5',1,10,10,'{}')"
        )

        connection.execute("insert into product_media(product_id,path,mime_type,size_bytes,alt_text) values(1,'products/1/journal.png','image/png',?,'Journal cover')", (cover.stat().st_size,))
        connection.execute("update orders set status='confirmed' where id=1")
        connection.execute("update products set status='approved' where id=1")
        connection.execute("update product_variants set name='Blue / A5',is_active=1 where id=1")
        connection.execute("insert into seller_offers(seller_account_id,product_variant_id,seller_sku,price,status) values(1,1,'JOURNAL-A5',15,'active')")
        connection.execute("insert into inventory_items(seller_offer_id,quantity_on_hand,low_stock_threshold) values(1,3,4)")
        connection.execute("update order_items set seller_offer_id=1 where id=1")

    def capture(page, name):
        for width in (1440, 1024, 768, 390):
            page.set_viewport_size({"width": width, "height": 900})
            page.evaluate("() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))")
            if name in ('Catalogue', 'Operations'):
                if not page.locator('#administration').is_visible():
                    page.locator('#toggle-navigation').click()
                group = page.locator('#administration details').filter(has_text=name).first
                if not group.evaluate('element => element.open'):
                    group.locator('summary').click()
            if name == 'account':
                trigger = page.locator('#account-menu summary')
                header = page.locator('#main > header')
                geometry = header.bounding_box()
                top = page.locator('h1').first.bounding_box()['y']
                page.screenshot(path=output / f'{width}-closed.png', full_page=True)
                trigger.press('ArrowDown')
                expect(page.locator('#account-panel a')).to_be_focused()
                assert geometry == header.bounding_box()
                assert top == page.locator('h1').first.bounding_box()['y']
                panel = page.locator('#account-panel').bounding_box()
                assert 0 <= panel['x'] <= width - panel['width']
            assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), (name, width)
            page.screenshot(path=output / f'{width}-{name}.png', full_page=True)
            if name == 'account':
                page.keyboard.press('ArrowDown')
                expect(page.locator('#account-panel button')).to_be_focused()
                page.keyboard.press('Escape')
                expect(trigger).to_be_focused()
            if page.locator('#navigation-drawer[open]').count():
                page.keyboard.press('Escape')

    page = browser.new_page()
    page.set_default_timeout(60000)
    page.goto(origin + '/admin')
    page.get_by_label('Email').fill('staff@example.test')
    page.get_by_label('Password', exact=True).fill(password)
    page.get_by_role('button', name='Sign in').click()
    expect(page.get_by_role('heading', name='Overview')).to_be_visible(timeout=30000)
    check_admin_navigation(page)
    expect(page.locator('#toggle-navigation')).to_be_hidden()
    sidebar = page.locator('aside').first
    expanded = sidebar.bounding_box()['width']
    page.locator('#sidebar-size').click()
    assert sidebar.bounding_box()['width'] < expanded
    page.reload(wait_until='networkidle')
    expect(page.locator('#sidebar-size')).to_have_attribute('aria-expanded', 'false')
    page.locator('#administration a').first.focus()
    expect(page.locator('#sidebar-tip')).to_have_text('Overview')
    page.locator('#administration a').filter(has_text='Products').first.hover()
    expect(page.locator('#sidebar-tip')).to_have_text('Products')
    page.screenshot(path=output / 'compact.png')
    page.locator('#sidebar-size').click()
    cards = page.locator('dt a')
    assert cards.count() >= 13
    expect(cards.filter(has_text='Orders / confirmed')).to_have_attribute('href', origin + '/admin/orders?status=confirmed')
    for card in cards.all():
        destination = page.context.request.get(card.get_attribute('href'), max_redirects=0)
        assert destination.status == 200, (card.inner_text(), destination.status)
    for section in ('Catalogue', 'Operations', 'account'):
        capture(page, section)
    page.goto(origin + '/admin/orders/1', wait_until='networkidle')
    expect(page.locator('#administration details[open] summary')).to_have_text('Operations')
    expect(page.locator('#administration a[aria-current]')).to_have_text('Orders')
    expect(page.locator('#main')).to_contain_text('JOURNAL-A5')
    capture(page, 'admin-order')
    page.close()

    page = browser.new_page()
    page.set_default_timeout(60000)
    login = page.request.post(origin + '/api/v1/auth/login', data={'login': 'author@example.test', 'password': password})
    assert login.ok
    page.goto(origin + '/account')
    page.evaluate("token => sessionStorage.setItem('marketplace_access_token', token)", login.json()['data']['access_token'])
    page.reload(wait_until='networkidle')
    recent = page.locator('[data-account-page] a[href$="/account/orders/1"]')
    expect(recent).to_be_visible()
    capture(page, 'dashboard')
    page.locator('.account-actions a[href$="/account/orders"]').click()
    page.fill('[data-order-search] [name=q]', 'missing')
    page.get_by_text('Find orders', exact=True).click()
    page.wait_for_selector('text=No matching orders')
    page.get_by_text('Clear filters', exact=True).click()
    expect(page.locator('.order-row')).to_contain_text('Travel journal')
    expect(page.locator('a.order-product img')).to_be_visible()
    assert page.locator('a.order-product img').evaluate('image => image.decode().then(() => image.naturalWidth > 0)')
    capture(page, 'orders')
    expect(page.locator('.order-product')).to_have_attribute('href', origin + '/products/browser-fixture')
    page.locator('[data-reorder] button').dblclick()
    expect(page.locator('[data-reorder] [role=status]')).to_contain_text('In your bag: 1')
    expect(page.locator('#toast-region')).to_contain_text('Added to your bag')
    expect(page.locator('[data-cart-count]').first).to_have_text('1')
    page.keyboard.press('Escape')
    page.locator('.order-row a.button').click()
    expect(page.locator('[data-orders]')).to_contain_text('JOURNAL-A5')
    expect(page.locator('a.order-product img')).to_be_visible()
    capture(page, 'detail')
    expect(page.locator('.order-product')).to_have_attribute('href', origin + '/products/browser-fixture')
    page.locator('[data-reorder] button').click()
    expect(page.locator('[data-cart-count]').first).to_have_text('2')
    page.goto(origin + '/seller', wait_until='networkidle')
    expect(page.locator('[data-register]')).to_be_visible()
    capture(page, 'registration')
    with closing(sqlite3.connect(db)) as connection, connection:
        connection.execute("insert into seller_users(user_id,seller_account_id,membership_role) values(2,1,'owner')")
    page.reload(wait_until='networkidle')
    page.wait_for_selector('text=Order activity')
    capture(page, 'approved')
    check_staff_pagination(page, db, origin)
    page.close()


def check_staff_pagination(page, db, origin):
    with closing(sqlite3.connect(db)) as connection, connection:
        connection.execute("update seller_users set membership_role='staff',permissions=? where seller_account_id=1 and user_id=2", ('["orders.view","products.view"]',))
        for n in range(2, 22):
            connection.execute("insert into carts(user_id,status) values(2,'converted')")
            cart=connection.execute("select last_insert_rowid()").fetchone()[0]
            connection.execute("insert into checkout_sessions(public_id,user_id,cart_id,subtotal,grand_total,pricing_snapshot,expires_at) values(?,2,?,10,10,'{}',CURRENT_TIMESTAMP)",(f'00000000-0000-4000-8000-{n:012}',cart))
            checkout=connection.execute("select last_insert_rowid()").fetchone()[0]
            connection.execute("insert into orders(order_number,user_id,checkout_session_id,payment_method,subtotal,grand_total,shipping_address_snapshot,placed_at,created_at) values(?,2,?,'cod',10,10,'{}',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)",(f'QA-ORDER-{n}',checkout))
            connection.execute("insert into seller_orders(order_id,seller_account_id,seller_order_number,created_at) values(?,1,?,CURRENT_TIMESTAMP)",(n,f'QA-S{n}'))
    page.goto(origin + '/seller', wait_until='networkidle')
    assert page.locator('[data-workspace] article').count() == 4
    assert not page.locator('a[href="#finance"]').is_visible()
    page.click('a[href="#orders"]')
    expect(page.locator('[data-workspace] article')).to_have_count(15, timeout=20000)
    page.click('[data-workspace] [data-action=page]')
    expect(page.locator('[data-workspace] article')).to_have_count(6, timeout=20000)
    page.click('a[href="#catalogue"]')
    page.wait_for_selector('[data-workspace] h2')
    assert not page.locator('[data-workspace] [data-product]').count()
    page.goto(origin + '/account/orders', wait_until='networkidle')
    expect(page.locator('.order-row')).to_have_count(20)
    page.locator('[data-orders]').get_by_text('Next',exact=True).click()
    expect(page.locator('.order-row')).to_have_count(1, timeout=20000)
    assert 'QA-MESSAGE' in page.locator('.order-row').inner_text()


def check(page, origin, password, width, env):
    page.set_viewport_size({"width": width, "height": 850})
    page.goto(origin + "/admin")
    expect(page).to_have_url(origin + "/admin/login")
    page.get_by_label("Email").fill("staff@example.test")
    page.get_by_label("Password", exact=True).fill(password)
    page.get_by_role("button", name="Sign in").click()
    expect(page.get_by_role("heading", name="Overview")).to_be_visible()
    check_admin_navigation(page)
    for label, count in {"Orders": "1", "Customers": "1", "Sellers": "1", "Sellers / approved": "1",
                         "Sellers / pending review": "0", "Products / pending review": "1" if width == 390 else "0",
                         "Open returns": "0", "Requested payouts": "0", "Low-stock offers": "0"}.items():
        card = page.locator("dt").filter(has_text=re.compile("^" + re.escape(label) + "$"))
        expect(card.locator("xpath=following-sibling::dd")).to_have_text(count)
    for name, orders in [("Selected period", 1), ("Previous period", 0)]:
        period = page.get_by_role("region", name=name, exact=True)
        expect(period).to_contain_text(f"Orders {orders}")
        if orders:
            expect(period).to_contain_text("INR 1.25")
        else:
            expect(period).to_contain_text("No commission records for this period.")
    expect(page.locator("meter[aria-label^='Order count']")).to_have_attribute("value", "1")
    menu = page.get_by_role("button", name="Menu", exact=True)
    def open_navigation():
        if not page.locator('#administration').is_visible():
            menu.click()

    def navigate(label):
        open_navigation()
        target = page.locator('#administration a').filter(has_text=re.compile(r'^' + re.escape(label) + r'$'))
        if not target.is_visible():
            target.locator('..').locator('summary').click()
        target.click()

    if width >= 1024:
        expect(page.locator('#toggle-navigation')).to_be_hidden()
        page.locator('#sidebar-size').click()
        expect(page.locator('aside.compact')).to_be_visible()
        expect(page.locator('#administration')).to_be_visible()
        page.locator('#sidebar-size').click()
        expect(page.locator('#sidebar-size')).to_have_attribute('aria-expanded', 'true')
    open_navigation()
    expect(page.locator('#administration [aria-current="page"]')).to_have_text("Overview")
    group = page.locator("#administration summary").filter(has_text="Catalogue")
    expect(page.locator('#administration details[open]')).to_have_count(1)
    group.press("Enter")
    expect(page.locator('#administration details[open]')).to_have_count(0)
    group.press("Enter")
    if width == 390:
        result = page.context.request.post(origin + "/admin/products/1/review", form={"decision": "approved"})
        assert result.status == 419, result.status
        page.locator("#administration").get_by_role("link", name="Products", exact=True).click()
        page.locator("[data-review]").first.click()
        page.get_by_text("Approval and History").click()
        page.get_by_label("Decision").select_option("approved")
        page.get_by_role("button", name="Confirm decision for #1").click()
        expect(page.get_by_role("button", name="Cancel")).to_be_focused()
        page.keyboard.press("Escape")
        expect(page.locator("#confirmation")).not_to_be_visible()
        page.get_by_role("button", name="Confirm decision for #1").click()
        page.get_by_role("button", name="Confirm", exact=True).click()
        expect(page.get_by_role("status")).to_have_text("Product review recorded.")
        expect(page.locator(".admin-badge")).to_have_text("Approved")
    for link in ["Customers", "Sellers", "Products", "Categories", "Brands", "Attributes",
                 "Orders", "Inventory", "Finance", "GST rules", "Shipping rules", "Coupons", "Support", "Notifications", "Marketing", "Storefront content", "Settings", "System health", "Staff access", "Activity", "My profile", "Overview"]:
        if link == "My profile":
            page.locator("#account-menu summary").click()
            page.get_by_role("link", name=link, exact=True).click()
        else:
            navigate(link)
        expect(page.get_by_role("heading", name="Ledger" if link == "Finance" else link, exact=True)).to_be_visible()
        if link != "My profile":
            open_navigation()
            active = page.locator("#administration [aria-current=page]")
            expect(active).to_have_text(link)
            expect(active).to_be_visible()
            assert active.evaluate("a => getComputedStyle(a).color === 'rgb(19, 78, 74)' && getComputedStyle(a).backgroundColor === 'rgb(255, 255, 255)'")
            if width < 1024:
                page.keyboard.press('Escape')
        if link == "Sellers" and width == 390:
            page.get_by_text("Create seller group", exact=True).click()
            page.get_by_label("Group name", exact=True).fill("Books")
            page.locator("main input[name=current_password]:visible").fill(password)
            page.get_by_role("button", name="Create group", exact=True).click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            expect(page.get_by_text("Seller grouping saved.")).to_be_visible()
            page.locator("summary").filter(has_text="Sample Books").click()
            page.get_by_text("Change seller group", exact=True).click()
            page.get_by_label("Assign group").select_option(label="Books")
            page.locator("main details[open] input[name=current_password]:visible").fill(password)
            page.get_by_role("button", name="Save group", exact=True).click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            page.locator("summary").filter(has_text="Sample Books").click()
            expect(page.get_by_text("Seller group Books", exact=True)).to_be_visible()
        if link == "Notifications" and width == 390:
            check_campaign(page, origin, password, env)
            page.locator("tbody .admin-more summary").click()
            page.locator("tbody input[name=current_password]").fill(password)
            page.get_by_role("button", name="Archive draft").click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            expect(page.get_by_text("Campaign archived.", exact=True)).to_be_visible()
            expect(page.get_by_role("button", name="Test in memory")).to_have_count(0)
        if link == "Marketing":
            page.locator('[data-filter-toggle]').click()
            page.get_by_label("Cart inactivity before").fill("2000-01-01")
            if width == 390:
                page.get_by_label("Audience group").select_option(label="Readers")
            else:
                expect(page.get_by_label("Audience group").locator("option", has_text="Readers")).to_have_count(0)
            page.get_by_role("button", name="Apply filters").click()
            expect(page.get_by_text("Matching carts 0", exact=True)).to_be_visible()
            expect(page.get_by_role("link", name="Customer consent changes")).to_have_attribute("href", re.compile(r"activity\?module=marketing\.consent"))
            if width == 390:
                for action in ("Suppress", "Release"):
                    page.get_by_text(action+" marketing for #2", exact=True).click()
                    page.locator('main details[open] input[name=current_password]:visible').fill(password)
                    page.get_by_role("button", name=action+" marketing", exact=True).click()
                    page.get_by_role("button", name="Confirm", exact=True).click()
                    expect(page.get_by_role("status")).to_have_text("Marketing consent remains off.")
            expect(page.get_by_text("No matching subscribers.")).to_be_visible()
            expect(page.get_by_text("No marketing email records for these dates.")).to_be_visible()
        if link == "Orders" and width == 390:
            page.locator("tbody tr").filter(has_text="QA-MESSAGE").get_by_text("View order").click()
            page.get_by_text("Customer-visible notes", exact=True).click()
            page.get_by_text("Publish a customer-visible note", exact=True).click()
            page.get_by_label("Message for QA-MESSAGE").fill("<b>Collection ready</b>")
            page.get_by_label("Show permanently").check()
            page.get_by_role("button", name="Publish to customer").click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            expect(page.get_by_role("status")).to_have_text("Note published to the customer account.")
            page.get_by_text("Customer-visible notes", exact=True).click()
            expect(page.get_by_text("<b>Collection ready</b>")).to_be_visible()
        if link == "Customers":
            if width == 390:
                page.get_by_text("Manage customer groups", exact=True).click()
                page.get_by_role("link", name="Add New group").click()
                page.get_by_label("Group name", exact=True).first.fill("Readers")
                page.locator('input[name="description"]').first.fill("Book readers")
                page.get_by_label("Group status").first.select_option("default")
                page.get_by_role("button", name="Create group").click()
                page.get_by_role("button", name="Confirm", exact=True).click()
                page.get_by_role("link", name="Back to customers").click()
                expect(page.get_by_text("Readers (automatic)", exact=True)).to_be_visible()
                page.get_by_role("link", name="Edit customer #2").click()
                page.get_by_label("Assignment for #2").select_option(label="Readers")
                page.get_by_role("button", name="Save changes").click()
                page.get_by_role("button", name="Confirm", exact=True).click()
                page.get_by_role("link", name="Back to customers").click()
            expect(page.get_by_text("Readers (assigned)", exact=True)).to_be_visible()
            if width == 768:
                page.get_by_text("Manage customer groups", exact=True).click()
                page.locator("tbody tr").filter(has_text="Readers").get_by_role("link", name="Edit").click()
                expect(page.locator('input[name="description"]').last).to_have_value("Book readers")
                page.get_by_label("Group status").last.select_option("inactive")
                page.get_by_role("button", name="Save Readers").click()
                page.get_by_role("button", name="Confirm", exact=True).click()
                expect(page.get_by_role("status")).to_have_text("Customer group saved.")
                page.get_by_role("link", name="Back to customers").click()
                page.get_by_role("link", name="Edit customer #2").click()
                expect(page.get_by_label("Assignment for #2").locator("option:checked")).to_have_text("Readers (inactive)")
                page.get_by_role("link", name="Back to customers").click()

            group_select = page.locator('main select[name="group"]')
            page.locator("[data-filter-toggle]").click()
            group_select.select_option(label="Readers")
            page.get_by_role("button", name="Apply Filters", exact=True).click()
            expect(group_select).to_have_value("1")
            for extension in ("csv", "xlsx"):
                with page.expect_download() as download:
                    page.get_by_role("link", name=extension.upper(), exact=True).click()
                assert download.value.suggested_filename.endswith("." + extension)
                path = download.value.path()
                if extension == "csv":
                    with path.open(encoding="utf-8-sig", newline="") as stream:
                        rows = list(csv.reader(stream))
                else:
                    with zipfile.ZipFile(path) as workbook:
                        sheet = ElementTree.fromstring(workbook.read("xl/worksheets/sheet1.xml"))
                        rows = [["".join(cell.itertext()) for cell in row] for row in sheet.findall(".//{*}row")]
                assert rows == [["id", "group_name", "customers", "suspended"], ["1", "Readers", "1", "0"]], rows
            page.locator("[data-filter-toggle]").click()
            page.get_by_label("Customer name").fill("NoMatchingCustomer")
            page.get_by_role("button", name="Apply Filters", exact=True).click()
            with page.expect_download() as empty:
                page.get_by_role("link", name="CSV", exact=True).click()
            assert len(empty.value.path().read_text().splitlines()) == 1
            page.goto(origin + "/admin/customers")
            if width == 390:
                page.get_by_text("Manage customer groups", exact=True).click()
                page.get_by_role("link", name="Configure customer fields").click()
                page.get_by_text("Add New customer field", exact=True).click()
                page.get_by_label("Label", exact=True).fill("Reading format")
                page.get_by_role("combobox", name="Context", exact=True).select_option("profile")
                page.get_by_role("combobox", name="Field type").select_option("select")
                page.locator("textarea[name=choices]").fill("Paper\nDigital <book>")
                page.locator("main select[name=active]").select_option("1")
                page.locator("main select[name=required]").select_option("1")
                page.get_by_role("button", name="Create field").click()
                page.get_by_role("button", name="Confirm", exact=True).click()
                expect(page.get_by_role("status")).to_have_text("Customer field saved.")
                page.goto(origin + "/admin/customers")
        if link == "Finance":
            page.get_by_role("link", name="Voucher drafts").click()
            expect(page.get_by_text("No matching drafts.")).to_be_visible()
            if width == 390:
                page.locator("[data-filter-toggle]").click()
                with page.expect_download() as draft:
                    page.get_by_role("button", name="Draft CSV").click()
                assert draft.value.path().read_bytes().strip() == b"id,issue_on,expires_on,enabled,synthetic,currency,value_minor,redeemed_minor"
            page.get_by_text("Create voucher draft", exact=True).click()
            expect(page.get_by_label("Value in paise")).to_be_visible()
            navigate("Finance")
        if link == "Settings":
            expect(page.locator("select[name=length_unit] option")).to_have_count(3)
            expect(page.locator("select[name=weight_unit] option")).to_have_count(4)
            if width == 390:
                for key, value in {"country":"India","region_state":"Kerala","zone":"Central","service_language":"Malayalam"}.items():
                    page.locator(f'textarea[name="directory[{key}]"]').fill(value)
                page.locator("select[name=length_unit]").select_option("in")
                page.locator("select[name=weight_unit]").select_option("g")
                page.locator('[aria-controls=returns]').click()
                page.locator('select[name="return_reasons[faulty]"]').select_option("required")
                page.locator('[aria-controls=labels]').click()
                page.locator('input[name="display_labels[confirmed][label]"]').fill("Accepted QA")
                page.locator('input[name="display_labels[return_accepted][label]"]').fill("Awaiting QA parcel")
                page.locator('input[name="display_labels[refund_completed][label]"]').fill("Refund recorded")
                page.locator('[aria-controls=general]').click()
                page.locator('input[name="brand_name"]').fill("QA Marketplace")
                page.get_by_label("Current password").fill(password)
                page.get_by_role("button", name="Save settings").click()
                page.get_by_role("button", name="Confirm", exact=True).click()
                expect(page.get_by_role("status")).to_have_text("Marketplace settings saved.")
            expect(page.locator('input[name="display_labels[return_accepted][label]"]')).to_have_value("Awaiting QA parcel")
            expect(page.locator('input[name="display_labels[refund_completed][label]"]')).to_have_value("Refund recorded")
            expect(page.locator("select[name=weight_unit]")).to_have_value("g")
            expect(page.locator('select[name="return_reasons[faulty]"]')).to_have_value("required")
            if width == 1440:
                for unit, expected in [("oz", "35.273962"), ("lb", "2.204623")]:
                    page.locator("select[name=length_unit]").select_option("mm")
                    page.locator("select[name=weight_unit]").select_option(unit)
                    page.get_by_label("Current password").fill(password)
                    page.get_by_role("button", name="Save settings").click()
                    page.get_by_role("button", name="Confirm", exact=True).click()
                    expect(page.get_by_role("status")).to_have_text("Marketplace settings saved.")
                    page.goto(origin + "/admin/products")
                    page.locator('[data-review]').first.click()
                    page.get_by_role('button', name='Variants and Seller Offers').click()
                    expect(page.locator("main")).to_contain_text(f"Length 254 mm / Weight {expected} {unit}")
                    page.goto(origin + "/admin/settings")
            page.get_by_role("link", name="Manage store locations").click()
            if width == 390:
                page.get_by_text("New location", exact=True).click()
                for name, value in {"code":"main-hall","name":"Main hall","address":"10 Test Street",
                                    "hours":"Weekdays","contact":"desk@example.test","current_password":password}.items():
                    page.locator(f'main input[name="{name}"]').fill(value)
                page.locator("main select[name=active]").select_option("1")
                for key, value in {"country":"India","region_state":"Kerala","zone":"Central","service_language":"Malayalam"}.items():
                    page.locator(f'main select[name="{key}"]').select_option(label=value)
                page.get_by_role("button", name="Save location").click()
                page.get_by_role("button", name="Confirm", exact=True).click()
                expect(page.get_by_role("status")).to_have_text("Location saved.")
            expect(page.get_by_text("Main hall / main-hall / Active")).to_be_visible()
            page.get_by_role("link", name="Public directory").click()
            expect(page.get_by_text("Central, Kerala, India")).to_be_visible()
            expect(page.get_by_text("Service language Malayalam")).to_be_visible()
            expect(page.get_by_text("Opening hours Weekdays")).to_be_visible()
            page.goto(origin + "/admin/settings")
        if link == "Products":
            page.locator('[data-review]').first.click()
            page.get_by_text('Variants and Seller Offers').click()
            expect(page.locator("main")).to_contain_text("Length 25.4 cm / Weight 1 kg" if width == 390 else "Length 10 in / Weight 1000 g")
            page.get_by_text('Back to Products').click()
            if width == 390:
                page.locator("[data-dialog=metadata-import]").click()
                page.locator('input[name="sheet"]').set_input_files({"name":"seo.csv","mimeType":"text/csv","buffer":b"id,meta_title,meta_description\n1,Edited in browser,Summary\n"})
                page.get_by_role("button", name="Import metadata", exact=True).click()
                page.get_by_role("button", name="Confirm", exact=True).click()
                expect(page.get_by_role("status")).to_have_text("Product metadata saved.")
                with page.expect_download() as catalogue:
                    page.get_by_role("link", name="Catalogue CSV", exact=True).click()
                content = catalogue.value.path().read_bytes()
                assert b"Browser fixture" in content and b"Edited in browser" in content
            page.locator("[data-panel]").click()
            page.get_by_label("Variant barcode").fill("000123")
            page.get_by_label("Sort products").select_option("name")
            page.get_by_role("button", name="Apply filters").click()
            expect(page.locator("tbody tr").filter(has_text="Browser fixture")).to_be_visible()
            page.locator("[data-panel]").click()
            page.get_by_label("Variant barcode").fill("000124")
            page.get_by_role("button", name="Apply filters").click()
            expect(page.locator("tbody tr").filter(has_text="Browser fixture")).to_have_count(0)
        if link in ("Categories", "Brands", "Attributes"):
            page.locator("[data-filter-toggle]").click()
            page.locator("main select[name=sort]").select_option("reverse")
            page.locator("main select[name=state]").select_option("no")
            page.get_by_role("button", name="Apply Filters", exact=True).click()
            expect(page.locator("main select[name=sort]")).to_have_value("reverse")
            expect(page.locator("main select[name=state]")).to_have_value("no")
        if link == "Overview":
            expect(page.get_by_text("Visitor statistics unavailable.", exact=False)).to_be_visible()
        if link == "Support" and width == 390:
            buyer = page.context.browser.new_page(viewport={"width": width, "height": 850})
            login = buyer.request.post(origin + "/api/v1/auth/login", data={"login": "author@example.test", "password": password})
            assert login.ok, login.status
            buyer.goto(origin + "/account/support")
            buyer.evaluate("value => sessionStorage.setItem('marketplace_access_token', value)", login.json()["data"]["access_token"])
            buyer.goto(origin + "/account/notifications")
            consent = buyer.locator("input[name=marketing]")
            expect(consent).to_be_checked()
            buyer.get_by_role("button", name="Unsubscribe from marketing").click()
            expect(buyer.get_by_text("Marketing disabled", exact=True)).to_be_visible()
            buyer.reload()
            expect(buyer.locator("input[name=email]")).to_be_checked()
            expect(consent).not_to_be_checked()
            consent.check()
            buyer.get_by_role("button", name="Save preferences").click()
            expect(buyer.get_by_text("Saved", exact=True)).to_be_visible()
            buyer.goto(origin + "/account/orders/1")
            expect(buyer.get_by_text("<b>Collection ready</b>")).to_be_visible()
            buyer.goto(origin + "/account/profile")
            buyer.get_by_label("First name").fill("Test")
            buyer.get_by_label("Reading format").select_option(label="Digital <book>")
            buyer.get_by_role("button", name="Save profile").click()
            expect(buyer.get_by_text("Profile saved.", exact=True)).to_be_visible()
            buyer.reload()
            expect(buyer.get_by_label("Reading format")).to_have_value("Digital <book>")
            buyer.goto(origin + "/account/addresses/create")
            address = buyer.locator('[data-account-form="address"]')
            for name, value in {"recipient_name":"Test Customer","mobile":"9876543210","address_line_1":"10 Test Road",
                                "city":"Ahmedabad","state":"Gujarat","postal_code":"380001"}.items():
                address.locator(f'input[name="{name}"]').fill(value)
            address.get_by_label("Extra text (required)", exact=True).fill("Example")
            address.get_by_label("Extra textarea").fill("<b>Sample</b>")
            address.get_by_label("Extra number").fill("1.25")
            address.get_by_label("Beta").check()
            address.get_by_label("Extra checkbox").check()
            address.get_by_label("Extra date").fill("2026-12-20")
            address.get_by_role("button", name="Save address").click()
            buyer.get_by_role("link", name="Edit", exact=True).click()
            expect(buyer.get_by_label("Extra text (required)", exact=True)).to_have_value("Example")
            expect(buyer.get_by_label("Extra textarea")).to_have_value("<b>Sample</b>")
            expect(buyer.get_by_label("Extra number")).to_have_value("1.25")
            expect(buyer.get_by_label("Beta")).to_be_checked()
            expect(buyer.get_by_label("Extra checkbox")).to_be_checked()
            expect(buyer.get_by_label("Extra date")).to_have_value("2026-12-20")
            buyer.goto(origin + "/account/support")
            form = buyer.locator("[data-new-ticket]")
            form.get_by_label("Subject").fill("Delivery question")
            form.get_by_label("Message").fill("Please check my order")
            form.get_by_role("button", name="Create ticket").click()
            expect(buyer.locator("[data-messages]")).to_contain_text("Please check my order")
            page.reload()
            page.get_by_role("link", name="Open conversation").click()
            for kind, body in [("note", "Staff only"), ("resolved", "Delivery confirmed")]:
                page.get_by_label("Action", exact=True).select_option(kind)
                page.get_by_label("Message or private reason").fill(body)
                page.get_by_role("button", name="Record action").click()
                page.get_by_role("button", name="Confirm", exact=True).click()
                expect(page.get_by_text(body, exact=True)).to_be_visible()
            buyer.reload()
            buyer.get_by_role("button", name="View messages").click()
            expect(buyer.locator("[data-messages]")).to_contain_text("Delivery confirmed")
            expect(buyer.locator("[data-messages]")).not_to_contain_text("Staff only")
            buyer.locator("[data-thread]").get_by_label("Message").fill("Please reopen")
            buyer.get_by_role("button", name="Reopen and reply").click()
            expect(buyer.locator("[data-messages]")).to_contain_text("Please reopen")
            assert buyer.evaluate("document.documentElement.scrollWidth <= innerWidth")
            buyer.close()
        if link == "Customers":
            page.get_by_role("link", name="View customer #2").click()
            page.get_by_text("Suspend account", exact=True).click()
            page.get_by_label("Your password").fill(password)
            page.get_by_role("button", name="Confirm suspension for #2").click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            expect(page.get_by_text("Activate account", exact=True)).to_be_visible()
            page.get_by_text("Activate account", exact=True).click()
            page.get_by_label("Your password").fill(password)
            page.get_by_role("button", name="Confirm activation for #2").click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            expect(page.get_by_text("Suspend account", exact=True)).to_be_visible()
            page.get_by_role("link", name="Order and return history").click()
            expect(page.get_by_text("QA-MESSAGE")).to_be_visible()
        page.wait_for_load_state("load")
        page.evaluate("() => document.fonts.ready.then(() => true)")
        page.evaluate("() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(() => resolve(true))))")
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth"), page.evaluate(
            """[document.documentElement.scrollWidth,innerWidth,document.styleSheets.length,
            [...document.querySelectorAll('*')].filter(el => el.getBoundingClientRect().right > innerWidth)
            .slice(0,8).map(el=>[el.tagName,el.className,el.offsetWidth]),
            getComputedStyle(document.querySelector('[role=region]') || document.body).overflowX]""")
    old_session = page.context.cookies()
    page.locator("#account-menu summary").click()
    page.get_by_role("button", name="Sign out").click()
    expect(page).to_have_url(origin + "/admin/login")
    page.context.add_cookies(old_session)
    page.goto(origin + "/admin/profile")
    expect(page).to_have_url(origin + "/admin/login")
    if width == 1440:
        page.goto(origin + "/account/register")
        registration = page.locator('[data-auth-form="register"]')
        for name, value in {"name":"Fixture Reader","mobile":"9876543211","email":"reader@example.test",
                            "password":password,"password_confirmation":password}.items():
            registration.locator(f'input[name="{name}"]').fill(value)
        registration.get_by_label("Reader alias").fill("Bookworm")
        with page.expect_response("**/api/v1/auth/register") as registered:
            registration.get_by_role("button", name="Create account").click()
        assert registered.value.status == 201
        expect(page).to_have_url(origin + "/")
    print("Session and navigation passed", width)


def manual_password():
    from getpass import getpass

    while True:
        password = getpass("Temporary QA password (12-64 printable ASCII, never reuse): ")
        if not (12 <= len(password) <= 64 and password.isascii() and password.isprintable()
                and password == password.strip()):
            print("Type 12-64 printable ASCII characters without surrounding whitespace.")
        elif password != getpass("Confirm temporary QA password: "):
            print("Entries differ. Type the same temporary password twice.")
        else:
            return password


def run(directory, analytics=False):
    if Path("bootstrap/cache/config.php").exists():
        raise RuntimeError("Use uncached QA configuration")
    views = Path(directory, "views")
    views.mkdir()
    db = Path(directory, "browser.sqlite")
    db.touch(exist_ok=False)
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        address = "127.0.0.1:" + str(sock.getsockname()[1])
    origin = "http://" + address
    env = dict(os.environ, VIEW_COMPILED_PATH=str(views.resolve()), DB_CONNECTION="sqlite", DB_DATABASE=str(db), QA_BROWSER_DATABASE=str(db.resolve()), DB_URL="(null)",
               APP_CONFIG_CACHE=str(db.parent / "config.php"), SESSION_CONNECTION="sqlite",
               APP_ENV="testing", APP_DEBUG="false", APP_URL=origin, SESSION_DRIVER="database",
               SESSION_DOMAIN="(null)", SESSION_SECURE_COOKIE="true" if analytics else "false", MAIL_MAILER="array",
               CACHE_STORE="array", QUEUE_CONNECTION="database", DB_QUEUE_CONNECTION="sqlite",
               APP_KEY="base64:" + base64.b64encode(os.urandom(32)).decode())
    if os.getenv("QA_JOURNEY"):
        env.update(MARKETPLACE_COD_ENABLED="true", MARKETPLACE_PRICED_CHECKOUT_PLACEMENT_ENABLED="true",
                   MARKETPLACE_RETURN_DAYS="14", MARKETPLACE_COD_REFUNDS="manual", RAZORPAY_ENABLED="false")
    storage = Path(directory,"storage")
    for name in ("logs","app/private/backups","framework/views","framework/sessions","framework/cache/data"):
        (storage / name).mkdir(parents=True)
    env.update(LARAVEL_STORAGE_PATH=str(storage))
    (storage / "logs/laravel.log").write_text("[2026-12-24 00:00:00] testing.ERROR: private-log-value\n")
    (storage / "app/private/backups/application-20261224-120000-111111.zip").touch()
    for command in [["migrate"], ["db:seed", "--class=RolePermissionSeeder"]]:
        subprocess.run(["php", "artisan", *command, "--no-interaction", "--quiet"], env=env, check=True)
    manual = analytics and os.getenv("QA_JOURNEY") == "manual"
    password = manual_password() if manual else secrets.token_urlsafe(24)
    hashed = subprocess.check_output(
        ["php", "-r", "echo password_hash(stream_get_contents(STDIN), PASSWORD_BCRYPT);"],
        input=password.encode("ascii"),
    ).decode("ascii")
    if not re.fullmatch(r"\$2y\$\d{2}\$[./A-Za-z0-9]{53}", hashed):
        raise RuntimeError("Unexpected PHP bcrypt output")
    with closing(sqlite3.connect(db)) as connection, connection:
        connection.execute("insert into users(name,email,email_verified_at,password) values(?,?,CURRENT_TIMESTAMP,?)",
                           ("Test staff", "staff@example.test", hashed))
        connection.execute("insert into user_roles(user_id,role_id) select 1,id from roles where name='super_admin'")
        connection.execute("insert into users(name,email,email_verified_at,password) values(?,?,CURRENT_TIMESTAMP,?)",
                           ("Test author", "author@example.test", hashed))
        connection.execute("insert into user_roles(user_id,role_id) select 2,id from roles where name='customer'")
        connection.execute("insert into seller_accounts(legal_business_name,slug,status) values('Sample Books','sample-books','approved')")
        connection.execute("insert into notification_preferences(user_id,email,marketing,updated_at) values(2,1,1,CURRENT_TIMESTAMP)")
        connection.execute("insert into carts(user_id,status) values(2,'converted')")
        connection.execute("insert into checkout_sessions(public_id,user_id,cart_id,subtotal,grand_total,pricing_snapshot,expires_at) values('00000000-0000-4000-8000-000000000001',2,1,10,10,'{}',CURRENT_TIMESTAMP)")
        connection.execute("insert into orders(order_number,user_id,checkout_session_id,payment_method,subtotal,grand_total,shipping_address_snapshot,placed_at,created_at) values('QA-MESSAGE',2,1,'cod',10,10,'{}',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)")
        connection.execute("insert into seller_orders(order_id,seller_account_id,seller_order_number,created_at) values(1,1,'QA-S1',CURRENT_TIMESTAMP)")
        connection.execute("insert into seller_ledger(seller_account_id,seller_order_id,event_key,amount_minor,commission_minor,hold_days,lines,created_at) values(1,1,'order-1',1000,125,1,'[]',CURRENT_TIMESTAMP)")
        for position, kind in enumerate(("text", "textarea", "number", "radio", "checkbox", "date")):
            connection.execute("insert into customer_fields(context,label,kind,choices,required,active,position) values(?,?,?,?,1,1,?)",
                               ("address", "Extra " + kind, kind, '["Alpha","Beta"]' if kind == "radio" else "[]", position))
        connection.execute("insert into customer_fields(context,label,kind,choices,required,active,position) values('registration','Reader alias','text','[]',1,1,1)")
        connection.execute("insert into categories(name,slug) values('Books','books')")
        connection.execute("insert into products(category_id,created_by,name,slug,status) "
                           "values(1,2,'Browser fixture','browser-fixture','pending_review')")
        connection.execute("insert into product_variants(product_id,name,barcode,length_mm,weight_grams) values(1,'Paperback','000123',254,1000)")
    router = Path(directory, "server.php")
    router.write_text("""<?php
    if (str_starts_with($_SERVER['REQUEST_URI'], '/build/')) { return false; }
    require '../vendor/autoload.php';
    $app = require '../bootstrap/app.php';
    $app->booted(fn () => $app->make(Illuminate\\Foundation\\Vite::class)->useHotFile(__DIR__.'/hot'));
    $app->handleRequest(Illuminate\\Http\\Request::capture());
    """)
    if analytics:
        from visit_browser import verify
        router.write_text(router.read_text().replace("$app->handleRequest", """
        $_SERVER['HTTPS'] = 'on';
        $app->booted(function (): void {
            config(['marketplace.measure_visits' => true, 'marketplace.synthetic_visits' => true,
                    'filesystems.disks.public.url' => '/storage']);
        });
        $app->handleRequest"""))
    if storage.is_dir():
        router.write_text(router.read_text().replace("$app->handleRequest", """
        $app->useStoragePath(__DIR__.'/storage');
        $app->handleRequest"""))
    if analytics and os.getenv("QA_SHIPPING_ONLY") == "1":
        env["CACHE_STORE"] = "database"
        router.write_text(router.read_text().replace("$app->handleRequest", r"""
        $app->booted(function (): void {
            Illuminate\Support\Facades\Event::listen(Illuminate\Notifications\Events\NotificationSent::class, function ($event): void {
                if ($event->notification instanceof App\Notifications\EmailOtpNotification) {
                    file_put_contents(__DIR__.'/fixture-code', $event->notification->otp);
                }
            });
        });
        $app->handleRequest"""))
    upload_limits = ["-d", "upload_max_filesize=6M", "-d", "post_max_size=64M", "-d", "max_file_uploads=20"]
    if os.getenv("QA_STAGE") == "media":
        upload_limits = []
    if os.getenv("QA_JOURNEY") == "catalogue":
        if os.getenv("QA_UPLOAD_BASELINE"):
            upload_limits = []
        router.write_text(router.read_text().replace("require '../vendor", """
        if (isset($_FILES['photos'])) {
            file_put_contents(__DIR__.'/upload.json',json_encode([
                'sapi'=>PHP_SAPI,'limit'=>ini_get('upload_max_filesize'),'post'=>ini_get('post_max_size'),
                'files'=>ini_get('max_file_uploads'),'temp'=>is_writable(ini_get('upload_tmp_dir') ?: sys_get_temp_dir()),
                'length'=>$_SERVER['CONTENT_LENGTH'],'errors'=>$_FILES['photos']['error'],'sizes'=>$_FILES['photos']['size']
            ]));
        }
        require '../vendor"""))
    server = subprocess.Popen(["php", "-d", "opcache.enable_cli=1", *upload_limits, "-S", address, str(router)], cwd="public",
                              env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
                              creationflags=subprocess.CREATE_NEW_PROCESS_GROUP if manual and os.name == "nt" else 0)
    try:
        if analytics:
            return verify(directory, address, db, password, env)
        with sync_playwright() as playwright:
            browser = playwright.chromium.launch()
            if os.getenv('QA_STAGE') == 'workspace':
                check_workspace(browser, origin, password, db)
                browser.close()
                return
            failures = []
            def monitor(page):
                page.on("pageerror", lambda error: failures.append(str(error)[:160]))
                page.on("console", lambda message: failures.append(message.text[:160]) if message.type == "error" else None)
                page.on("response", lambda response: failures.append((response.status, response.url.split("?")[0])) if response.status >= 400 else None)
                page.on("requestfailed", lambda req: failures.append((req.failure, req.url.split("?")[0]))
                        if not (req.failure == "net::ERR_ABORTED" and req.is_navigation_request() and "format=" in req.url) else None)

            for width in (390, 768, 1440):
                page = browser.new_page()
                monitor(page)
                page.set_default_timeout(30000)
                check(page, origin, password, width, env)
                assert not failures, failures
                page.close()
            browser.close()
    finally:
        server.terminate()
        server.wait()


if __name__ == "__main__":
    with tempfile.TemporaryDirectory(prefix="marketplace-admin-") as directory:
        run(directory)
