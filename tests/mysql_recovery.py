"""Forward-only integration test on a new, loopback-only Windows MySQL instance."""
import base64
import os
from pathlib import Path
import secrets
import socket
import subprocess as sp
import time

root = Path.cwd()
if not __debug__ or (root / "bootstrap/cache/config.php").exists():
    raise RuntimeError("Requires assertions and uncached Laravel configuration")
binary = Path("C:/laragon/bin/mysql/mysql-8.4.13-winx64/bin")
folder = root / "storage/app" / ("qa-mysql-" + secrets.token_hex(6))
folder.mkdir()
data = folder / "data"
with socket.socket() as sock:
    sock.bind(("127.0.0.1", 13319))
server = [binary / "mysqld.exe", "--no-defaults", "--basedir="+str(binary.parent), "--datadir="+str(data)]
sp.run(server+["--initialize-insecure"], check=True, creationflags=sp.CREATE_NO_WINDOW)
password = secrets.token_hex(32)
init = folder / "init.sql"
init.write_text("ALTER USER 'root'@'localhost' IDENTIFIED BY '"+password+"';\n")
args = ["--no-defaults", "--host=127.0.0.1", "--port=13319", "--user=root", "--protocol=TCP"]
env = dict(os.environ, MYSQL_PWD=password, DB_HOST="127.0.0.1", DB_PORT="13319",
           DB_CONNECTION="mysql", DB_URL="(null)", DB_SOCKET="(null)", DB_DATABASE="qa_source",
           DB_USERNAME="root", DB_PASSWORD=password, APP_ENV="testing",
           APP_KEY="base64:"+base64.b64encode(os.urandom(32)).decode(),
           CACHE_STORE="array", SESSION_DRIVER="array", MAIL_MAILER="array", QUEUE_CONNECTION="database")


def client(statement, db="qa_source"):
    return [binary/"mysql.exe", *args, "-BN", *([db] if db else []), "-e", statement]


def sql(statement, db="qa_source"):
    return sp.check_output(client(statement, db), env=env, stderr=sp.PIPE).decode().strip()


def migrate(*paths):
    result = sp.run(["php", "artisan", "migrate", "--no-interaction", *paths], env=env, capture_output=True)
    if result.returncode:
        raise RuntimeError(result.stdout.decode(errors="replace")[-900:].replace(password, "[private]"))


def digest(db="qa_source"):
    return sql("""SELECT SHA2(CONCAT_WS('|',order_number,subtotal,grand_total,shipping_address_snapshot,
        pricing_snapshot,placed_at,amount_minor,commission_minor,`lines`),256) FROM orders CROSS JOIN seller_ledger""", db)


def inventory(db):
    tables = sql("SHOW TABLES", db).splitlines()
    counts = sql(" UNION ALL ".join("SELECT COUNT(*) FROM "+chr(96)+t+chr(96) for t in tables), db)
    return dict(zip(tables, counts.splitlines(), strict=True))


def verify_integrity():
    assert sql("SELECT @@foreign_key_checks, @@unique_checks") == "1\t1"
    assert not sql("""SELECT table_name FROM information_schema.tables
        WHERE table_schema=DATABASE() AND table_type='BASE TABLE' AND engine <> 'InnoDB'""")
    try:
        sql("""INSERT INTO seller_orders(order_id,seller_account_id,seller_order_number)
            VALUES(999999,1,'QA-ORPHAN')""")
        raise AssertionError("Orphan seller order accepted")
    except sp.CalledProcessError as error:
        assert b"ERROR 1452" in error.stderr

    # Exercise selective reads on temporary rows within the same transaction.
    assert sql("SELECT COUNT(*) FROM notice_deliveries") == "0"
    plans = sql("""START TRANSACTION;
        INSERT INTO seller_ledger(seller_account_id,seller_order_id,event_key,amount_minor,commission_minor,`lines`,created_at)
        WITH RECURSIVE samples(n) AS (SELECT 1 UNION ALL SELECT n+1 FROM samples WHERE n<512)
        SELECT 1,1,CONCAT('sample-',n),100,1,JSON_ARRAY(),DATE_ADD('2024-01-01',INTERVAL n DAY) FROM samples;
        INSERT INTO notice_deliveries(user_id,event_key,channel,message,status,mandatory,marketing,created_at,updated_at)
        SELECT 1,event_key,'campaign_test','Fixture','queued',0,1,created_at,created_at
        FROM seller_ledger WHERE event_key LIKE 'sample-%';
        SELECT COUNT(*) FROM notice_deliveries;
        EXPLAIN FORMAT=TRADITIONAL SELECT amount_minor FROM seller_ledger
            WHERE seller_account_id=1 AND created_at BETWEEN '2024-02-01' AND '2024-02-03';
        EXPLAIN FORMAT=TRADITIONAL SELECT message FROM notice_deliveries
            WHERE status='queued' AND updated_at BETWEEN '2024-02-01' AND '2024-02-03';
        ROLLBACK;""").splitlines()
    assert plans[0] == "512"
    for row, expected in zip(plans[1:], ("seller_ledger_seller_account_id_created_at_index",
                                         "notice_deliveries_status_updated_at_index"), strict=True):
        columns = row.split("\t")
        assert columns[4] == "range" and columns[6] == expected, row
    assert sql("SELECT COUNT(*) FROM seller_ledger") == "1"
    assert sql("SELECT COUNT(*) FROM notice_deliveries") == "0"
    print("InnoDB, orphan rejection, two range plans and rollback of 1024 rows passed")


