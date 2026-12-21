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
    if os.getenv("QA_TAX_ONLY") == "1":
        migrate()
        assert int(sql("SELECT COUNT(*) FROM migrations")) == len(list(Path("database/migrations").glob("*.php")))
        env.update(QA_TAX_DATA=str(data.resolve()), VIEW_COMPILED_PATH=str(folder))
        result = sp.run(["php", "vendor/bin/phpunit", "tests/Feature/InvoiceTaxReportTest.php"], env=env,
                        stdout=sp.PIPE, stderr=sp.STDOUT)
        print(result.stdout.decode(errors="replace").replace(password, "[private]").replace(env["APP_KEY"], "[private]")[:1200])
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
    migrate()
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
    dump = sp.check_output([binary/"mysqldump.exe", *args, "--single-transaction", "--skip-add-drop-table",
                            "--skip-add-locks", "--set-gtid-purged=OFF", "--skip-comments", "--order-by-primary",
                            "--hex-blob", "qa_source"], env=env)
    assert not any(word in dump.upper() for word in (b"DROP TABLE", b"DROP DATABASE", b"TRUNCATE TABLE", b"DELETE FROM"))
    (folder/"fixture.sql").write_bytes(dump)
    sp.run([binary/"mysql.exe", *args, "qa_restored"], input=dump, env=env, check=True)
    counts = inventory("qa_source")
    assert counts == inventory("qa_restored") and digest("qa_restored") == before == digest()
    for relation, fields in [("statistics", "table_name,index_name,seq_in_index,column_name,non_unique"),
                             ("key_column_usage", "table_name,column_name,constraint_name,referenced_table_name,referenced_column_name")]:
        query = "SELECT "+fields+" FROM information_schema."+relation+" WHERE table_schema=DATABASE() ORDER BY "+fields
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