import hashlib
import http.client
import json
import threading
import uuid
from concurrent.futures import ThreadPoolExecutor


def coupon_race():
    settings = dict(active=True, starts_at="2020-01-01T00:00:00+00:00", ends_at="2099-01-01T00:00:00+00:00",
                    kind="fixed", value="1.00", usage_limit=1)
    sql(f"""INSERT INTO checkout_rules(id,scope,type,code,coupon_code,settings) VALUES(1,0,'coupon','LAST','LAST','{json.dumps(settings)}');
        INSERT INTO carts(id,status) VALUES(1,'converted'),(2,'converted');
        INSERT INTO checkout_sessions(id,public_id,cart_id,subtotal,grand_total,pricing_snapshot,expires_at)
            VALUES(1,UUID(),1,10,9,'{{}}',NOW()),(2,UUID(),2,10,9,'{{}}',NOW());
        INSERT INTO orders(id,order_number,checkout_session_id,payment_method,subtotal,discount_total,grand_total,shipping_address_snapshot,placed_at,created_at)
            VALUES(1,'A',1,'cod',10,1,9,'{{}}',NOW(),NOW()),(2,'B',2,'cod',10,1,9,'{{}}',NOW(),NOW())""")
    worker = r"""
        require 'vendor/autoload.php';
        $app = require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $server = Illuminate\Support\Facades\DB::selectOne('SELECT DATABASE() AS db, @@port AS port, @@datadir AS folder');
        if (!$app->environment('testing') || $server->db !== 'qa_source' || (int)$server->port !== 13319 ||
            realpath($server->folder) !== realpath(getenv('QA_COUPON_DATA'))) {exit(2);}
        $coupon = App\Models\CheckoutRule::findOrFail(1);
        $snapshot = ['coupon' => ['id' => 1, 'settings' => $coupon->settings]];
        try {
            Illuminate\Support\Facades\DB::transaction(function () use ($snapshot, $argv): void {
                Illuminate\Support\Facades\DB::table('coupon_redemptions')->count();
                $dir = getenv('QA_COUPON_DATA').'/../';
                touch($dir.'ready'.$argv[1]);
                $until = time()+90;
                while (!is_file($dir.'ready'.(3-$argv[1]))) {
                    if (time()>$until) { throw new RuntimeException('Barrier timeout'); }
                    usleep(50000);
                }
                app(App\Services\Checkout\CheckoutPricing::class)->redeem($snapshot, (int)$argv[1], null, $argv[1].'@example.test');
                usleep(300000);
            });
            echo 'redeemed';
        } catch (Illuminate\Validation\ValidationException $error) {
            if (!isset($error->errors()['coupon_code'])) {throw $error;}
            echo 'limited';
        }
    """
    env.update(QA_COUPON_DATA=str(data.resolve()))
    def run_worker(order):
        result = sp.run(["php", "-r", worker, str(order)], env=env, capture_output=True, timeout=300)
        if result.returncode:
            raise RuntimeError((result.stdout+result.stderr).decode(errors="replace").replace(password, "[private]")[:600])
        return result.stdout.decode().strip()
    with ThreadPoolExecutor(max_workers=2) as pool:
        assert sorted(pool.map(run_worker, [1, 2])) == ["limited", "redeemed"]
    assert sql("SELECT COUNT(*) FROM coupon_redemptions") == "1"
    print("Two concurrent coupon transactions, one redemption and one rejection")


def payout_race():
    token = secrets.token_hex(32)
    digest = hashlib.sha256(token.encode()).hexdigest()
    zero = dict.fromkeys(["cgst", "sgst", "utgst", "igst"], "0.00")
    pricing = dict(pricing_version="2", rules_pending=[], currency="INR", gst=zero,
                   lines=[dict(zero, offer_id=1, seller_account_id=3, quantity=1, gross="10.00", discount="0.00")],
                   deliveries={"3": dict(zero, charge="0.00")}, subtotal="10.00", grand_total="10.00",
                   discount_total="0.00", shipping_total="0.00", tax_total="0.00", exclusive_tax_total="0.00")
    sql(f"""INSERT INTO users(name,email,email_verified_at,password) VALUES('Race owner','race@example.test',NOW(),'disabled');
        INSERT INTO user_roles(user_id,role_id) SELECT 3,id FROM roles WHERE name='seller_owner';
        INSERT INTO personal_access_tokens(tokenable_type,tokenable_id,name,token,abilities,created_at)
        VALUES(CONCAT('App',CHAR(92),'Models',CHAR(92),'User'),3,'isolated','{digest}','["*"]',NOW());
        INSERT INTO seller_accounts(legal_business_name,slug,status) VALUES('Race fixture','race','approved');
        INSERT INTO seller_users(user_id,seller_account_id,membership_role,status) VALUES(3,3,'owner','active');
        INSERT INTO seller_profiles(seller_account_id,submitted_by,status,details,created_at) SELECT 3,3,'approved',details,NOW() FROM seller_profiles WHERE id=1;
        INSERT INTO categories(name,slug) VALUES('Race','race');
        INSERT INTO products(category_id,created_by,name,slug,status) VALUES(1,3,'Book','qa-race','pending_review');
        INSERT INTO product_variants(product_id,name,barcode) VALUES(1,'Book','qa-race');
        INSERT INTO seller_offers(seller_account_id,product_variant_id,seller_sku,price,status) VALUES(3,1,'qa-race',10,'active');
        INSERT INTO carts(id,user_id,status) VALUES(2,3,'converted');
        INSERT INTO checkout_sessions(id,public_id,user_id,cart_id,subtotal,grand_total,pricing_snapshot,expires_at) VALUES(2,UUID(),3,2,10,10,'{{}}',NOW());
        INSERT INTO orders(id,order_number,user_id,checkout_session_id,payment_method,subtotal,grand_total,shipping_address_snapshot,pricing_snapshot,placed_at,created_at) VALUES(2,'RACE',3,2,'cod',10,10,'{{}}','{json.dumps(pricing)}',NOW(),NOW());
        INSERT INTO seller_orders(id,order_id,seller_account_id,seller_order_number,status,created_at) VALUES(3,2,3,'RACE-3','delivered',NOW());
        INSERT INTO order_items(seller_order_id,seller_offer_id,product_variant_id,product_name,seller_name,seller_sku,quantity,unit_price,line_total) VALUES(3,1,1,'Book','Race fixture','qa-race',1,10,10);
        INSERT INTO shipments(seller_order_id,carrier_name,status,delivered_at) VALUES(3,'Fixture','delivered',NOW()-INTERVAL 5 DAY);
        INSERT INTO cod_collections(seller_order_id,actor_id,amount_minor,reference,created_at) VALUES(3,1,1000,'qa-race',NOW());
        INSERT INTO seller_ledger(seller_account_id,seller_order_id,event_key,amount_minor,commission_minor,hold_days,`lines`,created_at) VALUES(3,3,'order-3',1000,125,1,'[]',NOW());
        SET @race_ledger=LAST_INSERT_ID();
        INSERT INTO seller_settlements(seller_account_id,created_by,status,net_minor) VALUES(3,1,'approved',875);
        INSERT INTO settlement_entries(seller_settlement_id,ledger_id,claimed_ledger_id) VALUES(LAST_INSERT_ID(),@race_ledger,@race_ledger);""")
    servers = []
    ports = []
    barrier = threading.Barrier(2, timeout=20)

    def request(port, key=None, amount=0):
        conn = http.client.HTTPConnection("127.0.0.1", port, timeout=60)
        try:
            headers = {"Authorization": "Bearer "+token, "Content-Type": "application/json", "Accept": "application/json"}
            path = "/api/v1/seller/accounts/3/"
            if key:
                body = json.dumps(dict(request_key=key, seller_settlement_id=3, amount_minor=amount))
                barrier.wait()
                conn.request("POST", path+"payouts", body, headers)
            else:
                conn.request("GET", path+"finance", headers=headers)
            response = conn.getresponse()
            raw = response.read()
            if key:
                return response.status
            assert response.status == 200, response.status
            return json.loads(raw)["data"]["balance"]["available"]
        finally:
            conn.close()

    try:
        for _ in range(2):
            with socket.socket() as sock:
                sock.bind(("127.0.0.1", 0))
                port = sock.getsockname()[1]
            worker = sp.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", "public/index.php"],
                              env=dict(env, APP_DEBUG="false", APP_URL=f"http://127.0.0.1:{port}"),
                              stdout=sp.DEVNULL, stderr=sp.DEVNULL, creationflags=sp.CREATE_NO_WINDOW)
            servers.append(worker)
            ports.append(port)
            for _ in range(100):
                assert worker.poll() is None
                try:
                    with socket.create_connection(("127.0.0.1", port), timeout=1):
                        break
                except OSError:
                    time.sleep(.1)
            assert request(port) == 875
        with ThreadPoolExecutor(2) as pool:
            common = str(uuid.uuid4())
            for keys, amount in [([common, common], 100), ([str(uuid.uuid4()), str(uuid.uuid4())], 775)]:
                results = sorted(pool.map(request, ports, keys, [amount]*2))
                assert results == [201, 409], results
                print("HTTP claims", amount, results)
        assert request(ports[0]) == 0
        assert sql("SELECT COUNT(*),SUM(amount_minor) FROM seller_payouts WHERE seller_settlement_id=3") == "2\t875"
        assert sql("SELECT COUNT(*) FROM payout_events e JOIN seller_payouts p ON p.id=e.seller_payout_id WHERE p.seller_account_id=3") == "2"
        print("HTTP claims reconciled, zero available")
    finally:
        for worker in servers:
            worker.terminate()
            worker.wait(timeout=15)

process = None
try:
    process = sp.Popen(server+["--bind-address=127.0.0.1", "--port=13319", "--mysqlx=OFF",
                               "--skip-log-bin", "--init-file="+str(init)], creationflags=sp.CREATE_NO_WINDOW)
    for attempt in range(90):
        assert process.poll() is None
        try:
            port, version, path = sql("SELECT @@port,VERSION(),@@datadir", None).split("\t")
            break
        except sp.CalledProcessError:
            time.sleep(1)
    else:
        raise RuntimeError("QA startup failed")
    init.unlink()
    assert port == "13319" and version == "8.4.13" and Path(path.replace("\\\\", "\\")).resolve() == data.resolve()
    print(folder.name, process.pid, port, version)
    sql("CREATE DATABASE qa_source; CREATE DATABASE qa_restored", None)
    assert sql("SELECT DATABASE()") == "qa_source"
    replacement = os.getenv("QA_REPLACEMENT_ONLY") == "1"
    if replacement or os.getenv("QA_VOUCHER_ONLY") == "1":
        migrate()
        env.update(QA_VOUCHER_DATA=str(data.resolve()), VIEW_COMPILED_PATH=str(folder))
        command = ["php", "vendor/bin/phpunit", "--do-not-cache-result", "tests/Feature/VoucherClaimTest.php"]
        if replacement:
            command = command[:-1] + ["--filter", "replacement_requires", "tests/Feature/Api/V1/ShoppingCheckoutOrdersTest.php"]
        setup = sp.run(command, env=env, stdout=sp.PIPE, stderr=sp.STDOUT)
        print(setup.stdout.decode(errors="replace").replace(password, "[private]").replace(env["APP_KEY"], "[private]")[:800])
        assert setup.returncode == 0
        if replacement:
            stock_before = int(sql("SELECT quantity_on_hand FROM inventory_items WHERE seller_offer_id=1"))
        racers = [sp.Popen(command, env=dict(env, QA_VOUCHER_RACER=str(i)), stdout=sp.PIPE, stderr=sp.STDOUT) for i in (1, 2)]
        try:
            for _ in range(300):
                if len(list(folder.glob("ready-*"))) == 2:
                    break
                time.sleep(.1)
            assert len(list(folder.glob("ready-*"))) == 2
            (folder/"start").touch()
            for racer in racers:
                output = racer.communicate(timeout=45)[0]
                print(output.decode(errors="replace").replace(password, "[private]").replace(env["APP_KEY"], "[private]")[:600])
                assert racer.returncode == 0
            assert len(list(folder.glob("won-*"))) == 1
            if replacement:
                assert sql("SELECT COUNT(*) FROM marketplace_audits WHERE action='synthetic.replacement.shipped'") == "1"
                assert sql("SELECT COUNT(*) FROM stock_reservations WHERE reference_type='replacement' AND status='committed'") == "1"
                assert sql("SELECT quantity_on_hand,quantity_reserved FROM inventory_items WHERE seller_offer_id=1") == f"{stock_before-1}\t0"
                print("One dispatch, one stock commitment, no outstanding hold")
            else:
                assert sql("SELECT COUNT(*) FROM marketplace_audits WHERE action='synthetic.voucher.claimed'") == "1"
                assert len(list(folder.glob("allocated-*"))) == 1
                assert sql("SELECT COUNT(*) FROM gift_voucher_redemptions") == "1"
                assert sql("SELECT SUM(delta_minor) FROM voucher_ledger_entries") == "400"
                assert sql("SELECT other_minor FROM voucher_ledger_entries WHERE kind='redeemed'") == "1400"
                print("One claim, one allocation, 400 remaining, other component 1400")
        finally:
            for racer in racers:
                if racer.poll() is None:
                    racer.terminate()
                    racer.wait()
        raise SystemExit(0)
    if os.getenv("QA_COUPON_ONLY") == "1":
        migrate()
        coupon_race()
        raise SystemExit(0)
    shipping_only = os.getenv("QA_SHIPPING_ONLY") == "1"
    ledger_only = not shipping_only and os.getenv("QA_LEDGER_ONLY") == "1"
    if shipping_only or ledger_only or os.getenv("QA_TAX_ONLY") == "1":
        migrate()
        assert int(sql("SELECT COUNT(*) FROM migrations")) == len(list(Path("database/migrations").glob("*.php")))
        env.update(VIEW_COMPILED_PATH=str(folder))
        if shipping_only:
            guard, test = "QA_SHIPPING_DATA", "ShippingManagementTest"
        elif ledger_only:
            guard, test = "QA_LEDGER_DATA", "LedgerReportTest"
        else:
            guard, test = "QA_TAX_DATA", "InvoiceTaxReportTest"
        env[guard] = str(data.resolve())
        result = sp.run(["php", "vendor/bin/phpunit", "--do-not-cache-result", f"tests/Feature/{test}.php"], env=env,
                        stdout=sp.PIPE, stderr=sp.STDOUT)
        print(result.stdout.decode(errors="replace").replace(password, "[private]").replace(env["APP_KEY"], "[private]")[:1200])
        if ledger_only and result.returncode == 0:
            if os.getenv("QA_HTTP_CLAIMS") == "1":
                payout_race()
            reserve = """START TRANSACTION;
                SELECT id FROM seller_accounts WHERE id=1 FOR UPDATE;
                SET @reserved=(SELECT SUM(amount_minor) FROM seller_payouts WHERE seller_account_id=1 AND status IN ('requested','approved'));
                INSERT INTO seller_payouts(seller_account_id,seller_profile_id,requested_by,request_key,amount_minor,status,seller_settlement_id,created_at)
                SELECT 1,1,2,UUID(),775,'requested',1,NOW() WHERE @reserved+775<=875;
                COMMIT;"""
            contenders = [sp.Popen(client(reserve), env=env, stdout=sp.PIPE, stderr=sp.PIPE) for _ in range(2)]
            for contender in contenders:
                contender.communicate(timeout=30)
                assert contender.returncode == 0
            assert sql("SELECT COUNT(*) FROM seller_payouts WHERE seller_settlement_id=1") == "1"
            assert sql("SELECT 875-SUM(amount_minor) FROM seller_payouts WHERE seller_account_id=1") == "0"
            print("Two competing SQL reservations, one winner, zero difference")
        raise SystemExit(result.returncode)
    files = sorted(Path("database/migrations").glob("*.php"))
    baseline = [f for f in files if f.name < "2026_12_17_171612"]
    assert len(baseline) == 43
    migrate(*["--path="+f.as_posix() for f in baseline])
    assert sql("SELECT COUNT(*) FROM migrations") == "43"
    print("Baseline ready")
    sql("""INSERT INTO users(name,email,password) VALUES('QA','qa@example.test','disabled');
    INSERT INTO categories(name,slug) VALUES('Fixture','fixture');
    INSERT INTO carts(user_id) VALUES(1);
    INSERT INTO checkout_sessions(public_id,user_id,cart_id,subtotal,grand_total,pricing_snapshot,expires_at)
      VALUES(UUID(),1,1,123.45,123.45,JSON_OBJECT('fixture',true),NOW());
    INSERT INTO orders(order_number,user_id,checkout_session_id,payment_method,subtotal,grand_total,shipping_address_snapshot,pricing_snapshot,placed_at)
      VALUES('QA-1',1,1,'cod',123.45,123.45,JSON_OBJECT('fixture',true),JSON_OBJECT('fixture',true),NOW());
    INSERT INTO seller_accounts(legal_business_name,slug,status) VALUES('QA fixture','qa','approved');
    INSERT INTO seller_orders(order_id,seller_account_id,seller_order_number) VALUES(1,1,'QA-S1');
    INSERT INTO seller_ledger(seller_account_id,seller_order_id,event_key,amount_minor,commission_minor,hold_days,`lines`,created_at)
      VALUES(1,1,'order-1',12345,345,0,JSON_OBJECT('fixture',true),NOW())""")
    before = digest()
    migrate()
    history = sql("SELECT migration,batch FROM migrations ORDER BY migration")
    assert [row.split("\t")[0] for row in history.splitlines()] == [file.stem for file in files]
    migrate()
    assert history == sql("SELECT migration,batch FROM migrations ORDER BY migration")
    verify_integrity()
    assert len(before) == 64 and before == digest()
    assert int(sql("SELECT COUNT(*) FROM migrations")) == len(files)
    print("Upgrade and replay", len(files), before)
    sql("INSERT INTO seller_settlements(seller_account_id,created_by,status,net_minor) VALUES(1,1,'pending',12000),(1,1,'pending',12000)")
    claim = "INSERT INTO settlement_entries(seller_settlement_id,ledger_id,claimed_ledger_id) VALUES(1,1,1)"
    winner = sp.Popen(client("START TRANSACTION; SELECT id FROM seller_accounts WHERE id=1 FOR UPDATE; "+
                             claim+"; SELECT GET_LOCK('qa_ready',1); SELECT SLEEP(8); COMMIT"),
                      env=env, stdout=sp.DEVNULL)
    for attempt in range(40):
        if sql("SELECT IS_USED_LOCK('qa_ready')") != "NULL":
            break
        time.sleep(.1)
    assert winner.poll() is None
    loser = sp.Popen(client(claim.replace("(1,1,1)", "(2,1,1)")), env=env, stderr=sp.PIPE)
    try:
        sql("SET innodb_lock_wait_timeout=1; START TRANSACTION; SELECT id FROM seller_accounts WHERE id=1 FOR UPDATE")
        raise AssertionError("Missing lock")
    except sp.CalledProcessError as error:
        assert b"1205" in error.stderr
    assert loser.poll() is None and winner.wait(timeout=20) == 0
    assert b"1062" in loser.communicate(timeout=10)[1] and loser.returncode != 0
    assert sql("SELECT COUNT(*) FROM settlement_entries") == "1"
    assert sql("""SELECT SUM(l.amount_minor-l.commission_minor)-MAX(s.net_minor)
        FROM settlement_entries e JOIN seller_ledger l ON l.id=e.claimed_ledger_id
        JOIN seller_settlements s ON s.id=e.seller_settlement_id""") == "0"
    print("Lock timeout, competing claim rejected, net 12000, difference zero")
    if os.getenv("QA_SETTLEMENT_ONLY") == "1":
        assert digest() == before
        assert sql("SELECT COUNT(*) FROM settlement_entries WHERE claimed_ledger_id=ledger_id") == "1"
        print("Settlement contention passed with unchanged ledger and order digest")
        raise SystemExit(0)
    if os.getenv("QA_OPERATIONS_ONLY") == "1":
        sql("""INSERT INTO marketplace_preferences(actor_id,settings,created_at)
            VALUES (1,JSON_OBJECT('brand_name','Test Store','pause_checkout',true),NOW()),
                   (1,JSON_OBJECT('brand_name','Second Store','pause_checkout',false),NOW())""")
    else:
        sql("""INSERT INTO gift_vouchers(request_key,actor_id,code_hash,suffix,recipient,value_minor,currency,issue_on,enabled,synthetic)
            VALUES(UUID(),1,REPEAT('a',64),'aaaa','synthetic',1000,'INR',CURRENT_DATE(),1,1)""")
        spend = """START TRANSACTION;
            SELECT value_minor INTO @face FROM gift_vouchers WHERE id=1 AND synthetic=1 FOR UPDATE;
            SELECT @face-COALESCE(SUM(amount_minor),0) INTO @available FROM gift_voucher_redemptions WHERE voucher_id=1;
            INSERT INTO gift_voucher_redemptions(voucher_id,request_key,amount_minor,remaining_minor,created_at)
            SELECT 1,UUID(),600,@available-600,NOW() WHERE @available>=600;"""
        first = sp.Popen(client(spend + "SELECT GET_LOCK('voucher_ready',1); SELECT SLEEP(6); COMMIT"),
                         env=env, stdout=sp.DEVNULL)
        for attempt in range(40):
            if sql("SELECT IS_USED_LOCK('voucher_ready')") != "NULL":
                break
            time.sleep(.1)
        else:
            raise AssertionError("Voucher lock was never obtained")
        assert first.poll() is None
        second = sp.Popen(client(spend + "SELECT ROW_COUNT(); COMMIT"), env=env, stdout=sp.PIPE)
        time.sleep(.3)
        assert second.poll() is None and first.wait(timeout=15) == 0
        assert second.communicate(timeout=10)[0].strip() == b"0" and second.returncode == 0
        assert sql("SELECT COUNT(*) FROM gift_voucher_redemptions WHERE remaining_minor=400") == "1"
        try:
            sql("""INSERT INTO gift_voucher_redemptions(voucher_id,request_key,amount_minor,remaining_minor,created_at)
                   SELECT voucher_id,request_key,amount_minor,remaining_minor,NOW() FROM gift_voucher_redemptions""")
            raise AssertionError("Duplicate voucher reference accepted")
        except sp.CalledProcessError as error:
            assert b"1062" in error.stderr
        assert sql("SELECT SUM(amount_minor) FROM gift_voucher_redemptions") == "600"
        print("Synthetic voucher SQL contention and duplicate rejection passed, 400 remaining")
    simulation = """INSERT INTO notice_deliveries(user_id,event_key,channel,message,status,mandatory,marketing,created_at,updated_at)
        VALUES (1,'1','campaign_test','Internal campaign simulation','queued',0,1,NOW(),NOW())"""
    sql(simulation)
    assert sql("SELECT email_snapshot IS NULL FROM notice_deliveries WHERE channel='campaign_test'") == "1"
    sql("""INSERT INTO notice_deliveries(user_id,event_key,channel,message,status,mandatory,marketing,created_at,updated_at,email_snapshot)
        VALUES (1,'receipt','email','Synthetic receipt','accepted',0,0,NOW(),NOW(),JSON_OBJECT('revision',7,'subject','QA'))""")
    assert sql("SELECT email_snapshot->>'$.revision' FROM notice_deliveries WHERE event_key='receipt'") == "7"
    try:
        sql(simulation)
        raise AssertionError("Duplicate campaign delivery accepted")
    except sp.CalledProcessError as error:
        assert b"1062" in error.stderr
    claim = """START TRANSACTION;
        UPDATE notice_deliveries SET status='sending',attempts=attempts+1
        WHERE user_id=1 AND channel='campaign_test' AND event_key='1' AND status IN ('queued','retry');"""
    first = sp.Popen(client(claim + "SELECT GET_LOCK('campaign_ready',1); SELECT SLEEP(6); COMMIT"),
                     env=env, stdout=sp.DEVNULL)
    for attempt in range(40):
        if sql("SELECT IS_USED_LOCK('campaign_ready')") != "NULL":
            break
        time.sleep(.1)
    else:
        raise AssertionError("Campaign claim was not acquired")
    second = sp.Popen(client(claim + "SELECT ROW_COUNT(); COMMIT"), env=env, stdout=sp.PIPE)
    time.sleep(.3)
    assert second.poll() is None and first.wait(timeout=15) == 0
    assert second.communicate(timeout=15)[0].strip() == b"0" and second.returncode == 0
    assert sql("SELECT attempts FROM notice_deliveries WHERE channel='campaign_test'") == "1"
    print("Campaign test unique key and competing SQL claims passed")
    # Exercise the worker failure callback and recovery on the actual MySQL rows.
    sql("""INSERT INTO notice_deliveries(user_id,event_key,channel,message,status,attempts,mandatory,marketing,created_at,updated_at)
        VALUES (1,'interrupted','email','Synthetic','sending',1,0,0,NOW(),NOW()),
               (1,'rejected','email','Synthetic','retry',4,0,0,NOW(),NOW())""")
    recovery = r"""
        require 'vendor/autoload.php';
        $app = require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $server = Illuminate\Support\Facades\DB::selectOne('SELECT DATABASE() AS db, @@port AS port, @@datadir AS folder');
        if (!$app->environment('testing') || $server->db !== 'qa_source' || (int)$server->port !== 13319 ||
            realpath($server->folder) !== realpath(getenv('QA_NOTICE_DATA')) || config('mail.default') !== 'array') {exit(2);}
        $records = Illuminate\Support\Facades\DB::table('notice_deliveries')->where('channel', 'email');
        foreach ((clone $records)->pluck('id') as $id) {
            (new App\Jobs\DeliverOrderNotice($id))->failed(null);
        }
        $records->update(['updated_at'=>now()->subHour()]);
        app(App\Services\OrderNotices::class)->recover();
    """
    result = sp.run(["php", "-r", recovery], env=dict(env, QA_NOTICE_DATA=str(data.resolve())), capture_output=True)
    if result.returncode:
        raise RuntimeError("Isolated email recovery check failed")
    assert sql("SELECT event_key,status FROM notice_deliveries WHERE channel='email' ORDER BY event_key").splitlines() == [
        "interrupted\treview", "receipt\taccepted", "rejected\tfailed"]
    assert sql("SELECT COUNT(*) FROM jobs") == "0"
    print("Interrupted email quarantined, accepted preserved, exhausted retry failed, no replay")
    if os.getenv("QA_OPERATIONS_ONLY") == "1":
        sql("""INSERT INTO gift_vouchers(request_key,actor_id,code_hash,suffix,recipient,value_minor,currency,issue_on,expires_on,enabled,synthetic)
            VALUES(UUID(),1,REPEAT('a',64),'aaaa','synthetic',1000,'INR',CURRENT_DATE(),CURRENT_DATE()+INTERVAL 1 DAY,1,1);
            INSERT INTO voucher_funding_references(reference,amount_minor,currency,source,synthetic,approved_at,voucher_id,recipient_id,approver_id,liability_owner)
            VALUES(UUID(),1000,'INR','marketplace',1,NOW(),1,1,1,'marketplace');
            INSERT INTO voucher_ledger_entries(voucher_id,funding_id,actor_id,event_key,kind,amount_minor,delta_minor,created_at)
            VALUES(1,1,1,'qa-funded','funding',1000,0,NOW()),(1,1,1,'qa-issued','issued',1000,1000,NOW());
            INSERT INTO notice_templates(topic,channel,body,active,actor_id,created_at) VALUES('marketing','email','Simulation',0,1,NOW());
            INSERT INTO campaign_simulation_receipts(delivery_id,template_id,delivery_key,captured_at)
            SELECT id,1,CONCAT('marketplace-campaign-',id),NOW() FROM notice_deliveries WHERE channel='campaign_test';
            INSERT INTO campaign_provider_events(receipt_id,event_key,outcome,created_at) VALUES(1,UUID(),'transient',NOW())""")
        assert sql("SELECT SUM(delta_minor) FROM voucher_ledger_entries") == "1000"
        storage = folder / "isolated-storage"
        (storage / "framework/views").mkdir(parents=True)
        env.update(LARAVEL_STORAGE_PATH=str(storage), MARKETPLACE_MYSQLDUMP_PATH=str(binary / "mysqldump.exe"))
        result = sp.run(["php","artisan","marketplace:db-backup","--no-interaction"], env=env, capture_output=True)
        if result.returncode:
            raise RuntimeError("Application database backup failed")
        artifact, = (storage / "app/private/backups").glob("marketplace-*.sql")
        dump = artifact.read_bytes()
        assert dump and not sql("SHOW TABLES", "qa_restored")
        print("Application-generated database backup ready")
    else:
        dump = sp.check_output([binary/"mysqldump.exe", *args, "--single-transaction", "--skip-add-drop-table",
                                "--skip-add-locks", "--set-gtid-purged=OFF", "--skip-comments", "--order-by-primary",
                                "--hex-blob", "qa_source"], env=env)
    assert not any(word in dump.upper() for word in (b"DROP TABLE", b"DROP DATABASE", b"TRUNCATE TABLE", b"DELETE FROM"))
    (folder/"fixture.sql").write_bytes(dump)
    sp.run([binary/"mysql.exe", *args, "qa_restored"], input=dump, env=env, check=True)
    for table, fields in [("voucher_ledger_entries","id,event_key,kind,amount_minor,delta_minor,funding_id"), ("campaign_provider_events","id,event_key,receipt_id,outcome"), ("marketplace_preferences","id,actor_id,settings"),("notice_deliveries","id,status,attempts,channel,email_snapshot")]:
        query = f"SELECT {fields} FROM {table} ORDER BY id"
        assert sql(query) == sql(query, "qa_restored")
    counts = inventory("qa_source")
    assert counts == inventory("qa_restored") and digest("qa_restored") == before == digest()
    for relation, fields in [("statistics", "table_name,index_name,seq_in_index,column_name,non_unique,index_type,is_visible"),
                             ("referential_constraints", "table_name,constraint_name,referenced_table_name,update_rule,delete_rule"),
                             ("key_column_usage", "table_name,column_name,constraint_name,referenced_table_name,referenced_column_name")]:
        schema = "constraint_schema" if relation == "referential_constraints" else "table_schema"
        query = f"SELECT {fields} FROM information_schema.{relation} WHERE {schema}=DATABASE() ORDER BY {fields}"
        assert sql(query) == sql(query, "qa_restored")
    result = f"Verified {len(files)} migrations, {len(counts)} tables, indexes, keys, contention, reconciliation and digest {before}"
    (folder/"verified.txt").write_text(result)
    print(result)
except sp.CalledProcessError as error:
    print((error.stderr or b"").decode(errors="replace")[:350].replace(password, "[private]"))
    raise
finally:
    init.unlink(missing_ok=True)
    if process and process.poll() is None:
        try:
            sp.run([binary/"mysqladmin.exe", *args, "shutdown"], env=env, timeout=30)
            process.wait(timeout=20)
        finally:
            if process.poll() is None:
                process.terminate()
