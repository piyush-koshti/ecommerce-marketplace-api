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
from contextlib import ExitStack, closing, contextmanager
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path


def capture(page, name):
    if os.getenv("QA_SCREENSHOTS"):
        page.screenshot(path=Path(os.environ["QA_SCREENSHOTS"]) / (name+".png"), full_page=True, animations="disabled")

def storefront_checks(browser, buyer, data, directory, origin, responsive):
    # Book covers and sample catalogue entries exist only in this temporary QA fixture.
    art = browser.new_page(viewport={"width":480, "height":480})
    covers = Path(directory, "storage/app/public/homepage")
    covers.mkdir(parents=True, exist_ok=True)
    titles = ["The Quiet Coast", "Field Notes", "City by Night", "The Orchard", "Open Roads", "Paper Boats",
              "Wild Gardens", "Summer Letters", "Sea Glass", "Light & Shadow", "Atlas of Clouds", "The Green Door", "North Wind"]
    palette = ["#16465a","#ad4923","#33325e","#3b5946","#186d77","#9d4055"]
    with data:
        for index, title in enumerate(titles):
            art.set_content(f'''<body style="margin:0;display:grid;place-items:center;background:#f2f4f7">
                <div style="width:210px;height:320px;padding:24px;background:{palette[index%6]};color:#fff3d9;
                font:32px Georgia;box-shadow:inset 8px 0 #0002,8px 18px 24px #15213435;transform:rotate(-6deg)">
                <small style="font:12px Arial;letter-spacing:4px">TEST EDITION</small>
                <div style="height:90px;margin-top:18px">{title}</div>
                <div style="margin:20px auto;width:140px;height:140px;background:#ffd18c;border-radius:50%;
                border:10px double {palette[index%6]}"></div></div></body>''')
            path = covers / f"book{index}.png"
            art.screenshot(path=path)
            product = data.execute("insert into products(category_id,created_by,name,slug,status,approved_at) values(1,2,?,?,'approved',CURRENT_TIMESTAMP)",
                                   (title, f"edition-{index}")).lastrowid
            variant = data.execute("insert into product_variants(product_id,name,attribute_values) values(?,'Paperback',?)",(product, json.dumps({'binding':'Soft cover'}))).lastrowid
            offer = data.execute("insert into seller_offers(seller_account_id,product_variant_id,seller_sku,price,status) values(1,?,?,?,'active')",
                                 (variant, f"qa-edition-{index}", 120+index*15)).lastrowid
            data.execute("insert into inventory_items(seller_offer_id,quantity_on_hand) values(?,6)",(offer,))
            gallery = Path(directory, "storage/app/public/products", str(product))
            gallery.mkdir(parents=True, exist_ok=True)
            (gallery / path.name).write_bytes(path.read_bytes())
            data.execute("insert into product_media(product_id,path,mime_type,size_bytes,alt_text) values(?,?,'image/png',?,?)",
                         (product, f"products/{product}/"+path.name, path.stat().st_size, title))
        (gallery / "book0.png").write_bytes((covers / "book0.png").read_bytes())
        data.execute("insert into product_media(product_id,path,mime_type,size_bytes,alt_text,sort_order) values(?,?,'image/png',?,'Second cover',2)",
                     (product, f"products/{product}/book0.png", (covers/"book0.png").stat().st_size))
        data.execute("update categories set image_path='homepage/book1.png' where id=1")
        data.execute("insert into categories(name,slug,parent_id,is_active) values('Fiction','fiction',1,1),('Hidden QA','hidden-qa',1,0)")
    art.close()

    def snapshots(name):
        responsive(buyer)
        capture(buyer, name)
        buyer.set_viewport_size({"width":390,"height":850})
        capture(buyer, "mobile-"+name)
        buyer.set_viewport_size({"width":1440,"height":850})

    guest = browser.new_page()
    for path in ("login", "register", "forgot-password", "reset-password", "verify-email", "verify-otp"):
        assert guest.goto(origin+"/account/"+path).ok
        responsive(guest)
        if path in ("login","register"):
            capture(guest, path)
    guest.close()
    buyer.goto(origin+"/account")
    expect(buyer.locator(".account-layout")).to_be_visible()
    snapshots("account")
    buyer.goto(origin)
    snapshots("homepage")
    buyer.locator(".departments summary").press("Enter")
    expect(buyer.locator(".department-links")).to_contain_text("Fiction")
    expect(buyer.locator(".department-links")).not_to_contain_text("Hidden QA")
    capture(buyer, "navigation")
    buyer.locator(".department-links a").first.click()
    expect(buyer.locator(".product-card")).to_have_count(12)
    snapshots("catalogue")
    buyer.set_viewport_size({"width":390,"height":850})
    expect(buyer.locator("[data-cart-count]")).to_be_visible()
    buyer.locator("[data-mobile-menu-toggle]").click()
    expect(buyer.locator("[data-mobile-nav]")).to_be_visible()
    buyer.keyboard.press("Escape")
    expect(buyer.locator("[data-mobile-nav]")).to_be_hidden()
    buyer.locator(".catalog-filters summary").click()
    buyer.locator(".filter-form [name=sort]").select_option("price_asc")
    buyer.locator(".filter-form [name=min_price]").fill("110")
    buyer.locator(".filter-form button").click()
    expect(buyer.locator(".product-card")).to_have_count(12)
    buyer.locator(".pagination-wrap a[href*='page=2']:visible").first.click()
    assert "sort=price_asc" in buyer.url and "min_price=110" in buyer.url
    expect(buyer.locator(".product-card")).to_have_count(1)
    buyer.locator("#store-search").fill("North Wind")
    buyer.locator(".search-submit").click()
    expect(buyer.locator(".product-card")).to_have_count(1)
    snapshots("search")
    buyer.locator(".product-card-link").first.click()
    expect(buyer.locator("[data-gallery-main]")).to_be_visible()
    buyer.get_by_text("Specifications for Paperback").click()
    expect(buyer.get_by_text("Soft cover")).to_be_visible()
    snapshots("product")
    expect(buyer.locator("[data-viewer-thumbs] button")).to_have_count(2)
    buyer.locator("[data-gallery-item]").last.click()
    expect(buyer.locator("[data-gallery-main]")).to_have_attribute("alt","Second cover")
    buyer.locator(".detail-info [data-compare]").click()
    expect(buyer.locator("[data-lists] table")).to_contain_text("North Wind")
    snapshots("compare")
    buyer.locator("[data-lists] table [data-remove]").click()
    expect(buyer.locator("[data-lists] table")).to_have_count(0)
    buyer.goto(origin+"/products?q=Browser")
    expect(buyer.locator(".product-card [data-add-cart]")).to_have_count(0)
    buyer.locator(".product-card-link").first.click()
    buyer.locator("[data-offer-select]").select_option("2")
    with buyer.expect_response("**/wishlist/items"):
        buyer.locator(".detail-info [data-wishlist-add]").click()
    buyer.goto(origin+"/wishlist")
    expect(buyer.locator("[data-wishlist-remove]")).to_be_visible()
    snapshots("wishlist")
    buyer.locator("[data-wishlist-remove]").click()
    expect(buyer.locator("[data-wishlist-page]")).to_contain_text("Your wishlist is empty")
    buyer.goto(origin+"/products?q=North")
    with buyer.expect_response("**/cart/items"):
        buyer.locator("[data-add-cart]").first.click()
    buyer.goto(origin+"/cart")
    qty = buyer.locator("[data-cart-quantity]")
    expect(qty).to_have_value("1")
    qty.fill("2")
    qty.press("Tab")
    expect(buyer.locator(".cart-summary")).to_contain_text("600.00")
    snapshots("cart")
    buyer.locator("[data-cart-remove]").click()
    expect(buyer.locator("[data-cart-page]")).to_contain_text("Your bag is empty")
    print("Storefront responsive navigation, auth, account, catalogue, filters, pagination, gallery, comparison, wishlist and cart passed")




from playwright.sync_api import expect, sync_playwright


@contextmanager
def browser_engine(manual):
    # Windows broadcasts Ctrl+C to console children. Let the driver inherit
    # the ignore flag, then restore normal console handling for this launcher.
    with ExitStack() as stack:
        if manual and os.name == "nt":
            import ctypes
            console_handler = ctypes.windll.kernel32.SetConsoleCtrlHandler
            if not console_handler(None, True):
                raise ctypes.WinError()
            try:
                engine = stack.enter_context(sync_playwright())
            finally:
                if not console_handler(None, False):
                    raise ctypes.WinError()
        else:
            engine = stack.enter_context(sync_playwright())
        yield engine


def configure_checkout(data, shipping=True, tax=True):
    rules = []
    if shipping:
        rules.append((0, 'shipping', '*', dict(serviceable=True, charge='10.00', gst_rate='5', gst_mode='exclusive')))
    rules.append((1, 'seller_gst', 'profile', dict(gstin='24ABCDE1234F1Z5',state_code='24',legal_name='Sample Books')))
    if tax:
        for offer in ('1','2'):
            rules.append((0, 'tax', offer, dict(hsn='1234',tax_class='Printed books',rate='5',mode='exclusive')))
    with data:
        data.executemany('insert into checkout_rules(scope,type,code,settings) values(?,?,?,?)',
                         [(scope,kind,code,json.dumps(settings)) for scope,kind,code,settings in rules])


def check_clothing(browser, origin, directory, data):
    from PIL import Image
    folder=Path(directory,'storage/app/public/products/1')
    folder.mkdir(parents=True,exist_ok=True)
    with data:
        for key,shade,size,price,units in [(1,'Navy','M',80,5),(2,'Sand','M',100,5),(3,'Sand','L',100,2),(4,'Navy','L',80,0)]:
            if key>2:
                data.execute('insert into product_variants(id,product_id,name) values(?,1,?)',(key,shade+' / '+size))
                data.execute("insert into seller_offers(seller_account_id,product_variant_id,seller_sku,price,status) values(1,?,?,?,'active')",(key,'QA-'+str(key),price))
                data.execute("insert into inventory_items(seller_offer_id,quantity_on_hand) values(?,?)",(key,units))
            data.execute("update product_variants set name=?,attribute_values=? where id=?",(shade+' / '+size,json.dumps(dict(size=size,colour=shade)),key))
            path=folder/f'view-{key}-colour-{shade.lower()}.webp'
            Image.new('RGB',(120+key,160),'navy' if shade=='Navy' else 'tan').save(path)
            data.execute("insert into product_media(product_id,path,mime_type,size_bytes,alt_text,sort_order) values(1,?,'image/webp',?,?,?)",('products/1/'+path.name,path.stat().st_size,shade+' '+str(key),key))
    page=browser.new_page()
    page.set_default_timeout(30000)
    errors=[]
    page.on('pageerror',lambda error: errors.append(str(error)))
    for width in (390,768,1440):
        page.set_viewport_size(dict(width=width,height=900))
        assert page.goto(origin+'/products/browser-fixture').ok
        colour=page.locator('[data-choice=colour]')
        size=page.locator('[data-choice=size]')
        expect(colour).to_be_visible()
        colour.select_option('Navy')
        assert size.locator('option[value=L]').evaluate('option => option.disabled')
        expect(page.locator('[data-detail-price]')).to_contain_text('80')
        colour.select_option('Sand')
        size.select_option('L')
        expect(page.locator('[data-detail-price]')).to_contain_text('100')
        expect(page.locator('[data-detail-quantity]')).to_have_attribute('max','2')
        expect(page.locator('[data-offer-select]')).to_have_value('3')
        expect(page.locator('[data-gallery-main]')).to_have_attribute('alt','Sand 2')
        assert page.evaluate('document.documentElement.scrollWidth<=innerWidth')
        capture(page,'choices-'+str(width))
        page.locator('[data-enlarge]').click()
        page.locator('[data-step="1"]').click()
        expect(page.locator('[data-current-image]')).to_have_attribute('alt','Sand 3')
        page.locator('[data-zoom]').click()
        assert page.locator('.gallery-zoom').evaluate('el=>el.scrollWidth>el.clientWidth')
        page.keyboard.press('Escape')
    page.locator('[data-detail-add]').click()
    expect(page.get_by_text('Added to your bag.',exact=True)).to_be_visible()
    assert data.execute('select seller_offer_id,quantity from cart_items').fetchall()==[(3,1)]
    assert not errors,errors
    print('Gallery, zoom, colour, size, unavailable combination, price, quantity and cart passed')


def check_media_settings(page, origin, password, data):
    from PIL import Image
    import struct
    import zlib

    page.set_default_timeout(60000)
    page.set_viewport_size(dict(width=1280,height=900))
    settings = origin+'/admin/settings'
    field = page.locator('[name=image_limit_mib]')
    def set_limit(previous, limit):
        assert page.goto(settings).ok
        expect(field).to_have_value(str(previous))
        expect(page.get_by_text('PHP per file 12M',exact=False)).to_contain_text('128M')
        field.fill(str(limit))
        page.locator('[name=current_password]').fill(password)
        page.get_by_role('button',name='Save settings').click()
        page.get_by_role('button',name='Confirm',exact=True).click()
        expect(page.get_by_role('status')).to_contain_text('Marketplace settings saved')
        page.reload()
        expect(field).to_have_value(str(limit))
        capture(page,'settings-'+str(limit))

    with tempfile.TemporaryDirectory() as tmp:
        def png(size):
            path=Path(tmp,str(size)+'.png')
            Image.effect_noise((640,480),50).save(path)
            raw=path.read_bytes()
            # A private ancillary PNG chunk makes the byte boundary exact.
            payload=b'qaQa'+bytes(size-len(raw)-12)
            path.write_bytes(raw[:-12]+struct.pack('>I',len(payload)-4)+payload+struct.pack('>I',zlib.crc32(payload))+raw[-12:])
            assert path.stat().st_size==size
            return path

        def gallery(limit):
            assert page.goto(origin+'/admin/products/1/edit').ok
            page.get_by_role('button',name='Images',exact=True).click()
            picker=page.locator('[name="photos[]"]')
            expect(picker).to_have_attribute('data-file-limit',str(limit*1048576))
            return picker

        def upload(limit):
            picker=gallery(limit)
            picker.set_input_files(png(limit*1048576))
            page.wait_for_function("""() => document.querySelector('[name="photos[]"]').validity.valid""")
            page.get_by_role('button',name='Save',exact=True).click()
            page.get_by_role('button',name='Confirm',exact=True).click()
            expect(page.get_by_role('status')).to_contain_text('Images uploaded: 1')
            capture(page,'uploaded-'+str(limit))

        def reject(limit):
            picker=gallery(limit)
            picker.set_input_files(png(limit*1048576+1))
            expect(page.locator('[data-previews]')).to_contain_text('Too large by 1 byte.')
            assert not picker.evaluate('el=>el.validity.valid')
            page.evaluate('window.scrollTo(0,0)')
            capture(page,'rejected-'+str(limit))
            result=picker.evaluate("""async el=>{
                const res=await fetch(el.form.action,{method:'POST',body:new FormData(el.form),headers:{Accept:'application/json'}});
                return [res.status, Object.keys((await res.json()).errors)];
            }""")
            assert result[0]==422 and 'photos.0' in result[1], result
            page.once('dialog',lambda dialog:dialog.accept())
            page.reload()

        upload(5)
        reject(5)
        set_limit(5,10)
        for path in ['catalogue/categories/1/edit','catalogue/brands/1/edit','content/create?kind=banner']:
            assert page.goto(origin+'/admin/'+path).ok
            expect(page.locator('[data-file-limit]').first).to_have_attribute('data-file-limit','10485760')
        upload(10)
        reject(10)
        saved=data.execute('select id,path from product_media order by id').fetchall()
        set_limit(10,5)
        reject(5)
        gallery(5)
        assert saved==data.execute('select id,path from product_media order by id').fetchall()
        capture(page,'retained-images')
        print('Native PHP limits, exact 5 and 10 MiB uploads, one-byte overflows, settings reloads and retained images passed')


def check_admin_pages(browser, origin, password, data):
    configure_checkout(data)
    with data:
        for table in ('brands','attributes'):
            data.execute(f"insert into {table}(name,slug) values('Sample','sample')")
        data.execute("insert into customer_groups(name,active) values('Readers',1)")
        data.execute("insert into store_locations(code,name,address,contact,hours,active) values('QA','Sample','Test street','Demo','Weekdays',1)")
        data.execute("insert into storefront_content(kind,slug,title,body,position,active) values('page','testing','Testing','Sample',1,1)")
        data.execute("insert into users(name,email,email_verified_at,password) select 'Demo agent','agent@example.test',CURRENT_TIMESTAMP,password from users where id=2")
        data.execute("insert into user_roles(user_id,role_id) select 4,id from roles where name='support_agent'")
        coupon = dict(active=True,kind='fixed',value='10.00',starts_at='2025-01-01T00:00:00+00:00',
                      ends_at='2035-01-01T00:00:00+00:00',registered_only=True,reduces_taxable_value=True)
        data.execute("insert into checkout_rules(type,code,settings) values('coupon','BOOK',?)",(json.dumps(coupon),))
    page = browser.new_page()
    page.set_default_timeout(15000)
    page.goto(origin+'/admin/login')
    for width in (390,768,1024,1440,1920):
        page.set_viewport_size(dict(width=width,height=900))
        assert page.evaluate('document.documentElement.scrollWidth<=innerWidth')
    capture(page,'admin-login')
    page.get_by_label('Email').fill('staff@example.test')
    page.get_by_label('Password',exact=True).fill(password)
    page.get_by_role('button',name='Sign in').click()
    page.wait_for_url(origin+'/admin')
    if os.getenv('QA_STAGE') == 'media':
        check_media_settings(page, origin, password, data)
        return
    if os.getenv('QA_STAGE'):
        for path,name,group in [('', 'sidebar','Catalogue'),('checkout/coupon','coupons','Operations'),('checkout/coupon/create','add','Operations'),('checkout/coupon/5/edit','edit','Operations'),('settings','settings','Administration'),('products/1/edit','images','Catalogue')]:
            for width in (390,768,1024,1280,1440):
                page.set_viewport_size(dict(width=width,height=900))
                assert page.goto(origin+'/admin'+('/'+path if path else '')).ok, path
                page.wait_for_selector('#administration summary',state='attached')
                if name=='images':
                    page.get_by_role('button',name='Images',exact=True).click()
                if name=='sidebar' and width<1024:
                    page.locator('#toggle-navigation').click()
                if os.getenv('QA_STAGE')=='after':
                    assert page.locator('#administration summary').all_text_contents()==['Catalogue','Operations','Administration','Finance']
                    assert page.locator('#administration details[open] summary').text_content()==group
                    assert page.locator('#administration [aria-current]').count()==1
                    assert page.evaluate('document.documentElement.scrollWidth<=innerWidth'), (path,width)
                capture(page,f'{name}-{width}')
        if os.getenv('QA_STAGE')=='after':
            assert page.goto(origin+'/admin/settings').ok
            field = page.locator('[name=image_limit_mib]')
            expect(field).to_have_value('5')
            field.fill('10')
            page.locator('[name=current_password]').fill(password)
            page.get_by_role('button',name='Save settings').click()
            page.get_by_role('button',name='Confirm',exact=True).click()
            expect(page.get_by_role('status')).to_contain_text('Marketplace settings saved',timeout=30000)
            page.reload()
            expect(field).to_have_value('10')
            assert page.goto(origin+'/admin/products/1/edit').ok
            page.get_by_role('button',name='Images',exact=True).click()
            expect(page.get_by_text('Each file must be at most 10 MiB',exact=False)).to_be_visible()
            print('Media policy saved, reloaded and reflected in product picker')
        return
    routes = ['', 'activity','balances/1','campaigns','campaigns/create','customers','customers/2/history',
              'health','inventory','marketing','notices','orders','orders/1','profile','ratings','reports',
              'sellers','sellers/groups/create','settings','settlements/1','support','vouchers','vouchers/create',
              'products/1/review','content?kind=faq','content?kind=banner','content/create?kind=banner','content/create?kind=faq']
    for module,key in [('catalogue/categories',1),('catalogue/attributes',1),('catalogue/brands',1),
                       ('checkout/shipping',1),('checkout/tax',3),('checkout/coupon',5),
                       ('content',1),('customer-fields',1),('customer-groups',1),('email-templates','order_confirmation'),
                       ('locations',1),('order-statuses','confirmed'),('products',1),('staff',4)]:
        routes.extend([module,module+'/create',f'{module}/{key}/edit'])
    failures = []
    page.on('pageerror',lambda error: failures.append(str(error)[:140]))
    for path in routes:
        page.set_viewport_size(dict(width=1440,height=900))
        response = page.goto(origin+'/admin'+('/'+path if path else ''))
        if not response.ok:
            failures.append((path,response.status))
            print('FAIL',path,response.status)
            continue
        if path=='settings':
            for tab in ('returns','labels','general'):
                page.locator(f'button[aria-controls={tab}]').click()
                expect(page.locator('#'+tab)).to_be_visible()
        if path=='':
            links = page.locator('#administration a')
            assert links.count()>10
        if path=='finance/ledger':
            routes.extend(link.split('/admin/')[1] for link in page.locator('nav[aria-label="Financial reports"] a').evaluate_all("els=>els.map(el=>el.href)") if '/finance/' in link and 'ledger' not in link)
        if path=='activity':
            routes.append('finance/ledger')
        name='admin-'+(re.sub('[/?=]','-',path) or 'overview')
        button=page.locator('[data-panel]')
        if button.count():
            expect(page.locator('#filters')).to_be_hidden()
            button.click()
            expect(page.locator('#filters')).to_be_visible()
            assert page.locator('#filters [name=per_page]').count()
            button.click()
        if page.locator('#management-form').count():
            assert page.locator('button[form=management-form]').evaluate("el=>el.form.id==='management-form'")
        for width in (1440,768,1024,1920,390):
            page.set_viewport_size(dict(width=width,height=900))
            page.evaluate('new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)))')
            if not page.evaluate('document.documentElement.scrollWidth<=innerWidth'):
                failures.append((path,width,'overflow'))
            page.mouse.move(0,0)
            capture(page,name if width==1440 else f'{name}-{width}')
            if path == 'products':
                menu = page.locator('.admin-more').first
                menu.locator('summary').click()
                opener = menu.get_by_role('button', name='View details')
                opener.click()
                expect(page.locator('dialog[open]')).to_have_count(1)
                capture(page,f'admin-preview-{width}')
                page.keyboard.press('Escape')
                expect(opener).to_be_focused()
                menu.locator('summary').click()
                page.locator('[data-dialog="metadata-import"]').click()
                expect(page.locator('#metadata-import')).to_be_visible()
                capture(page,f'admin-import-{width}')
                page.keyboard.press('Escape')
                expect(page.locator('#metadata-import')).to_be_hidden()
            if path == 'inventory':
                expect(page.locator('main table').first).to_be_visible()
                expect(page.locator('main article')).to_have_count(0)
                expect(page.locator('main tbody').first).to_contain_text('Paperback')
                expect(page.locator('main tbody').first).to_contain_text('Sample Books')
                expect(page.locator('main tbody').first).to_contain_text('Browser fixture')
            if button.count():
                button.click()
                if not page.evaluate('document.documentElement.scrollWidth<=innerWidth'):
                    failures.append((path,width,'expanded overflow'))
                if path in ('catalogue/categories','finance/ledger','customers','orders','inventory','reports','sellers'):
                    capture(page,name+'-filter-'+str(width))
                button.click()
        active=page.locator('#administration [aria-current]')
        if path!='profile' and active.count()!=1:
            failures.append((path,'active'))
        print('PAGE',path or 'overview',button.count(),active.first.text_content() if active.count() else '-')
    assert not failures, failures
    print('Admin matrix passed',len(routes))


def checkout_customer(browser, origin, password, guest=False):
    page = browser.new_page()
    page.goto(origin + "/products/browser-fixture")
    if not guest:
        page.evaluate("""async password => {
            const response = await fetch('/api/v1/auth/login',{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json'},body:JSON.stringify({login:'author@example.test',password})})
            if (!response.ok) throw new Error('QA login ' + response.status)
            sessionStorage.setItem('marketplace_access_token',(await response.json()).data.access_token)
        }""", password)
    page.locator("[data-offer-select]").select_option("2")
    with page.expect_response("**/cart/items") as added:
        page.locator("[data-detail-add]").click()
    assert added.value.ok
    page.goto(origin+"/checkout")
    if guest:
        page.locator('[name=email]').fill('guest@example.test')
    page.locator("[name=same_billing]").uncheck()
    for group in ("shipping","billing"):
        fields = page.locator(f"[data-address={group}]")
        for key,value in dict(recipient_name="Synthetic buyer",mobile="9876543210",address_line_1=group+" road",
                              city="Ahmedabad",postal_code="380001").items():
            fields.locator(f"[name={key}]").fill(value)
        fields.locator("[name=state]").select_option("24")
    return page


def check_manual_login(page, origin, name, password):
    email = name + "@example.test"
    if name in ("staff", "finance"):
        assert any(c["secure"] and c["httpOnly"] and c["sameSite"] == "Lax"
                   for c in page.context.cookies() if c["name"] != "market_visit")
        assert page.locator("input[name=_token]").first.input_value()
        assert page.request.post(origin + "/admin/login", ignore_https_errors=True).status == 419
        for attempt in (password + "!", password):
            page.get_by_label("Email").fill(email)
            page.get_by_label("Password", exact=True).fill(attempt)
            page.get_by_role("button", name="Sign in").click()
            if attempt != password:
                expect(page.get_by_text("Unable to sign in with these credentials.")).to_be_visible()
        expect(page).to_have_url(origin + "/admin")
        expect(page.get_by_role("heading", name="Overview")).to_be_visible()
        if name == "finance":
            assert page.goto(origin + "/admin/vouchers").ok
            assert page.goto(origin + "/admin/staff").status == 403
    else:
        form = page.locator('[data-auth-form="login"]')
        for attempt in (password + "!", password):
            form.locator("[name=login]").fill(email)
            form.locator("[name=password]").fill(attempt)
            form.locator("[name=password]").press("Enter")
            if attempt != password:
                expect(page.get_by_text("The provided credentials are incorrect.")).to_be_visible()
        expect(page).to_have_url(origin + "/")
        if name == "owner":
            page.goto(origin + "/seller")
            expect(page.locator("[data-workspace]")).to_contain_text("Order activity")
        else:
            page.goto(origin + "/account")
            expect(page.locator("[data-account-page]")).to_contain_text("Dashboard")
            assert page.evaluate("""async () => (await fetch('/api/v1/seller/accounts/1/orders', {
                headers: {Accept:'application/json', Authorization:'Bearer '+sessionStorage.marketplace_access_token}
            })).status""") in (403, 404)
        page.goto(origin + "/admin")
        expect(page).to_have_url(origin + "/admin/login")
    print(name, "login, dashboard and rejection checks passed", flush=True)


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
            if re.fullmatch(r"/storage/homepage/[A-Za-z0-9]+\.png", self.path) and os.getenv("QA_JOURNEY") in ("multi", "storefront"):
                image = Path(directory, "storage/app/public/homepage", Path(self.path).name).read_bytes()
                self.send_response(200)
                self.send_header("Content-Type", "image/png")
                self.end_headers()
                self.wfile.write(image)
                return
            with closing(http.client.HTTPConnection(address, timeout=90)) as conn:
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
        do_PATCH = do_GET
        do_PUT = do_GET
        do_DELETE = do_GET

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
    manual = os.getenv("QA_JOURNEY") == "manual"
    with ThreadingHTTPServer(("127.0.0.1", 8897 if manual else 0), Proxy) as proxy, closing(sqlite3.connect(db)) as data, browser_engine(manual) as engine, ExitStack() as cleanup:
        proxy.socket = tls.wrap_socket(proxy.socket, server_side=True)
        thread = threading.Thread(target=proxy.serve_forever, daemon=True)
        thread.start()
        cleanup.callback(thread.join)
        cleanup.callback(proxy.shutdown)
        origin = f"https://127.0.0.1:{proxy.server_port}"
        browser = engine.chromium.launch(headless=not manual, handle_sigint=not manual, args=["--ignore-certificate-errors-spki-list=" + pin])
        if os.getenv("QA_JOURNEY"):
            with data:
                data.execute("update products set status='approved', approved_at=CURRENT_TIMESTAMP, approved_by=1, moderation_note='Staff review only' where id=1")
                data.execute("insert into product_variants(product_id,name) values(1,'Hardcover')")
                data.execute("insert into seller_offers(seller_account_id,product_variant_id,seller_sku,price,status) values(1,1,'paper',80,'active'),(1,2,'hard',100,'active')")
                data.execute("insert into inventory_items(seller_offer_id,quantity_on_hand) values(1,5),(2,5)")
                data.execute("insert into users(name,email,email_verified_at,password) select 'Owner','owner@example.test',CURRENT_TIMESTAMP,password from users where id=2")
                data.execute("insert into seller_users(user_id,seller_account_id,membership_role,status) values(3,1,'owner','active')")
                data.execute("insert into user_roles(user_id,role_id) select 3,id from roles where name='seller_owner'")
            if os.getenv("QA_JOURNEY") == "clothing":
                cleanup.callback(browser.close)
                check_clothing(browser,origin,directory,data)
                return
            if os.getenv("QA_JOURNEY") == "matrix":
                cleanup.callback(browser.close)
                check_admin_pages(browser,origin,password,data)
                return
            if os.getenv("QA_JOURNEY") == "catalogue":
                cleanup.callback(browser.close)
                page = browser.new_page()
                page.set_default_timeout(90000)
                page.goto(origin + "/admin/login")
                page.get_by_label("Email").fill("staff@example.test")
                page.get_by_label("Password", exact=True).fill(password)
                page.get_by_role("button", name="Sign in").click()
                page.wait_for_url(origin + "/admin*")
                art = browser.new_page(viewport={"width":320,"height":200})
                files = []
                for colour, title in [("#123054","Books"),("#ae4814","Reading")]:
                    art.set_content(f'<body style="background:{colour};color:white;text-align:center;font:36px Georgia;padding:60px">{title}</body>')
                    files.append(dict(name=title+".png",mimeType="image/png",buffer=art.screenshot()))
                art.close()

                def visit(path):
                    response = page.goto(origin + path)
                    assert response.ok, (path,response.status)

                def shot(name):
                    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth"), name
                    page.evaluate("Promise.all(document.getAnimations().filter(a=>a.effect.getTiming().iterations===1).map(a=>a.finished.catch(()=>{})))")
                    if page.locator('dialog[open]').count() and os.getenv('QA_SCREENSHOTS'):
                        page.screenshot(path=Path(os.environ['QA_SCREENSHOTS']) / f'{name}-{width}.png')
                    else:
                        capture(page, name + "-" + str(width))

                def loaded(selector):
                    photo = page.locator(selector).first
                    photo.scroll_into_view_if_needed()
                    photo.evaluate("img => img.decode()")
                    assert photo.evaluate("img => img.naturalWidth > 0")

                for width in (390,768,1440):
                    page.set_viewport_size({"width":width,"height":900})
                    visit("/admin/catalogue/categories/1/edit")
                    page.locator('[name=image]').set_input_files(files[0])
                    page.get_by_role("button", name="Update category",exact=True).click()
                    page.get_by_role("button",name="Confirm",exact=True).click()
                    page.wait_for_url("**/admin/catalogue/categories", timeout=30000)
                    visit("/admin/catalogue/categories/1/edit")
                    page.reload()
                    loaded('img[src*="catalogue/categories"]')
                    shot("category-admin")
                    visit("/")
                    page.reload()
                    loaded(".category-photo")
                    shot("category-home")
                    visit("/admin/products/create")
                    shot("add-product")
                    with data:
                        data.execute("insert into product_media(product_id,path,mime_type,size_bytes,sort_order) values(1,'demo-qa/demo-qa-cup.svg','image/svg+xml',6,9)")
                    visit("/admin/products/1/edit")
                    shot("edit-product")
                    if width == 390:
                        page.locator('#management-form input[name=name]').fill('Unsaved fixture')
                        page.once('dialog', lambda prompt: prompt.dismiss())
                        page.locator('.admin-tools a').click(no_wait_after=True)
                        expect(page.locator('#management-form input[name=name]')).to_have_value('Unsaved fixture')
                        page.locator('#management-form input[name=name]').fill('Browser fixture')
                    page.get_by_role("button",name="Images",exact=True).click()
                    legacy = page.locator('article').filter(has_text='demo-qa-cup.svg')
                    expect(legacy).to_contain_text("Preview unavailable")
                    remove = legacy.get_by_label("Remove on save")
                    remove.check()
                    legacy.get_by_label("Alternative text").fill("Unsaved caption")
                    save = page.get_by_role("button", name="Save", exact=True)
                    save.click()
                    confirmation = page.get_by_role("dialog", name="Confirm image removal")
                    expect(confirmation).to_contain_text("The selected images will be removed when you save this product.")
                    shot("confirm-removal")
                    confirmation.get_by_text("Cancel", exact=True).click()
                    expect(remove).to_be_checked()
                    expect(legacy.get_by_label("Alternative text")).to_have_value("Unsaved caption")
                    save.click()
                    confirmation.get_by_text("Save changes", exact=True).click()
                    page.wait_for_url("**/admin/products")
                    expect(page.get_by_role("status").filter(has_text="Images removed: 1")).to_be_visible()
                    visit("/admin/products/1/edit")
                    page.get_by_role("button",name="Images",exact=True).click()
                    expect(legacy).to_have_count(0)
                    if width == 390:
                        page.locator('[name="photos[]"]').set_input_files(files[:1])
                        loaded("[data-previews] img")
                        page.get_by_role("button",name="Save",exact=True).click()
                        page.get_by_role("button",name="Confirm",exact=True).click()
                        page.wait_for_url("**/admin/products")
                        visit("/admin/products/1/edit")
                        page.get_by_role("button",name="Images",exact=True).click()
                        from PIL import Image
                        baseline = os.getenv("QA_UPLOAD_BASELINE")
                        paths = []
                        for index in range(4):
                            path = Path(directory, f"gallery-{index}.png")
                            size = 320 if baseline and index < 3 else 2240
                            Image.effect_noise((size,size),65).save(path)
                            paths.append(path)
                        assert 4700000 < paths[-1].stat().st_size < 5242880
                        page.locator('[name="photos[]"]').set_input_files(paths)
                        loaded("[data-previews] img")
                        page.locator('[data-previews] input[name=primary]').last.check()
                        page.locator('[data-previews] input[name="alt[]"]').last.fill('Primary QA photo')
                        shot("pending")
                        page.get_by_role("button",name="Save",exact=True).click()
                        with page.expect_navigation(timeout=90000):
                            page.get_by_role("button",name="Confirm",exact=True).click()
                        probe = json.loads(Path(directory,"upload.json").read_text())
                        print("upload probe",probe,flush=True)
                        if baseline:
                            assert probe["errors"] == [0,0,0,1]
                            assert data.execute("select count(*) from product_media where product_id=1").fetchone()[0]==1
                            shot("upload-failure")
                            return
                        assert probe["errors"] == [0]*4
                        assert probe["sizes"] == [p.stat().st_size for p in paths]
                        assert page.url.endswith("/admin/products")
                        page.reload()
                        visit("/admin/products/1/edit")
                        page.get_by_role("button",name="Images",exact=True).click()
                    loaded("[data-catalogue] img")
                    assert page.locator("[data-catalogue] img").count() == 5
                    expect(page.locator('[data-catalogue] img').first).to_have_attribute('alt','Primary QA photo')
                    expect(page.locator('[data-catalogue] input[name=primary]').first).to_be_checked()
                    shot("images")
                    visit("/admin/products")
                    loaded("tbody img")
                    shot("products")
                    if width == 1440:
                        assert len(set(page.locator('.admin-tools > *').evaluate_all('nodes=>nodes.map(el=>Math.round(el.getBoundingClientRect().top))')))==1
                    page.locator('[data-panel]').click()
                    shot("products-filter")
                    page.locator('[data-dialog=metadata-import]').click()
                    dialog = page.locator('#metadata-import')
                    dialog.locator('h2').click()
                    expect(dialog).to_be_visible()
                    shot("import")
                    page.mouse.click(3, 3)
                    expect(dialog).to_be_hidden()
                    expect(page.locator('[data-dialog=metadata-import]')).to_be_focused()
                    page.locator('[data-dialog=metadata-import]').click()
                    dialog.locator('input[type=file]').set_input_files(dict(name='invalid.csv',mimeType='text/csv',buffer=b'wrong,header'))
                    page.once('dialog', lambda prompt: prompt.dismiss())
                    page.keyboard.press('Escape')
                    expect(dialog).to_be_visible()
                    dialog.get_by_text('Import metadata').click()
                    page.locator('#confirmation button[value=confirm]').click()
                    expect(dialog).to_be_visible()
                    expect(dialog).to_contain_text('Expected id')
                    page.keyboard.press('Escape')
                    page.locator('[data-review]').first.click()
                    expect(page.locator('#administration [aria-current]')).to_have_text('Products')
                    shot('staff-review')
                    for tab in page.locator('[data-review-page] button[aria-controls]').all():
                        tab.click()
                        expect(page.locator('#'+tab.get_attribute('aria-controls'))).to_be_visible()
                    visit('/admin/ratings')
                    expect(page.locator('#administration details[open] summary')).to_have_text('Administration')
                    expect(page.locator('#administration [aria-current]')).to_have_text('Product Reviews')
                    shot('ratings')
                    visit('/admin')
                    if width < 1024:
                        page.locator('#toggle-navigation').click()
                    nav = page.locator('#administration')
                    expect(nav.locator('details[open] summary')).to_have_text('Catalogue')
                    nav.locator('details[open] summary').press('Enter')
                    expect(nav.locator('details[open]')).to_have_count(0)
                    shot('collapsed')
                    for label in ['Administration','Catalogue']:
                        nav.locator('summary').filter(has_text=label).click()
                        expect(nav.locator('details[open] summary')).to_have_text(label)
                    nav.locator('details[open] summary').press('Enter')
                    expect(nav.locator('details[open]')).to_have_count(0)
                    visit('/admin/products/create')
                    if width < 1024:
                        page.locator('#toggle-navigation').click()
                    expect(nav.locator('details[open] [aria-current]')).to_have_text('Products')
                    shot('active')
                    for path,name in [("","statuses"),("/create","add-status"),("/confirmed/edit","edit-status")]:
                        visit("/admin/order-statuses"+path)
                        shot(name)
                    visit("/admin/orders")
                    page.locator('[data-filter-toggle]').click()
                    page.locator('select[name=status]').select_option("pending_payment")
                    shot("order-filter")
                    page.get_by_role("button",name="Apply filters").click()
                    page.locator("tbody tr").filter(has_text="QA-MESSAGE").get_by_text("View order").wait_for()
                    shot("orders")
                    page.get_by_text("View order",exact=True).click()
                    shot("order-detail")
                    visit("/admin/email-templates")
                    shot("email-templates")
                    visit("/admin/email-templates/create")
                    shot("email-add")
                    visit("/admin/email-templates/order_confirmation/edit")
                    page.locator("[name=template_name]").fill("Order confirmation")
                    page.locator("[name=subject]").fill("Confirmed :number")
                    shot("email-edit")
                    print("Catalogue passed",width,flush=True)
                page = browser.new_page()
                page.set_default_timeout(15000)
                visit("/")
                page.evaluate("""async password => {
                    const response = await fetch('/api/v1/auth/login',{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json'},body:JSON.stringify({login:'author@example.test',password})})
                    if (!response.ok) throw new Error('QA login ' + response.status)
                    sessionStorage.setItem('marketplace_access_token',(await response.json()).data.access_token)
                }""",password)
                for width in (390,768,1440):
                    page.set_viewport_size({"width":width,"height":900})
                    visit("/")
                    loaded(".product-card img")
                    visit("/products?q=Browser")
                    loaded(".product-card img")
                    visit("/products/browser-fixture")
                    loaded("[data-gallery-main]")
                    assert page.locator("[data-gallery-item]").count()==5
                    page.locator("[data-gallery-item]").first.focus()
                    page.keyboard.press("End")
                    assert page.locator("[data-gallery-item]").last.get_attribute("aria-pressed")=="true"
                    shot("gallery")
                    page.locator("[data-enlarge]").click()
                    loaded("[data-enlarged] img")
                    shot("enlarged")
                    assert page.locator('[data-enlarged]').evaluate('''dialog=>{
                        const area=dialog.querySelector('[data-current-image]').getBoundingClientRect();
                        const buttons=[...dialog.querySelectorAll('[data-step],[data-close]')];
                        return buttons.length===3 && buttons.every(button=>{
                            const box=button.getBoundingClientRect();
                            const icon=button.querySelector('svg').getBoundingClientRect();
                            return box.width===46 && box.height===46 && icon.width===24 && icon.height===24 &&
                                Math.abs(icon.x+12-box.x-23)<1 && Math.abs(icon.y+12-box.y-23)<1 &&
                                (!button.dataset.step || Math.abs(box.y+23-area.y-area.height/2)<1);
                        });
                    }''')
                    counter = page.locator('[data-counter]')
                    expect(counter).to_have_text('5 / 5')
                    page.locator('[data-step="1"]').click()
                    expect(counter).to_have_text('1 / 5')
                    page.locator('[data-step="-1"]').click()
                    page.keyboard.press('ArrowLeft')
                    expect(counter).to_have_text('4 / 5')
                    page.keyboard.press('ArrowRight')
                    expect(counter).to_have_text('5 / 5')
                    for i in range(5):
                        page.locator('[data-viewer-thumbs] button').nth(i).click()
                        expect(counter).to_have_text(f'{i+1} / 5')
                    image = page.locator('[data-current-image]')
                    image.click()
                    expect(counter).to_be_visible()
                    image.evaluate('''el => {
                        for (const [type,x] of [['touchstart',220],['touchend',70]]) {
                            const touch = new Touch({identifier:1,target:el,clientX:x,clientY:120});
                            el.dispatchEvent(new TouchEvent(type,{touches:type==='touchstart'?[touch]:[],changedTouches:[touch]}));
                        }
                    }''')
                    expect(counter).to_have_text('1 / 5')
                    page.mouse.click(3,3)
                    expect(counter).to_be_hidden()
                    expect(page.locator('[data-gallery-item]').first).to_have_attribute('aria-pressed','true')
                    page.locator('[data-gallery-main]').click()
                    page.keyboard.press("Escape")
                    page.locator("[data-gallery-item]").last.click()
                    loaded("[data-gallery-main]")
                    if width == 390:
                        page.locator(".detail-info [data-compare]").click()
                        loaded("[data-lists] img")
                        visit("/products/browser-fixture")
                        page.locator("[data-offer-select]").select_option("2")
                        with page.expect_response("**/wishlist/items") as wish:
                            page.locator(".detail-info [data-wishlist-add]").click()
                        assert wish.value.ok
                        with page.expect_response("**/cart/items") as cart:
                            page.locator("[data-detail-add]").click()
                        assert cart.value.ok
                    visit("/wishlist")
                    loaded("img.wish-photo")
                    visit("/cart")
                    loaded("img.cart-photo")
                    print("Approved product images passed",width,flush=True)
                owner = page.request.post(origin + "/api/v1/auth/login",ignore_https_errors=True,data={"login":"owner@example.test","password":password})
                assert owner.ok
                page.evaluate("t=>sessionStorage.setItem('marketplace_access_token',t)",owner.json()["data"]["access_token"])
                visit("/seller#email")
                page.locator("[data-email-style] select").select_option("branded")
                for width in (390,768,1440):
                    page.set_viewport_size({"width":width,"height":900})
                    shot("seller-email")
                page.get_by_text("Save selection",exact=True).click()
                page.wait_for_function("document.querySelector('[data-email-style] [name=revision]')?.value > 0")
                print("Seller email passed",flush=True)
                return
            if os.getenv("QA_JOURNEY") in ('quote','no-tax','no-shipping'):
                cleanup.callback(browser.close)
                scenario = os.environ['QA_JOURNEY']
                configure_checkout(data, shipping=scenario!='no-shipping', tax=scenario!='no-tax')
                for guest in (False, True):
                    buyer = checkout_customer(browser, origin, password, guest)
                    submit = buyer.locator('[data-quote-form] button[type=submit]')
                    current = buyer.locator('[aria-current=step]')
                    next_step = buyer.locator('[data-next]')
                    if scenario != 'quote':
                        with buyer.expect_response('**/checkout/quote') as response:
                            submit.click()
                        assert response.value.json()['data']['pricing_snapshot']['rules_pending']==[scenario[3:]]
                        expect(current).to_contain_text('Delivery')
                        expect(next_step).to_contain_text('Retry')
                        with buyer.expect_response('**/checkout/quote'):
                            next_step.click()
                        expect(next_step).to_be_visible()
                        expect(buyer.locator('[data-methods] button')).to_have_count(0)
                        capture(buyer,scenario)
                        print(scenario,'payment blocked',guest)
                        buyer.close()
                        continue
                    buyer.clock.install()
                    pin = buyer.locator('[data-address=shipping] input[name=postal_code]')
                    pin.fill('123')
                    assert not pin.evaluate('el=>el.checkValidity()')
                    pin.fill('380001')
                    for width in (390,768,1440):
                        buyer.set_viewport_size(dict(width=width,height=900))
                        def shot(name):
                            assert buyer.evaluate('document.documentElement.scrollWidth<=innerWidth')
                            capture(buyer,('guest-' if guest else 'member-')+name+'-'+str(width))
                        shot('address')
                        if width==390:
                            buyer.route('**/checkout/quote',lambda route:route.abort(), times=1)
                            submit.click()
                            expect(buyer.locator('[data-quote-result]')).to_contain_text('Check your connection')
                            buyer.locator('[data-retry-quote]').click()
                        else:
                            submit.click()
                        expect(next_step).to_have_text('Review order')
                        shot('delivery')
                        next_step.click()
                        expect(current).to_contain_text('Review order')
                        expect(buyer.locator('[data-billing-review]')).to_contain_text('billing road')
                        shot('review')
                        next_step.click()
                        expect(current).to_contain_text('Payment')
                        expect(buyer.locator('[data-place-order]')).to_be_visible()
                        shot('payment')
                        if width==390:
                            buyer.clock.fast_forward(16*60*1000)
                            expect(buyer.locator('[data-retry-quote]')).to_be_visible()
                            expect(current).to_contain_text('Delivery')
                            expect(buyer.locator('[data-place-order]')).to_have_count(0)
                            buyer.clock.set_system_time(__import__('datetime').datetime.now().astimezone())
                            buyer.locator('[data-retry-quote]').click()
                            expect(next_step).to_have_text('Review order')
                        buyer.locator('[data-edit-address]').click()
                        expect(pin).to_have_value('380001')
                        print('Four steps',width,'guest',guest)
                    buyer.close()
                return
            if manual:
                cleanup.callback(browser.close)
                configure_checkout(data)
                with data:
                    import uuid
                    reference = str(uuid.uuid4())
                    data.execute("insert into voucher_funding_references(reference,amount_minor,currency,source,synthetic,approved_at) values(?,1000,'INR','marketplace',1,CURRENT_TIMESTAMP)", (reference,))
                    finance = data.execute("insert into users(name,email,email_verified_at,password) select 'Finance','finance@example.test',CURRENT_TIMESTAMP,password from users where id=2")
                    data.execute("insert into user_roles(user_id,role_id) select ?,id from roles where name='finance_admin'", (finance.lastrowid,))
                for name in ("staff", "owner", "author", "finance"):
                    path = "/admin/login" if name in ("staff", "finance") else "/account/login"
                    context = browser.new_context()
                    cleanup.callback(context.close)
                    page = context.new_page()
                    if not page.goto(origin + path).ok:
                        raise RuntimeError("Failed to load " + path)
                    page.locator("input[type=email], input[name=login]").first.fill(name + "@example.test")
                    if os.getenv("QA_CHECK_LOGINS") == "1":
                        check_manual_login(page, origin, name, password)
                if os.getenv("QA_CHECK_LOGINS") == "1":
                    assert {row[0] for row in data.execute("select user_id from sessions where user_id is not null")} == {1, finance.lastrowid}
                    assert {row[0] for row in data.execute("select tokenable_id from personal_access_tokens")} == {2, 3}
                    print("Verified web sessions and API tokens in the temporary SQLite fixture.")
                    return
                print("Synthetic INR funding reference for 1000 minor units", reference)
                try:
                    input("QA ready at " + origin + ". Press Enter or Ctrl+C here to end the session. ")
                except (KeyboardInterrupt, EOFError):
                    print()
                print("Closing isolated QA session.")
                return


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
        page.wait_for_load_state("networkidle")
        storefront = page.goto(origin)
        assert storefront.ok, storefront.status
        visits = count()
        assert visits == 3, visits
        def responsive(current):
            for width in (390,768,1440):
                current.set_viewport_size({"width":width,"height":850})
                assert current.evaluate("document.documentElement.scrollWidth<=innerWidth"), (width,current.title())

        def delivered_sale():
            offer = data.execute("insert into seller_offers(seller_account_id,product_variant_id,seller_sku,price,status) values(2,1,'qa-order',10,'active')").lastrowid
            zero = dict.fromkeys(["cgst","sgst","utgst","igst"], "0.00")
            pricing = dict(pricing_version="2", rules_pending=[], currency="INR", gst=zero,
                lines=[dict(zero,offer_id=offer,seller_account_id=2,quantity=1,gross="10.00",discount="0.00")],
                deliveries={"2":dict(zero,charge="0.00")}, subtotal="10.00", grand_total="10.00",
                discount_total="0.00", shipping_total="0.00", tax_total="0.00", exclusive_tax_total="0.00")
            data.execute("insert into carts(user_id,status) values(2,'converted')")
            data.execute("insert into checkout_sessions(public_id,user_id,cart_id,subtotal,grand_total,pricing_snapshot,expires_at) values('00000000-0000-4000-8000-000000000002',2,2,10,10,'{}',CURRENT_TIMESTAMP)")
            data.execute("insert into orders(order_number,user_id,checkout_session_id,payment_method,subtotal,grand_total,shipping_address_snapshot,pricing_snapshot,placed_at,created_at) values('QA-SET',2,2,'cod',10,10,'{}',?,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)", (json.dumps(pricing),))
            data.execute("insert into seller_orders(order_id,seller_account_id,seller_order_number,status,created_at) values(2,2,'QA-S2','delivered',CURRENT_TIMESTAMP)")
            data.execute("insert into order_items(seller_order_id,seller_offer_id,product_variant_id,product_name,seller_name,seller_sku,quantity,unit_price,line_total) values(2,?,1,'Book','Settlement fixture','qa-order',1,10,10)",(offer,))
            data.execute("insert into shipments(seller_order_id,carrier_name,status,delivered_at) values(2,'Fixture','delivered',datetime('now','-5 days'))")
            data.execute("insert into cod_collections(seller_order_id,actor_id,amount_minor,reference,created_at) values(2,1,1000,'qa-cod',CURRENT_TIMESTAMP)")
            data.execute("insert into seller_ledger(seller_account_id,seller_order_id,event_key,amount_minor,commission_minor,hold_days,lines,created_at) values(2,2,'order-2',1000,125,1,'[]',CURRENT_TIMESTAMP)")

        if os.getenv("QA_JOURNEY"):
            def login(name):
                result = buyer.request.post(origin + "/api/v1/auth/login", ignore_https_errors=True, data={"login":name+"@example.test","password":password})
                assert result.ok, result.status
                return result.json()["data"]["access_token"]

            def request(token, method, path, payload):
                result = buyer.request.fetch(origin + "/api/v1/" + path, method=method, data=payload, ignore_https_errors=True,
                                             headers={"Authorization":"Bearer "+token, "Accept":"application/json"})
                assert result.ok, (path, result.status, result.text()[:220])
                return result.json()["data"]

            admin, owner, customer = map(login, ("staff","owner","author"))
            buyer.evaluate("t=>sessionStorage.setItem('marketplace_access_token',t)", customer)
            buyer.set_default_timeout(8000)
            page.set_default_timeout(8000)
            def submit(form):
                if form.get_attribute("id") == "management-form":
                    page.locator('button[form="management-form"]').click()
                else:
                    form.locator("button").last.click()
                with page.expect_navigation():
                    page.get_by_role("button", name="Confirm", exact=True).click()
                assert not page.locator("[role=alert]").count(), page.locator("[role=alert]").all_text_contents()

            print("Authenticated")
            if os.getenv("QA_JOURNEY") == "storefront":
                storefront_checks(browser, buyer, data, directory, origin, responsive)
                return
            if os.getenv("QA_JOURNEY") == "address":
                with data:
                    address_id = data.execute("insert into addresses(user_id,recipient_name,mobile,address_line_1,city,state,postal_code) values(2,'Author','9876543210','Private Lane','Ahmedabad','Gujarat','380001')").lastrowid
                path = f"/api/v1/customer/addresses/{address_id}"
                buyer.evaluate("sessionStorage.clear()")
                buyer.goto(origin + "/account/login")
                form = buyer.locator('[data-auth-form="login"]')
                form.locator("[name=login]").fill("author@example.test")
                form.locator("[name=password]").fill(password)
                responsive(buyer)
                form.locator("[name=password]").press("Enter")
                expect(buyer).to_have_url(origin + "/")
                buyer.goto(origin + "/account/addresses")
                remove = buyer.locator(f'[data-delete-address="{address_id}"]')
                expect(remove).to_be_visible()
                responsive(buyer)
                for token in (owner, customer):
                    response = buyer.request.delete(origin + path, ignore_https_errors=True,
                                                    headers={"Authorization": "Bearer " + token, "Accept": "application/json"})
                    assert response.status == 404, response.status
                    if token == owner:
                        buyer.once("dialog", lambda dialog: dialog.dismiss())
                        remove.click()
                        assert data.execute("select 1 from addresses where id=?", (address_id,)).fetchone()
                        buyer.once("dialog", lambda dialog: dialog.accept())
                        with buyer.expect_response(origin + path) as deleted:
                            remove.click()
                        assert deleted.value.status == 200
                        expect(buyer.get_by_text("No saved addresses.")).to_be_visible()
                assert not data.execute("select 1 from addresses where id=?", (address_id,)).fetchone()
                browser.close()
                return
            if os.getenv("QA_JOURNEY") == "seller":
                def fill(form, **fields):
                    for key,value in fields.items():
                        form.locator(f"[name={key}]").fill(value)

                def directory(search):
                    page.goto(origin+"/admin/sellers?search="+search)
                    page.locator("summary").filter(has_text=search).first.click()
                    responsive(page)

                def review(account, decision):
                    form = page.locator(f"form[action$='/sellers/{account}/review']")
                    form.locator("select").select_option(decision)
                    fill(form,reason="QA "+decision)
                    submit(form)
                    assert data.execute("select status from seller_accounts where id=?",(account,)).fetchone()==(decision,)

                buyer.goto(origin+"/seller#register")
                workspace = buyer.locator("[data-workspace]")
                registration = buyer.locator("[data-register]")
                fill(registration,legal_business_name="Journey Books",display_name="Journey Books",
                     business_type="Retail",contact_email="books@example.test")
                registration.locator("button").click()
                for decision in ("rejected","approved"):
                    form = buyer.locator("[data-submit-profile]")
                    fill(form,display_name="Journey Books",contact_email="books@example.test",contact_mobile="9876543210",
                         address="Market Street",gstin="24DEMOQ0001X1Z0",holder="QA Seller",bank_account="9999991234",ifsc="TEST0123456")
                    proof = form.locator("button").screenshot()
                    form.locator("[name=document]").set_input_files(dict(name="business.png",mimeType="image/png",buffer=proof))
                    responsive(buyer)
                    with buyer.expect_response("**/accounts/2/profile") as sent:
                        form.locator("button").click()
                    assert sent.value.ok, sent.value.text()[:200]
                    expect(workspace.locator("article").first).to_contain_text("pending")
                    expect(workspace).to_contain_text("****1234")
                    expect(workspace).to_contain_text("****X1Z0")
                    expect(workspace).not_to_contain_text("9999991234")
                    directory("Journey")
                    with page.expect_download() as download:
                        page.get_by_text("Review submitted proof").first.click()
                    assert download.value.path().read_bytes()==proof
                    review(2,decision)
                    buyer.reload()
                    expect(workspace.locator("article").first).to_contain_text(decision)
                    print("Profile",decision)
                assert data.execute("select count(*) from checkout_rules where scope=2 and type='seller_gst'").fetchone()==(1,)
                with data:
                    delivered_sale()
                    data.execute("insert into seller_settlements(seller_account_id,created_by,status,net_minor,created_at,updated_at) values(2,1,'approved',875,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)")
                    data.execute("insert into settlement_entries(seller_settlement_id,ledger_id,claimed_ledger_id) values(3,2,2)")
                buyer.locator("a[href='#finance']").click()
                payout = workspace.locator("[data-payout]")
                expect(payout.locator("[name=amount]")).to_have_attribute("max","8.75")
                payout.locator("select").select_option("3")
                fill(payout,amount="8.75")
                responsive(buyer)
                with buyer.expect_response("**/accounts/2/payouts") as reserved:
                    payout.locator("button").click()
                assert reserved.value.ok, reserved.value.text()[:200]
                expect(workspace.locator("summary")).to_contain_text("requested")
                page.goto(origin+"/admin/finance/payouts")
                page.get_by_text("Review #1",exact=True).click()
                expect(page.locator("main")).to_contain_text("****1234")
                decision = page.locator("form[action$='/finance/payouts/1']")
                decision.locator("select").select_option("approved")
                fill(decision,reason="QA approval",current_password=password)
                responsive(page)
                submit(decision)
                buyer.reload()
                workspace.locator("summary").filter(has_text="approved").click()
                expect(workspace).to_contain_text("QA approval")
                expect(workspace.locator("[data-payout]")).to_have_count(0)
                with buyer.expect_download() as statement:
                    buyer.get_by_role("button",name="Statement CSV").click()
                with open(statement.value.path(),encoding="utf-8-sig",newline="") as stream:
                    row,=csv.DictReader(stream)
                    assert row["commission_minor"]=="125" and row["closing_reserved_minor"]=="875"
                    assert row["closing_unreserved_minor"]=="0" and row["seller_account_id"]=="2"
                print("Payout approved and reserved")
                buyer.evaluate("t=>sessionStorage.setItem('marketplace_access_token',t)",owner)
                buyer.goto(origin+"/seller")
                buyer.reload()
                expect(workspace).to_contain_text("Order activity")
                responsive(buyer)
                for tab, label in [("orders","QA-S1"),("inventory","hard"),("staff","Staff"),("finance","Account statement"),("reports","Reports")]:
                    buyer.locator(f"a[href='#{tab}']").click()
                    expect(workspace).to_contain_text(label)
                    responsive(buyer)
                    if tab=="inventory":
                        form = workspace.locator('[data-adjust="2"]')
                        fill(form,quantity_change="2",reason="Fixture count")
                        form.locator("button").click()
                        expect(workspace).to_contain_text("7 available")
                    if tab=="staff":
                        form = workspace.locator("[data-staff]")
                        fill(form,user_id="2")
                        form.locator("button").click()
                        expect(workspace.locator('[data-grant="2"]')).to_be_visible()
                    if tab=="finance":
                        with buyer.expect_download() as statement:
                            buyer.get_by_role("button",name="Statement CSV").click()
                        with open(statement.value.path(),encoding="utf-8-sig",newline="") as stream:
                            row,=csv.DictReader(stream)
                            assert row["seller_account_id"]=="1" and row["closing_unreserved_minor"]=="875"
                    print("Seller",tab)
                directory("Sample")
                expect(page.locator("main")).to_contain_text("Test author")
                expect(page.locator("main")).to_contain_text("Seller orders 1")
                page.get_by_text("View listed products").click()
                expect(page.locator("main")).to_contain_text("Browser fixture")
                directory("Sample")
                page.get_by_text("View seller orders").click()
                expect(page.locator("main")).to_contain_text("QA-MESSAGE")
                directory("Sample")
                review(1,"suspended")
                denied = buyer.request.get(origin+"/api/v1/seller/accounts/1/portal",ignore_https_errors=True,
                                           headers={"Authorization":"Bearer "+owner,"Accept":"application/json"})
                assert denied.status==403
                buyer.goto(origin+"/products?q=Browser")
                expect(buyer.locator("a[href$='/products/browser-fixture']")).to_have_count(0)
                print("Seller journey passed")
                return

            request(owner,"PUT","seller/accounts/1/checkout-rules/seller_gst/profile",
                    dict(gstin="24ABCDE1234F1Z5",state_code="24",legal_name="Sample Books"))
            rules = "admin/checkout-rules/"
            request(admin,"PUT",rules+"shipping/*",dict(serviceable=True,charge="10",gst_rate="0",gst_mode="exclusive"))
            if os.getenv("QA_JOURNEY") == "multi":
                assert page.goto(origin + "/admin/checkout/tax").ok
                page.get_by_text("New marketplace rule", exact=True).click()
                form = page.locator("#management-form")
                for name, value in dict(code="2", hsn="1234", rate="5", tax_class="Printed books",
                                        destination_state="24", effective_from="2025-01-01T00:00:00+05:30",
                                        effective_until="2035-01-01T00:00:00+05:30", current_password=password).items():
                    form.locator(f"[name={name}]").fill(value)
                form.locator("[name=mode]").select_option("exclusive")
                responsive(page)
                submit(form)
                expect(page.locator('table[aria-label="Rule"] tbody tr')).to_contain_text("Printed books")
                page.get_by_role("link",name="Edit 2",exact=True).click()
                expect(form.locator("[name=destination_state]")).to_have_value("24")
                expect(form.locator("[name=effective_until]")).to_have_value("2035-01-01T00:00:00+05:30")
                responsive(page)
            else:
                request(admin,"PUT",rules+"tax/2",dict(hsn="1234",rate="5",mode="exclusive"))
            request(admin,"PUT",rules+"coupon/JOURNEY",dict(active=True,kind="fixed",value="10.00",
                    starts_at="2025-01-01T00:00:00+00:00",ends_at="2035-01-01T00:00:00+00:00",registered_only=True,reduces_taxable_value=True))
            buyer.goto(origin+"/products?q=Browser")
            buyer.locator("a[href$='/products/browser-fixture']").first.click()
            def check_public_product(product):
                assert product["name"] == "Browser fixture"
                assert {"moderation_note", "created_by", "approved_by"}.isdisjoint(product)

            check_public_product(request(customer, "GET", "catalog/products/browser-fixture", None))
            assert "Staff review only" not in buyer.content()
            buyer.locator("[data-offer-select]").select_option("2")
            expect(buyer.locator("[data-detail-meta]")).to_contain_text("hard")
            expect(buyer.locator("[data-detail-meta]")).to_contain_text("sample-books")
            responsive(buyer)
            with buyer.expect_response("**/wishlist/items") as added:
                buyer.locator(".detail-info [data-wishlist-add]").click()
            assert added.value.ok
            check_public_product(added.value.json()["data"]["product"])
            buyer.goto(origin+"/wishlist")
            expect(buyer.locator("[data-wishlist-page]")).to_contain_text("Browser fixture")
            buyer.locator("a[href$='/products/browser-fixture']").first.click()
            buyer.locator("[data-offer-select]").select_option("2")
            buyer.locator("[data-detail-quantity]").fill("2")
            with buyer.expect_response("**/cart/items") as added:
                buyer.locator("[data-detail-add]").click()
            assert added.value.ok
            multi = os.getenv("QA_JOURNEY") == "multi"
            if multi:
                with data:
                    data.execute("insert into users(name,email,email_verified_at,password) select 'Second','second@example.test',CURRENT_TIMESTAMP,password from users where id=2")
                    data.execute("insert into user_roles(user_id,role_id) select 4,id from roles where name='seller_owner'")
                    data.execute("insert into seller_accounts(legal_business_name,display_name,slug,status,reviewer_note) values('Other','Other Books','other','approved','restricted review')")
                    data.execute("insert into seller_users(user_id,seller_account_id,membership_role,status) values(4,2,'owner','active')")
                    data.execute("insert into seller_offers(seller_account_id,product_variant_id,seller_sku,price,status) values(2,2,'other-hard',50,'active')")
                    data.execute("insert into inventory_items(seller_offer_id,quantity_on_hand,quantity_reserved,quantity_damaged) values(3,8,2,1)")
                second = login("second")
                request(second,"PUT","seller/accounts/2/checkout-rules/seller_gst/profile",
                        dict(gstin="27ABCDE1234F1Z5",state_code="27",legal_name="Other Books"))
                page.get_by_role("link", name="Cancel",exact=True).click()
                page.get_by_role("link", name="Reuse class from offer #2").click()
                expect(form.locator("[name=code]")).to_have_value("")
                expect(form.locator("[name=rate]")).to_have_value("5")
                expect(form.locator("[name=tax_class]")).to_have_value("Printed books")
                form.locator("[name=code]").fill("3")
                form.locator("[name=current_password]").fill(password)
                submit(form)
                assert page.goto(origin + "/admin/checkout/tax?tax_class=Printed%20books").ok
                expect(page.locator('table[aria-label="Rule"] tbody tr')).to_have_count(2)
                responsive(page)
                request(customer,"POST","cart/items",dict(seller_offer_id=3,quantity=1))
            buyer.goto(origin+"/cart")
            expect(buyer.locator("[data-cart-quantity]").first).to_have_value("2")
            if multi:
                expect(buyer.get_by_role("spinbutton",name="Quantity for Browser fixture from Other Books")).to_have_value("1")
                expect(buyer.get_by_role("spinbutton",name="Quantity for Browser fixture from sample-books")).to_have_value("2")
                cart = request(customer, "GET", "cart", None)
                assert "restricted review" not in json.dumps(cart)
                for line in cart["items"]:
                    check_public_product(line["offer"]["variant"]["product"])
            responsive(buyer)
            capture(buyer, "seller-cart")
            print("Cart ready")
            buyer.goto(origin)
            footer = buyer.locator(".site-footer")
            expect(footer).to_be_visible()
            for width in (390, 768, 1440):
                buyer.set_viewport_size({"width": width, "height": 850})
                assert footer.evaluate("el => parseFloat(getComputedStyle(el).marginTop)") >= (48 if width == 1440 else 24)
                assert buyer.evaluate("document.documentElement.scrollWidth <= innerWidth")
            capture(buyer, "home")
            buyer.goto(origin+"/checkout")
            shipping = buyer.locator("[data-address=shipping]")
            for key,value in dict(recipient_name="Test buyer",mobile="9876543210",address_line_1="Checkout Road",
                                  city="Ahmedabad",postal_code="380001").items():
                shipping.locator(f"[name={key}]").fill(value)
            shipping.locator("[name=state]").select_option("24")
            if multi:
                submit_quote = buyer.locator("[data-quote-form] button[type=submit]")
                output = buyer.locator("[data-quote-result]")
                expect(buyer.locator("[data-steps] button").last).to_be_disabled()
                buyer.locator("[name=same_billing]").uncheck()
                expect(buyer.locator("[data-address=billing]")).to_be_visible()
                assert not buyer.locator("[data-quote-form]").evaluate("f => f.checkValidity()")
                buyer.locator("[name=same_billing]").check()
                buyer.locator("[name=coupon_code]").fill("UNKNOWN")
                with buyer.expect_response("**/checkout/quote") as rejected:
                    submit_quote.click()
                assert rejected.value.status == 422
                expect(output).not_to_be_empty()
                shipping.locator("[name=state]").select_option("27")
                buyer.locator("[data-remove-coupon]").click()
                expect(output).to_contain_text("cannot confirm GST")
                expect(buyer.locator("[data-place-order]")).to_have_count(0)
                buyer.locator("[data-back]").click()
                expect(shipping.locator("[name=city]")).to_have_value("Ahmedabad")
                expect(buyer.locator("[name=coupon_code]")).to_have_value("")
                shipping.locator("[name=state]").select_option("24")
                print("Invalid coupon, removal, separate billing validation and pending tax passed")
            buyer.locator("[name=coupon_code]").fill("JOURNEY")
            capture(buyer, "address")
            with buyer.expect_response("**/checkout/quote") as quote:
                buyer.get_by_text("Apply coupon and continue").click()
            assert quote.value.ok, quote.value.text()[:400]
            expect(buyer.locator("[data-quote-result]")).to_contain_text("sample-books")
            if multi:
                payload = quote.value.json()
                buyer.locator("[data-back]").click()
                endpoint = "**/checkout/quote"
                def quote_response(route):
                    if scenario == "offline":
                        return route.abort()
                    if scenario == "stale":
                        shipping.locator("[name=city]").fill("Changed")
                    data_copy = dict(payload["data"])
                    if scenario == "expired":
                        data_copy["expires_at"] = "2000-01-01T00:00:00Z"
                    if scenario == "ineligible":
                        data_copy["payment_methods"] = []
                    route.fulfill(status=200, json={"data": data_copy})

                scenario = "offline"
                buyer.route(endpoint, quote_response)
                submit_quote.click()
                expect(output).to_contain_text("Check your connection")
                scenario = "expired"
                buyer.locator("[data-retry-quote]").click()
                expect(output).to_contain_text("Your quote expired")
                expect(buyer.locator("[data-place-order]")).to_have_count(0)
                scenario = "ineligible"
                buyer.locator("[data-retry-quote]").click()
                expect(output).to_contain_text("No payment method is available")
                buyer.locator("[data-next]").click()
                expect(buyer.locator("[data-next]")).to_be_hidden()
                buyer.locator("[data-edit-address]").click()
                scenario = "stale"
                submit_quote.click()
                expect(submit_quote).to_be_enabled()
                expect(output).to_be_empty()
                shipping.locator("[name=city]").fill("Ahmedabad")
                buyer.unroute(endpoint, quote_response)
                with buyer.expect_response(endpoint) as refreshed:
                    submit_quote.click()
                assert refreshed.value.ok
                expect(output).to_contain_text("sample-books")
                print("Network failure, expired quote, unavailable payment, stale response and refresh passed")
            responsive(buyer)
            expect(buyer.locator("[data-place-order]")).to_be_hidden()
            capture(buyer, "delivery")
            buyer.set_viewport_size({"width":390,"height":850})
            capture(buyer, "mobile")
            buyer.locator("[data-next]").click()
            expect(buyer.locator("[aria-current=step]")).to_contain_text("Review order")
            capture(buyer, "review")
            buyer.locator("[data-back]").click()
            buyer.locator("[data-next]").click()
            buyer.locator("[data-next]").click()
            responsive(buyer)
            capture(buyer, "payment")
            with buyer.expect_response("**/place") as placed:
                buyer.locator("[data-place-order]").click()
            assert placed.value.ok, placed.value.text()[:400]
            receipt = placed.value.json()["data"]
            expect(buyer.locator("[data-order-success]")).to_be_visible()
            capture(buyer, "confirmation")
            print("Order",receipt["id"],receipt["grand_total"])
            if multi:
                assert float(receipt["grand_total"])==272 and len(receipt["seller_orders"])==2
                snapshot = json.loads(data.execute("select pricing_snapshot from orders where id=?", (receipt["id"],)).fetchone()[0])
                assert snapshot["currency"] == "INR"
                assert next(line for line in snapshot["lines"] if line["offer_id"] == 2)["tax_rule"]["tax_class"] == "Printed books"
                groups = data.execute("select id,seller_order_number from seller_orders where order_id=? order by seller_account_id",(receipt["id"],)).fetchall()
                assert len(groups)==2 and data.execute("select count(*) from coupon_redemptions").fetchone()==(1,)
                assert data.execute("select quantity_on_hand from inventory_items where seller_offer_id in (2,3) order by seller_offer_id").fetchall()==[(3,),(7,)]
                buyer.goto(origin+f"/account/orders/{receipt['id']}")
                expect(buyer.locator("[data-document][data-group]")).to_have_count(2)
                capture(buyer, "order")
                responsive(buyer)
                for index,token in enumerate((owner,second)):
                    own,foreign = groups[index], groups[1-index]
                    denied = buyer.request.patch(origin+f"/api/v1/seller/accounts/{index+1}/orders/{foreign[0]}/status",
                        data={"status":"accepted"},ignore_https_errors=True,headers={"Authorization":"Bearer "+token,"Accept":"application/json"})
                    assert denied.status in (403,404), denied.status
                    seller_page = browser.new_page()
                    seller_page.goto(origin)
                    seller_page.evaluate("t=>sessionStorage.setItem('marketplace_access_token',t)",token)
                    seller_page.goto(origin+"/seller#orders")
                    workspace = seller_page.locator("[data-workspace]")
                    expect(workspace).to_contain_text(own[1],timeout=20000)
                    expect(workspace).not_to_contain_text(foreign[1])
                    responsive(seller_page)
                    seller_page.close()
                assert data.execute("select count(*) from seller_orders where order_id=? and status='confirmed'",(receipt["id"],)).fetchone()==(2,)
                cover = Path(directory, "storage/app/public/products/1/cover.png")
                cover.parent.mkdir(parents=True, exist_ok=True)
                cover.write_bytes(page.screenshot(clip={"x":0,"y":0,"width":80,"height":48}))
                with data:
                    data.execute("insert into product_media(product_id,path,mime_type,size_bytes,alt_text) values(1,'products/1/cover.png','image/png',?,'Fixture cover')",(cover.stat().st_size,))
                page.goto(origin+"/admin/products?seller=2&sku=other-hard")
                page.locator("[data-review]").first.click()
                expect(page.locator('button[aria-controls=overview]')).to_have_attribute('aria-pressed','true')
                page.locator('button[aria-controls=images]').click()
                expect(page.locator('#images')).to_be_visible()
                image_url = page.locator('#images a').first.get_attribute('href')
                page.locator('button[aria-controls=offers]').click()
                expect(page.locator('#offers')).to_be_visible()
                preview = page.request.get(image_url, ignore_https_errors=True)
                assert preview.ok and preview.body() == cover.read_bytes()
                page.get_by_text("Offer #3 inventory (4 available)",exact=True).click()
                expect(page.locator("main")).to_contain_text("other-hard")
                expect(page.locator("main")).not_to_contain_text("sample-books")
                responsive(page)
                expect(page.get_by_role("heading", name="Stock movements")).to_be_visible()
                expect(page.get_by_role("link", name="Movements CSV")).to_have_attribute("href", re.compile("seller_offer_id=3"))
                page.get_by_role("link", name="View product #1").click()
                expect(page.locator("tbody tr").filter(has_text="Browser fixture")).to_be_visible()
                page.go_back()
                page.get_by_role("link", name="View variant #2").click()
                expect(page.locator("#variant-2")).to_contain_text("Hardcover")
                page.goto(origin+"/admin/products?variant_id=2")
                expect(page.get_by_role("link", name="Catalogue CSV")).to_have_attribute("href", re.compile("variant_id=2"))
                page.locator("[data-dialog=metadata-import]").click()
                page.locator("input[name=sheet]").set_input_files({"name":"catalog.csv","mimeType":"text/csv",
                    "buffer":b"id,meta_title,meta_description,description\n1,Book,Summary,Revised book details\n"})
                page.get_by_role("button", name="Import metadata").click()
                page.get_by_role("button", name="Confirm", exact=True).click()
                expect(page.get_by_text("Product metadata saved.", exact=True)).to_be_visible()
                assert page.goto(origin+"/admin/content/create?kind=banner").ok
                for field, value in {"slug":"weekly-books", "title":"Featured books", "body":"Read this week",
                                     "destination":"/products/browser-fixture", "position":"1"}.items():
                    page.locator(f"[name={field}]").fill(value)
                page.get_by_label("Publication").select_option("1")
                for field, width in (("mobile", 64), ("desktop", 128)):
                    image = page.screenshot(clip={"x":0,"y":0,"width":width,"height":48})
                    page.locator(f"input[name={field}]").set_input_files({"name":field+".png","mimeType":"image/png","buffer":image})
                responsive(page)
                page.get_by_role("button", name="Save banner").click()
                page.get_by_role("button", name="Confirm", exact=True).click()
                expect(page.get_by_text("Content saved.", exact=True)).to_be_visible()
                for width in (390, 768, 1440):
                    buyer.set_viewport_size({"width":width,"height":850})
                    assert buyer.goto(origin).ok
                    banner = buyer.get_by_role("link").filter(has_text="Featured books")
                    expect(banner.locator("img")).to_have_js_property("naturalWidth", 64 if width == 390 else 128)
                banner.click()
                expect(buyer.locator("main")).to_contain_text("Revised book details")
                print("Shared order and stock isolation passed")
                return
            assert float(receipt["grand_total"]) == 209.5
            group = receipt["seller_orders"][0]
            seller_path = f"seller/accounts/1/orders/{group['id']}"
            buyer.goto(origin+"/account/orders")
            buyer.locator(f"a[href$='/account/orders/{receipt['id']}']").first.click()
            with buyer.expect_download(timeout=30000) as invoice:
                buyer.get_by_text("Seller invoice PDF").click()
            assert invoice.value.path().read_bytes().startswith(b"%PDF")
            responsive(buyer)
            cancel = buyer.locator("[data-cancel-group]")
            cancel.locator("[name=reason]").fill("Changed plans")
            with buyer.expect_response("**/cancellation") as cancellation:
                cancel.locator("button").click()
            assert cancellation.value.ok

            def open_order():
                page.goto(origin+"/admin/orders?search="+receipt["order_number"])
                page.locator("tbody tr").filter(has_text=receipt["order_number"]).get_by_text("View order").click()

            def decide(form, status):
                form.locator("[name=status]").select_option(status)
                form.locator("[name=reason]").fill("Fixture review")
                form.locator("[name=current_password]").fill(password)
                submit(form)

            open_order()
            decide(page.locator("form[action*='/cancellations/']"),"declined")
            open_order()
            page.get_by_text("Private staff notes",exact=True).click()
            note = page.locator("form[action*='/notes/order/']")
            note.locator("textarea").fill("QA restricted note")
            submit(note)
            open_order()
            expect(page.locator("main")).to_contain_text("QA restricted note")
            for status in ("accepted","processing","packed"):
                request(owner,"PATCH",seller_path+"/status",dict(status=status))
            request(owner,"POST",seller_path+"/shipments",dict(carrier_name="Fixture",tracking_number="LOCAL123"))
            for status in ("shipped","delivered"):
                request(owner,"PATCH",seller_path+"/status",dict(status=status))
            buyer.goto(origin+f"/account/orders/{receipt['id']}")
            expect(buyer.locator("[data-orders]")).to_contain_text("LOCAL123")
            expect(buyer.locator("[data-orders]")).not_to_contain_text("QA restricted note")
            if os.getenv("QA_JOURNEY") == "replacement":
                request_form = buyer.locator("[data-replacement-item]")
                responsive(buyer)
                request_form.locator("button").click()
                expect(buyer.locator("[data-orders]")).to_contain_text("Replacement requested")
                open_order()
                approval = page.locator("form[action*='/replacements/']")
                responsive(page)
                approval.locator("[name=current_password]").fill(password)
                submit(approval)
                seller_page = browser.new_page()
                seller_page.goto(origin)
                seller_page.evaluate("t=>sessionStorage.setItem('marketplace_access_token',t)",owner)
                seller_page.goto(origin+"/seller#orders")
                ship = seller_page.locator("[data-replacement]")
                ship.locator("input").fill("QA-LOCAL-1")
                responsive(seller_page)
                ship.locator("button").click()
                expect(seller_page.locator("[data-workspace]")).to_contain_text("QA-LOCAL-1")
                buyer.reload()
                open_order()
                for current in (buyer, page, seller_page):
                    expect(current.locator("body")).to_contain_text("Replacement sent")
                    expect(current.locator("body")).to_contain_text("QA-LOCAL-1")
                    responsive(current)
                print("Three-role replacement journey passed at 390, 768, 1440")
                import uuid
                reference = str(uuid.uuid4())
                with data:
                    data.execute("insert into users(name,email,email_verified_at,password) select 'Finance','finance@example.test',CURRENT_TIMESTAMP,password from users where id=2")
                    data.execute("insert into user_roles(user_id,role_id) select id,(select id from roles where name='finance_admin') from users where email='finance@example.test'")
                    data.execute("insert into voucher_funding_references(reference,amount_minor,currency,source,synthetic,approved_at) values(?,1000,'INR','marketplace',1,'2020-01-01')",(reference,))
                page.goto(origin+"/admin/vouchers")
                page.get_by_text("Create voucher draft",exact=True).click()
                draft = page.locator("form[action$='/admin/vouchers']")
                for field,value in dict(recipient="author@example.test",value_minor="1000",issue_on="2020-01-01",expires_on="2030-01-01",current_password=password).items():
                    draft.locator(f"[name={field}]").fill(value)
                submit(draft)
                finance = browser.new_page()
                finance.goto(origin+"/admin")
                finance.get_by_label("Email").fill("finance@example.test")
                finance.get_by_label("Password",exact=True).fill(password)
                finance.get_by_role("button",name="Sign in").click()
                expect(finance.get_by_role("heading",name="Overview")).to_be_visible()
                finance.goto(origin+"/admin/vouchers")
                decision = finance.locator("form[action$='/approve']")
                decision.locator("[name=reference]").fill(reference)
                decision.locator("[name=current_password]").fill(password)
                responsive(finance)
                decision.locator("button").click()
                finance.get_by_role("button",name="Confirm",exact=True).click()
                expect(finance.locator("body")).to_contain_text("Synthetic voucher approved")
                buyer.goto(origin+"/account/orders")
                vouchers = buyer.locator("[data-voucher-list]")
                vouchers.locator("button").click()
                expect(vouchers).to_contain_text("One-time test code")
                responsive(buyer)
                buyer.reload()
                expect(vouchers.locator("button")).to_have_text("Simulate payment split")
                first_hash = data.execute("select code_hash from gift_vouchers").fetchone()[0]
                finance.reload()
                recovery = finance.locator("form[action$='/recover']")
                recovery.locator("[name=current_password]").fill(password)
                recovery.locator("button").click()
                with finance.expect_navigation():
                    finance.get_by_role("button", name="Confirm", exact=True).click()
                assert data.execute("select code_hash from gift_vouchers").fetchone()[0] != first_hash
                buyer.reload()
                vouchers.locator("button").click()
                expect(vouchers).to_contain_text("One-time test code")
                buyer.reload()
                expect(vouchers.locator("button")).to_have_text("Simulate payment split")
                for order_id, scope, balance, message in (
                    (1, "full", 1000, "Voucher component restored in simulation."),
                    (receipt["id"], "partial", 600, "Finance review required. No balance changed."),
                ):
                    vouchers.locator("[name=order_id]").fill(str(order_id))
                    vouchers.locator("[name=amount_minor]").fill("400")
                    vouchers.locator("button").click()
                    expect(vouchers).to_contain_text("remaining 600")
                    responsive(buyer)
                    finance.reload()
                    finance.get_by_text("Simulation ledger", exact=True).click()
                    reversal = finance.locator("form[action$='/restore']")
                    reversal.locator("select").select_option(scope)
                    reversal.locator("[name=current_password]").fill(password)
                    reversal.locator("button").click()
                    finance.get_by_role("button", name="Confirm", exact=True).click()
                    expect(finance.locator("body")).to_contain_text(message)
                    assert data.execute("select sum(delta_minor) from voucher_ledger_entries").fetchone()[0] == balance
                    assert finance.locator("form[action$='/restore']").count() == 0
                    buyer.reload()
                print("Voucher recovery, split, full reversal and partial review passed")
                return
            buyer.locator("summary").filter(has_text="Return items").click()
            form = buyer.locator("[data-return-item]")
            if form.locator("select").count():
                form.locator("select").select_option(index=1)
            form.locator("textarea").fill("Damaged cover")
            proof = buyer.locator("[data-return-item] button").screenshot()
            form.locator("[name=evidence]").set_input_files(dict(name="proof.png",mimeType="image/png",buffer=proof))
            with buyer.expect_response("**/returns") as returned:
                form.locator("button").click()
            assert returned.value.ok, returned.value.text()[:200]
            case, = data.execute("select id from order_adjustments where kind='return'").fetchone()
            request(admin,"POST",f"admin/seller-orders/{group['id']}/collection",dict(reference="QA-ONLY",amount="209.50"))
            print("Return submitted")
            open_order()
            with page.expect_download() as evidence:
                page.get_by_text("Download evidence for case").click()
            assert evidence.value.path().read_bytes() == proof
            for status in ("accepted","received","refund_pending","approved","refunded"):
                form = page.locator(f"form[action$='/cases/{case}']")
                if status == "refunded":
                    form.locator("[name=reference]").fill("QA-MANUAL")
                responsive(page)
                decide(form,status)
                open_order()
            assert data.execute("select status from order_adjustments where id=?",(case,)).fetchone()[0]=="refunded"
            buyer.goto(origin+f"/account/orders/{receipt['id']}")
            with buyer.expect_download(timeout=30000) as credit:
                buyer.locator("[data-credit]").last.click()
            assert credit.value.path().read_bytes().startswith(b"%PDF")
            buyer.goto(origin+"/account/support")
            ticket = buyer.locator("[data-new-ticket]")
            ticket.get_by_label("Subject").fill("Return question")
            ticket.get_by_label("Message").fill("Please review the return")
            ticket.get_by_role("button",name="Create ticket").click()
            expect(buyer.locator("[data-messages]")).to_contain_text("Please review the return")
            responsive(buyer)
            print("Customer journey passed")
            return

        if os.getenv("QA_HEALTH_ONLY") == "1":
            with data:
                data.execute("insert into jobs(queue,payload,attempts,available_at,created_at) values('private-queue','private-payload',0,1,1)")
            assert page.goto(origin + "/admin").ok
            page.get_by_role("link",name="Notifications",exact=True).click()
            expect(page.locator("[data-template-preview]")).to_be_visible()
            page.get_by_role("link",name="System health",exact=True).click()
            main = page.locator("main")
            for text in ["Ready 1 / Reserved 0 / Delayed 0", "No recent heartbeat recorded", "Empty backup", "ERROR"]:
                expect(main).to_contain_text(text)
            for text in ["private-log-value","private-payload","private-queue","111111.zip"]:
                expect(main).not_to_contain_text(text)
            responsive(page)
            page.get_by_role("link",name="Backup time").click()
            expect(page.locator("input[name=backup_time]")).to_be_visible()
            print("Health, queue, log redaction, empty backup and scheduler status passed at 390/768/1440")
            return
        if os.getenv("QA_SETTINGS_ONLY") == "1":
            assert page.goto(origin + "/admin/settings").ok
            page.locator("select[name=finance_timezone]").select_option("Asia/Kolkata")
            page.locator("textarea[name=currency_labels]").fill("INR Indian rupee")
            page.locator("input[name=brand_name]").fill("Test Bookshop")
            page.locator("input[name=contact_email]").fill("shop@example.test")
            page.locator("input[name=maintenance_message]").fill("Maintenance scheduled")
            page.locator("input[name=backup_time]").fill("03:15")
            page.locator("select[name=pause_cod]").select_option("1")
            page.locator("select[name=weight_unit]").select_option("oz")
            page.locator('textarea[name="directory[service_language]"]').fill("Malayalam")
            page.get_by_label("Current password").fill(password)
            page.get_by_role("button",name="Save settings").click()
            page.get_by_role("button",name="Confirm",exact=True).click()
            expect(page.get_by_role("status")).to_have_text("Marketplace settings saved.",timeout=30000)
            page.reload()
            page.get_by_text("Recent settings changes",exact=True).click()
            expect(page.get_by_text("Version 1 by staff",exact=False)).to_be_visible()
            expect(page.locator("details").filter(has_text="Recent settings changes")).to_contain_text("Brand Name")
            expect(page.locator("select[name=pause_cod]")).to_have_value("1")
            expect(page.locator("select[name=weight_unit]")).to_have_value("oz")
            expect(page.locator("select[name=finance_timezone]")).to_have_value("Asia/Kolkata")
            expect(page.locator("textarea[name=currency_labels]")).to_have_value("INR Indian rupee")
            expect(page.locator('textarea[name="directory[service_language]"]')).to_have_value("Malayalam")
            responsive(page)
            page.goto(origin)
            expect(page.get_by_text("Maintenance scheduled",exact=True)).to_be_visible()
            expect(page.get_by_text("shop@example.test",exact=False).first).to_be_visible()
            responsive(page)
            assert page.goto(origin + "/admin/finance/payments").ok
            expect(page.get_by_text("Dates include both days in Asia/Kolkata", exact=False)).to_be_visible()
            expect(page.locator("#currency-options option")).to_have_text("Indian rupee")
            responsive(page)
            print("Settings revision, pauses, units, directory and storefront passed at 390/768/1440")
            return
        if os.getenv("QA_NOTICES_ONLY") == "1":
            from admin_browser import check_campaign
            assert page.goto(origin + "/admin/notices").ok
            for topic, variable in [("payment_confirmation", ":number"), ("seller_registration", ":seller"), ("verification", ":link"), ("reset", ":link"), ("registration", ":name")]:
                assert page.goto(origin + "/admin/notices?topic=" + topic).ok
                page.get_by_label("Template name").fill("Receipt")
                page.get_by_label("Email subject").fill("Receipt")
                page.locator("textarea[name=html_body]").fill("<p>Receipt " + variable + "</p>")
                page.locator("textarea[name=body]").fill("Receipt " + variable)
                page.locator("select[name=active]").select_option("1")
                page.get_by_label("Current password").first.fill(password)
                page.get_by_role("button", name="Save template").click()
                page.get_by_role("button", name="Confirm", exact=True).click()
                expect(page.get_by_text("Template version saved. No message sent.", exact=True)).to_be_visible(timeout=30000)
                assert page.locator("select[name=active]").input_value() == "1"
                assert page.locator("[data-html-preview] p").inner_text().startswith("Receipt ")
                responsive(page)
            check_campaign(page, origin, password, fixture_env)
            responsive(page)
            assert page.goto(origin + "/admin/campaigns").ok
            expect(page.locator('table[aria-label="Campaign"] tbody tr')).to_contain_text("Worker attempts for simulated records: 1")
            page.locator('[data-filter-toggle]').click()
            page.get_by_label("Simulations through").fill("2000-01-01")
            page.get_by_role("button", name="Filter simulations").click()
            expect(page.locator('table[aria-label="Campaign"] tbody tr')).to_contain_text("No simulations for these dates.")
            responsive(page)
            assert page.goto(origin + "/admin/notices?topic=marketing&event_only=1").ok
            expect(page.get_by_text("Simulated (1)",exact=True)).to_be_visible()
            page.get_by_label("Password for email test").fill(password)
            page.get_by_role("button", name="Test saved email in memory").click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            expect(page.get_by_role("status").filter(has_text="captured in memory")).to_be_visible()
            responsive(page)
            assert page.goto(origin + "/admin/campaigns").ok
            page.get_by_role("link", name="Add New campaign draft").click()
            page.get_by_label("Campaign name").fill("Scheduled test")
            page.get_by_label("Current password").first.fill(password)
            page.get_by_role("button", name="Save draft", exact=True).click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            scheduled = page.locator('table[aria-label="Campaign"] tbody tr').filter(has_text="Scheduled test / All eligible")
            scheduled.locator('.admin-more summary').click()
            scheduled.get_by_label("Current password").fill(password)
            scheduled.get_by_label("Eligible customer ID for queue test").fill("2")
            scheduled.locator("input[name=available_at]").fill("2035-01-01T12:00")
            scheduled.get_by_role("button", name="Queue simulation").click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            expect(scheduled).to_contain_text("Earliest scheduled test 2035-01-01 12:00")
            responsive(page)
            owner = browser.new_page()
            owner.goto(origin)
            assert owner.evaluate("""async password => {
                const r = await fetch('/api/v1/auth/login', {method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({login:'author@example.test',password})});
                if(!r.ok) return false;
                sessionStorage.setItem('marketplace_access_token',(await r.json()).data.access_token);
                return true;
            }""", password)
            verification_path = "**/api/v1/auth/email/verification-notification"
            failure = "Unable to confirm email submission. Please try again later."
            owner.route(verification_path, lambda route: route.fulfill(status=503, json={"error": {"code": "EMAIL_UNAVAILABLE", "message": failure, "fields": {}}}))
            assert owner.goto(origin + "/account/verify-email").ok
            send = owner.get_by_role("button", name="Send verification email")
            send.focus()
            send.press("Enter")
            expect(owner.locator("[data-form-message][role=status]")).to_have_text(failure)
            expect(send).to_be_enabled()
            responsive(owner)
            owner.unroute(verification_path)
            owner.goto(origin + "/account/notifications")
            consent = owner.locator("input[name=marketing]")
            expect(consent).to_be_checked()
            owner.get_by_role("button",name="Unsubscribe from marketing").click()
            expect(owner.get_by_text("Marketing disabled",exact=True)).to_be_visible()
            owner.reload()
            expect(owner.locator("input[name=email]")).to_be_checked()
            expect(consent).not_to_be_checked()
            responsive(owner)
            assert page.goto(origin + "/admin/marketing").ok
            expect(page.get_by_role("heading", name="Current email audience (0)")).to_be_visible()
            page.get_by_role("link", name="Customer consent changes").click()
            expect(page.locator("tbody")).to_contain_text("marketing.consent.withdrawn")
            expect(page.locator("tbody")).not_to_contain_text("author@example.test")
            responsive(page)
            for topic in ("order_confirmation", "order", "shipment", "delivery", "cancellation",
                          "return_request", "return_approval", "refund", "seller_approval", "payout"):
                assert page.goto(origin + "/admin/notices?topic=" + topic).ok
                expect(page.locator("select[name=topic]")).to_have_value(topic)
                expect(page.locator("[data-template-preview]")).to_contain_text("Example status")
                expect(page.get_by_label("Use override")).to_have_value("0")
            page.locator("textarea[name=body]").fill("Payment review :status")
            page.get_by_label("Use override").select_option("1")
            page.get_by_label("Current password").first.fill(password)
            page.get_by_role("button", name="Save template").click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            expect(page.get_by_text("Template version saved. No message sent.", exact=True)).to_be_visible()
            expect(page.get_by_label("Use override")).to_have_value("1")
            expect(page.locator("[data-template-preview]")).to_have_text("Payment review Example status")
            responsive(page)
            with data:
                data.execute("insert into notice_templates(topic,channel,body,active,actor_id,created_at,template_name,subject) values('gift_voucher','email','Hello :name',0,1,CURRENT_TIMESTAMP,'Sample gift','Gift')")
                data.execute("insert into gift_vouchers(request_key,actor_id,code_hash,suffix,recipient,value_minor,currency,issue_on,enabled,synthetic) values('00000000-0000-4000-8000-000000000098',1,hex(randomblob(32)),'0000','sealed-fixture',100,'INR',date('now'),1,1)")
            assert page.goto(origin + "/admin/vouchers").ok
            page.get_by_label("Preview password").fill(password)
            page.get_by_role("button", name="Test voucher email", exact=False).click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            expect(page.get_by_text("In-memory voucher test - queued")).to_be_visible()
            responsive(page)
            pending = data.execute("select queue from jobs").fetchall()
            assert len(pending) == 1
            subprocess.run(["php", "artisan", "queue:work", "database", "--once", "--queue=" + pending[0][0],
                            "--no-interaction", "--quiet"], env=fixture_env, check=True, timeout=120)
            page.reload()
            expect(page.get_by_text("In-memory voucher test - simulated")).to_be_visible()
            responsive(page)
            print("Verification error, voucher preview, in-memory queue, event history and unsubscribe passed 390/768/1440")
            return
        if os.getenv("QA_FEATURED_ONLY") == "1":
            with data:
                data.execute("update products set status='approved', approved_at=CURRENT_TIMESTAMP where id=1")
                data.execute("insert into seller_offers(seller_account_id,product_variant_id,seller_sku,price,status) values(1,1,'qa-books',10,'active')")
                data.execute("insert into inventory_items(seller_offer_id,quantity_on_hand,quantity_reserved,quantity_damaged) values(1,4,2,1)")
            def check_widths():
                for width in (390,768,1440):
                    page.set_viewport_size({"width":width,"height":850})
                    assert page.evaluate("document.documentElement.scrollWidth<=innerWidth"), (width,page.title())
            for path, name in [("/admin/catalogue/categories","Books"),("/admin/products","Browser fixture")]:
                assert page.goto(origin + path).ok
                summary = page.locator("tbody tr").filter(has_text=name).first.locator("[data-review]")
                if path.endswith("categories"):
                    page.locator("tbody tr").filter(has_text=name).first.get_by_role("link").click()
                else:
                    summary.click()
                    page.get_by_text('Merchandising', exact=True).click()
                form = page.locator("form[action$='/feature']").first
                form.locator("[name=featured_position]").fill("1")
                check_widths()
                form.get_by_text("Save homepage placement").click()
                page.get_by_role("button",name="Confirm",exact=True).click()
                expect(page.get_by_role("status")).to_contain_text("placement updated",timeout=30000)
                if path.endswith("products"):
                    page.get_by_text('Merchandising', exact=True).click()
                expect(form).to_contain_text("Active priority 1")
                print("Placement passed",name)
            assert page.goto(origin).ok
            collection = page.locator("section").filter(has_text="EXPLORE THE COLLECTION").last
            expect(collection).to_contain_text("Browser fixture")
            check_widths()
            for width in (390, 768, 1440):
                page.set_viewport_size({"width": width, "height": 850})
                assert page.goto(origin).ok
                page.keyboard.press("Tab")
                skip = page.get_by_role("link", name="Skip to content", exact=True)
                expect(skip).to_be_focused()
                expect(skip).to_be_in_viewport()
                page.keyboard.press("Enter")
                expect(page.get_by_role("main")).to_be_focused()
                expect(page.get_by_role("heading", level=1)).to_have_count(1)
                expect(collection.get_by_role("link", name="View Browser fixture")).to_be_visible()
                expect(collection.get_by_role("button", name="Add to bag")).to_be_enabled()
            with data:
                data.execute("update inventory_items set quantity_reserved=3")
            page.reload()
            expect(collection).to_have_count(0)
            print("Featured collection and stock removal passed at 390/768/1440")
            return
        if os.getenv("QA_COUPON_ONLY") == "1":
            assert page.goto(origin + "/admin/checkout/coupon").ok
            page.get_by_text("Add Coupon", exact=True).click()
            form = page.locator("#management-form")
            for field, value in {"code":"SAVE","value":"15","customer_ids":"2","product_ids":"1","usage_limit":"3",
                                 "starts_at":"2025-01-01T00:00:00+00:00","ends_at":"2099-01-01T00:00:00+00:00",
                                 "current_password":password}.items():
                form.locator(f"input[name={field}]").fill(value)
            for field in ["active", "registered_only", "reduces_taxable_value", "kind"]:
                form.locator(f"select[name={field}]").select_option("fixed" if field == "kind" else "1")
            page.get_by_role("button", name="Save", exact=True).click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            expect(page.get_by_role("status")).to_contain_text("Marketplace rule saved", timeout=30000)
            page.get_by_role("link", name="Edit SAVE", exact=True).click()
            expect(form.locator("[name=customer_ids]")).to_have_value("2")
            print("Marketplace targeting saved")
            with data:
                data.execute("insert into seller_users(user_id,seller_account_id,membership_role,status) values(2,1,'owner','active')")
                data.execute("insert into user_roles(user_id,role_id) select 2,id from roles where name='seller_owner'")
            owner = browser.new_page()
            owner.goto(origin)
            assert owner.evaluate("""async password => {
                const r = await fetch('/api/v1/auth/login', {method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({login:'author@example.test',password})});
                if(!r.ok) return false;
                sessionStorage.setItem('marketplace_access_token',(await r.json()).data.access_token);
                return true;
            }""", password)
            owner.goto(origin + "/account/checkout-rules")
            owner.locator("[name=scope]").select_option("seller")
            owner.locator("[name=seller]").fill("1")
            owner.get_by_text("Load rules", exact=True).click()
            editor = owner.locator("[data-rule-editor]")
            editor.locator("[name=type]").select_option("coupon")
            assert editor.locator("[name=customer_ids]").count() == 0
            editor.locator("[name=active]").check()
            for field,value in {"code":"BOOKS","value":"10","starts_at":"2025-01-01T00:00","ends_at":"2099-01-01T00:00"}.items():
                editor.locator(f"[name={field}]").fill(value)
            editor.get_by_text("Save rule", exact=True).click()
            expect(owner.locator("[data-rule-message]")).to_have_text("Rule saved.", timeout=30000)
            assert data.execute("select scope from checkout_rules where code='BOOKS'").fetchone()[0] == 1
            print("Seller coupon saved")
            checkout = browser.new_page()
            assert checkout.goto(origin + "/checkout").ok
            expect(checkout.get_by_text("Use one coupon",exact=False)).to_have_count(1)
            for width in (390,768,1440):
                for current in (page,owner,checkout):
                    current.set_viewport_size({"width":width,"height":850})
                    assert current.evaluate("document.documentElement.scrollWidth<=innerWidth"), (width,current.title())
                print("Coupons passed", width)
            return
        if os.getenv("QA_SHIPPING_ONLY") == "1":
            with data:
                data.execute("update orders set shipping_address_snapshot=? where id=1", (json.dumps({"city":"Ahmedabad","postal_code":"380001"}),))
                data.execute("insert into payment_intents(order_id,amount,amount_minor,status,provider) values(1,10,1000,'failed','fixture')")
                data.execute("insert into seller_users(user_id,seller_account_id,membership_role,status) values(2,1,'owner','active')")
                data.execute("insert into user_roles(user_id,role_id) select 2,id from roles where name='seller_owner'")
                data.execute("insert into seller_accounts(legal_business_name,slug,status) values('Second','second','approved')")
                data.execute("update seller_orders set status='packed' where id=1")
                data.execute("insert into seller_orders(order_id,seller_account_id,seller_order_number,status,created_at) values(1,2,'QA-S2','shipped',CURRENT_TIMESTAMP)")
                data.execute("insert into order_items(seller_order_id,product_variant_id,product_name,seller_name,seller_sku,quantity,unit_price,line_total) values(1,1,'Book','Books','BOOK',1,10,10)")
                data.execute("insert into shipments(seller_order_id,carrier_name,tracking_number,status) values(1,'Local','FIRST','created'),(2,'Postal','SECOND','in_transit')")
                data.execute("insert into shipment_items(shipment_id,order_item_id,quantity) values(1,1,1)")
                data.execute("insert into carts(status) values('converted')")
                data.execute("insert into checkout_sessions(public_id,cart_id,subtotal,grand_total,pricing_snapshot,expires_at) values('00000000-0000-4000-8000-000000000002',2,10,10,'{}',CURRENT_TIMESTAMP)")
                data.execute("insert into orders(order_number,guest_email,checkout_session_id,payment_method,subtotal,grand_total,shipping_address_snapshot,placed_at,created_at) values('QA-GUEST','guest@example.test',2,'cod',10,10,'{}',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)")
                data.execute("insert into seller_orders(order_id,seller_account_id,seller_order_number,status,created_at) values(2,2,'QA-G','shipped',CURRENT_TIMESTAMP)")
                data.execute("insert into shipments(seller_order_id,carrier_name,tracking_number,status) values(3,'Postal','GUEST-TRACK','in_transit')")
            assert page.goto(origin + "/admin/checkout/shipping").ok
            page.get_by_text("New marketplace rule", exact=True).click()
            form = page.locator("#management-form")
            for field, value in [("code","380001"),("charge","30"),("free_above","200"),("gst_rate","0"),("current_password",password)]:
                form.locator(f"input[name={field}]").fill(value)
            form.locator("[name=serviceable]").select_option("1")
            form.locator("[name=gst_mode]").select_option("exclusive")
            page.get_by_role("button", name="Save marketplace rule").click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            expect(page.get_by_role("status")).to_contain_text("Marketplace rule saved")
            print("PIN rule saved")
            owner = browser.new_page()
            owner.goto(origin)
            assert owner.evaluate("""async password => {
                const r = await fetch('/api/v1/auth/login', {method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({login:'author@example.test',password})});
                if(!r.ok) return false;
                sessionStorage.setItem('marketplace_access_token',(await r.json()).data.access_token);
                return true;
            }""", password)
            owner.goto(origin + "/seller#orders")
            owner.get_by_text("Edit parcel #1 tracking").click()
            owner.get_by_label("New tracking number").fill("SELLER-REF")
            with owner.expect_response("**/shipments/1/tracking") as correction:
                owner.get_by_role("button",name="Update tracking").click()
            assert correction.value.ok, correction.value.status
            expect(owner.locator("main")).to_contain_text("SELLER-REF", timeout=30000)
            expect(owner.locator("main")).not_to_contain_text("SECOND")
            print("Seller correction passed")
            assert page.goto(origin + "/admin/orders?tracking=SELLER-REF&seller=1").ok
            page.locator("tbody tr").filter(has_text="QA-MESSAGE").get_by_text("View order").click()
            page.get_by_text("Correct tracking for parcel #1", exact=True).click()
            page.get_by_label("New tracking number").first.fill("ADMIN-REF")
            page.get_by_role("button",name="Save parcel tracking").first.click()
            page.get_by_role("button",name="Confirm",exact=True).click()
            expect(page.get_by_role("status")).to_contain_text("Parcel tracking saved")
            print("Admin correction passed")
            guest = browser.new_page()
            guest.goto(origin + "/track")
            guest.get_by_label("Order number").fill("QA-GUEST")
            guest.get_by_label("Checkout email").fill("guest@example.test")
            guest.get_by_role("button",name="Request code").click()
            guest.get_by_label("Verification code").wait_for()
            guest.get_by_label("Verification code").fill(Path(directory,"fixture-code").read_text())
            guest.get_by_role("button",name="Track order",exact=True).click()
            expect(guest.locator("main")).to_contain_text("GUEST-TRACK", timeout=30000)
            print("Guest verification passed")
            assert owner.goto(guest.url).status == 403
            owner.goto(origin + "/account/orders/1")
            expect(owner.locator("main")).to_contain_text("ADMIN-REF", timeout=30000)
            expect(owner.locator("main")).to_contain_text("SECOND")
            assert page.goto(origin + "/admin/orders?tracking=ADMIN-REF").ok
            page.locator("tbody tr").filter(has_text="QA-MESSAGE").get_by_text("View order").click()
            expect(page.locator("main")).to_contain_text("tracking_updated")
            expect(page.locator("main")).to_contain_text("Ahmedabad")
            expect(page.locator("main")).to_contain_text("Payment attempt #1")
            for width in (390,768,1440):
                for current in (guest, owner, page):
                    current.set_viewport_size({"width":width,"height":850})
                    assert current.evaluate("document.documentElement.scrollWidth<=innerWidth"), (width,current.title())
                print("Tracking passed", width)
            return
        def verify_voucher(width):
            assert page.goto(origin + "/admin/vouchers").ok
            page.get_by_text("Create voucher draft", exact=True).click()
            recipient = f"fixture-{width}@example.test"
            page.get_by_label("Recipient email").fill(recipient)
            page.get_by_label("Value in paise").fill(str(width))
            page.get_by_label("Planned issue date").fill("2030-01-10")
            page.get_by_label("Expiry date (optional)").fill("2030-02-10")
            page.locator("main input[name=current_password]").fill(password)
            page.get_by_role("button", name="Save draft", exact=True).click()
            page.get_by_role("button", name="Confirm", exact=True).click()
            expect(page.get_by_role("status")).to_have_text("Voucher draft saved. Redemption remains disabled.")
            expect(page.locator("main")).to_contain_text(f"Face value {width} / Unused draft amount {width}")
            expect(page.locator("main")).to_contain_text("2030-01-10 through 2030-02-10")
            assert recipient not in page.content()
            saved = data.execute("select recipient,currency,enabled from gift_vouchers where value_minor=?", (width,)).fetchone()
            assert saved[0] != recipient and saved[1:] == ("INR", 0)
            assert data.execute("select count(*) from marketplace_audits where action='admin.voucher.draft' and actor_id=1").fetchone()[0] == data.execute("select count(*) from gift_vouchers").fetchone()[0]

        if os.getenv("QA_ADMIN_ONLY") == "1":
            page.set_default_timeout(12000)
            main = page.locator("main")

            def confirm(form):
                if form.get_attribute("id") == "management-form":
                    page.locator('button[form="management-form"]').click()
                else:
                    form.locator("button").last.click()
                with page.expect_navigation():
                    page.get_by_role("button", name="Confirm", exact=True).click()
                assert page.locator("[role=status]").count(), main.inner_text()[:220]

            with data:
                data.execute("insert into addresses(user_id,recipient_name,mobile,address_line_1,city,state,postal_code) values(2,'Author','9876543210','Private Lane','Ahmedabad','Gujarat','380001')")
                data.execute("insert into users(name,email,email_verified_at,password) select 'Desk Agent','support@example.test',CURRENT_TIMESTAMP,password from users where id=2")
                data.execute("insert into user_roles(user_id,role_id) select 3,id from roles where name='support_agent'")
                data.executemany("insert into brands(name,slug) values(?,?)", [(f"Print {n:02}",f"print-{n}") for n in range(22)])
                data.execute("insert into seller_offers(seller_account_id,product_variant_id,seller_sku,price,status) values(1,1,'paper',10,'active')")
                data.execute("insert into order_items(seller_order_id,seller_offer_id,product_variant_id,product_name,seller_name,seller_sku,quantity,unit_price,line_total) values(1,1,1,'Book','Sample Books','paper',1,10,10)")
                data.execute("update seller_orders set status='delivered' where id=1")
                data.execute("insert into product_reviews(product_id,user_id,order_item_id,rating,body,created_at,updated_at) values(1,2,1,4,'<b>Good</b>',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)")
            page.goto(origin+"/admin/customers")
            page.locator("[data-filter-toggle]").click()
            page.locator("[name=customer_id]").fill("2")
            page.get_by_role("button", name="Apply Filters",exact=True).click()
            expect(main).not_to_contain_text("Ahmedabad")
            expect(main).not_to_contain_text("Private Lane")
            page.get_by_role("link", name="View customer #2").click()
            expect(main).to_contain_text("Ahmedabad")
            expect(main).not_to_contain_text("Private Lane")
            page.go_back()
            assert "customer_id=2" in main.get_by_text("CSV",exact=True).first.get_attribute("href")
            responsive(page)
            page.locator("[data-filter-toggle]").click()
            page.locator("[name=customer_id]").fill("3")
            page.get_by_role("button",name="Apply Filters",exact=True).click()
            expect(main).to_contain_text("No matching customers")
            print("Customer filter passed")
            for section,name in [("attributes","Binding"),("categories","Editions"),("brands","Press")]:
                page.goto(origin+"/admin/catalogue/"+section)
                active = page.locator("#administration [aria-current=page]")
                expect(active).to_have_text(section.capitalize())
                assert active.evaluate("a => getComputedStyle(a).color === 'rgb(19, 78, 74)' && getComputedStyle(a).backgroundColor === 'rgb(255, 255, 255)'")
                capture(page, section)
                page.locator("[data-filter-toggle]").click()
                main.get_by_role("link", name="Add New", exact=False).click()
                capture(page, section+"-create")
                form = main.locator(f"form[action$='/catalogue/{section}']")
                form.locator("[name=name]").fill(name)
                form.locator("[name=slug]").fill(name.lower())
                if section=="attributes":
                    form.locator("[name=group_name]").fill("Books")
                    form.locator("[name=data_type]").select_option("select")
                    form.locator("[name=choices]").fill("Hardback\nPaperback")
                else:
                    form.locator("[name=meta_title]").fill(name+" title")
                responsive(page)
                confirm(form)
                page.goto(origin+"/admin/catalogue/"+section+"?search="+name)
                if section == "attributes":
                    expect(main).to_contain_text("[Books]")
                main.locator("tbody tr").filter(has_text=name).get_by_role("link").click()
                capture(page, section+"-edit")
                if section=="categories":
                    mapping = main.locator("form[action$='/mapping']")
                    mapping.locator("[name=attribute_id]").fill("1")
                    mapping.locator("[name=is_required]").select_option("1")
                    confirm(mapping)
                    expect(main).to_contain_text("Binding")
                if section!="attributes":
                    edit = main.locator("form[enctype]").first
                    edit.locator("[name=is_active]").select_option("0")
                    confirm(edit)
                    expect(main.locator("tbody tr").filter(has_text=name)).to_contain_text("Inactive")
                else:
                    expect(main.locator("[name=choices]").last).to_have_value("Hardback\nPaperback")
                print(section,"passed")
            page.goto(origin+"/admin/catalogue/brands?search=Print&sort=reverse")
            expect(main.locator("tbody tr").filter(has_text="Print ").first).to_contain_text("Print 21")
            main.locator("a[href*='page=3']:visible").first.click()
            expect(main).to_contain_text("Print 00")
            assert "sort=reverse" in page.url and "search=Print" in page.url
            responsive(page)
            page.goto(origin+"/admin/ratings?product_id=1")
            expect(main).to_contain_text("<b>Good</b>")
            page.locator('[data-panel]').click()
            page.locator('#filters select[name=rating]').select_option('4')
            page.locator('#filters select[name=sort]').select_option('highest')
            page.get_by_role('button', name='Apply filters').click()
            expect(main).to_contain_text("<b>Good</b>")
            for width in (390,768,1440):
                page.set_viewport_size(dict(width=width,height=900))
                capture(page, 'feedback-'+str(width))
            for status in ("approved","hidden"):
                form = main.locator("form[action$='/ratings/1']")
                form.locator("select").select_option(status)
                form.locator("[name=reason]").fill("Checked "+status)
                confirm(form)
                expect(main).to_contain_text("Checked "+status)
                responsive(page)
            print("Pagination and moderation passed")
            verify_voucher(1440)
            digest,suffix = data.execute("select code_hash,suffix from gift_vouchers").fetchone()
            assert len(digest)==64 and len(suffix)==4 and digest not in page.content()
            for enabled in (1,0):
                form = main.locator("form[action$='/vouchers/1']")
                form.locator("[name=current_password]").fill(password)
                confirm(form)
                assert data.execute("select enabled from gift_vouchers").fetchone()==(enabled,)
            with data:
                data.execute("update gift_vouchers set synthetic=1 where id=1")
                data.execute("insert into gift_voucher_redemptions(voucher_id,request_key,amount_minor,remaining_minor,created_at) values(1,'00000000-0000-4000-8000-000000000004',440,1000,CURRENT_TIMESTAMP)")
            main.get_by_text("Redemption history").click()
            expect(main).to_contain_text("Amount 440 / Remaining 1000")
            expect(main).to_contain_text("Unused draft amount 1000")
            responsive(page)
            print("Synthetic voucher history passed")
            agent = browser.new_page()
            agent.goto(origin+"/admin")
            agent.get_by_label("Email").fill("support@example.test")
            agent.get_by_label("Password",exact=True).fill(password)
            agent.get_by_role("button",name="Sign in").click()
            expect(agent.locator("#administration")).to_contain_text("Customers")
            expect(agent.locator("#administration")).not_to_contain_text("Staff access")
            expect(agent.locator("#administration")).not_to_contain_text("Product Reviews")
            assert agent.goto(origin+"/admin/ratings").status==403
            assert agent.goto(origin+"/admin/products/1/review").status==403
            assert agent.goto(origin+"/admin/activity").status==403
            page.goto(origin+"/admin/staff")
            main.locator("tbody tr").filter(has_text="Desk Agent").get_by_role("link", name="Edit").click()
            form = main.locator("form[action$='/staff/3']")
            form.locator("[name=role]").select_option("warehouse_fulfilment")
            form.locator("[name=current_password]").fill(password)
            responsive(page)
            confirm(form)
            denied = agent.goto(origin+"/admin/customers")
            assert "/admin/login" in agent.url or denied.status==403
            page.goto(origin+"/admin/activity?actor_id=1&action=admin.staff.updated")
            expect(main.locator("tbody")).to_contain_text("admin.staff.updated")
            expect(main.locator("tbody")).not_to_contain_text("admin.voucher")
            responsive(page)
            print("Staff permissions and activity passed")
            return

        if os.getenv("QA_OPERATIONS_REPORTS") == "1":
            with data:
                data.execute("insert into seller_offers(seller_account_id,product_variant_id,seller_sku,price,status) values(1,1,'qa-books',10,'active')")
                data.execute("insert into inventory_items(seller_offer_id,quantity_on_hand,quantity_reserved,quantity_damaged,low_stock_threshold) values(1,4,2,1,2)")
                data.execute("insert into stock_movements(inventory_item_id,actor_id,movement_type,reason,quantity_change,quantity_before,quantity_after,created_at) values(1,1,'restock','fixture',4,0,4,CURRENT_TIMESTAMP)")
                data.execute("insert into carts(user_id,status,updated_at) values(2,'active','2020-01-01')")
                data.execute("insert into cart_items(cart_id,seller_offer_id,quantity,updated_at) values(2,1,3,'2020-01-01')")
                data.execute("insert into order_adjustments(seller_order_id,requested_by,kind,status,previous_status,amount_minor,shipping_minor,lines,refund_reference,created_at) values(1,2,'return','refunded','delivered',500,0,'[]','qa-refund',CURRENT_TIMESTAMP)")
            for width in (390, 768, 1024, 1440, 1920):
                page.set_viewport_size({"width": width, "height": 850})
                assert page.goto(origin + "/admin").ok
                expect(page.get_by_role("region", name="Selected period")).to_contain_text("Conversion 50.00%")
                with page.expect_download() as conversion:
                    page.get_by_role("link", name="Conversion CSV").click()
                assert "50.00" in conversion.value.path().read_text()
                assert page.goto(origin + "/admin/inventory?state=low&seller_account_id=1&category_id=1").ok
                expect(page.locator("main")).to_contain_text("qa-books")
                page.locator("[data-filter-toggle]").click()
                for label in ("Export filtered CSV", "Export filtered Excel"):
                    with page.expect_download() as stock:
                        page.get_by_role("button", name=label, exact=True).click()
                    assert stock.value.path().stat().st_size > 0
                page.get_by_role("link", name="Movement history").click()
                with page.expect_download() as movements:
                    page.get_by_role("link", name="Movements CSV").click()
                assert "restock" in movements.value.path().read_text()
                expect(page.get_by_role("table", name="Movement history")).to_contain_text("restock")
                capture(page, f"movement-{width}")
                assert page.goto(origin + "/admin/finance/adjustments?kind=return&status=refunded&seller_account_id=1").ok
                expect(page.locator("main")).to_contain_text("qa-refund")
                assert page.goto(origin + "/admin/marketing?inactive_before=2021-01-01").ok
                cart = page.get_by_role("row").filter(has_text="Cart #2")
                expect(cart).to_contain_text("Customer #2")
                expect(cart).to_contain_text("Units 3")
                capture(page, f"marketing-{width}")
                expect(page.locator("main")).to_contain_text("No marketing email records")
                with page.expect_download() as outcomes:
                    page.get_by_role("link", name="Email outcomes Excel").click()
                assert zipfile.is_zipfile(outcomes.value.path())
                print("Operations reports passed", width)
            width = 1440
            verify_voucher(width)
            capture(page, "voucher-draft")
            print("Voucher draft report passed")
            return
        if os.getenv("QA_REPORTS_ONLY") == "1":
            with data:
                data.execute("insert into checkout_rules(type,code,settings) values('coupon','BOOK','{}')")
                data.execute("insert into coupon_redemptions(checkout_rule_id,order_id,customer_key,created_at) values(1,1,'qa',CURRENT_TIMESTAMP)")
                data.execute("insert into categories(name,slug) values('Parent','parent')")
                data.execute("update categories set parent_id=2 where id=1")
                data.execute("insert into order_items(seller_order_id,product_variant_id,product_name,seller_name,seller_sku,quantity,unit_price,line_total) values(1,1,'Book','Books','sku',2,5,10)")
            for width in (390, 768, 1440):
                page.set_viewport_size({"width": width, "height": 850})
                for report in ("sales", "orders", "products", "categories", "sellers", "coupons", "customers", "groups"):
                    assert page.goto(origin + "/admin/reports").ok
                    page.locator("[data-filter-toggle]").click()
                    for field, value in [("report", report), ("category_id", "2"), ("status", "confirmed")]:
                        page.locator(f"select[name={field}]").select_option(value)
                    page.locator("input[name=seller_account_id]").fill("1")
                    page.get_by_role("button", name="Apply Filters", exact=True).click()
                    expect(page.locator("tbody")).to_contain_text("100%")
                    assert page.evaluate("document.documentElement.scrollWidth<=innerWidth"), (width, report)
                for label in ("CSV", "Excel"):
                    with page.expect_download() as download:
                        page.get_by_role("link", name=label, exact=True).click()
                    assert download.value.path().stat().st_size > 0
                print("Sales reports passed", width)
            return
        if os.getenv("QA_DATES_ONLY") == "1":
            day=data.execute("select date(created_at) from seller_ledger where id=1").fetchone()[0]
            assert day==data.execute("select date(created_at) from orders where id=1").fetchone()[0]
            for width in (390,768,1440):
                page.set_viewport_size({"width":width,"height":850})
                assert page.goto(origin+"/admin").ok
                page.locator('[data-filter-toggle]').click()
                for name,value in [("seller_account_id","1"),("from",day),("until",day)]:
                    page.locator(f'input[name="{name}"]').fill(value)
                page.get_by_role("button",name="Filter orders").click()
                expect(page.get_by_role("region",name="Selected period")).to_contain_text(f"{day} through {day}")
                assert page.evaluate("document.documentElement.scrollWidth<=innerWidth")
                page.get_by_role("link",name="Seller ledger including shared orders by entry date").click()
                expect(page.get_by_text("order-1",exact=True)).to_be_visible()
                page.get_by_role("link",name="Earned Commissions",exact=True).click()
                expect(page.locator('input[name="seller_account_id"]')).to_have_value("1")
                expect(page.locator('input[name="from"]')).to_have_value(day)
                assert page.evaluate("document.documentElement.scrollWidth<=innerWidth")
                with page.expect_download() as file:
                    page.get_by_role("link",name="CSV with totals").click()
                with open(file.value.path(),encoding="utf-8-sig",newline="") as stream:
                    entry,total=csv.DictReader(stream)
                    assert entry["net_minor"]==total["net_minor"]=="875"
                page.locator('[data-filter-toggle]').click()
                page.locator('input[name="seller_account_id"]').fill("999")
                page.get_by_role("button",name="Apply filters").click()
                expect(page.get_by_text("No matching records.")).to_be_visible()
                print("UTC date and seller filters with CSV",width)
            browser.close()
            return
        if os.getenv("QA_SETTLEMENT_ONLY") == "1" or os.getenv("QA_FINANCE_ONLY") == "1":
            with data:
                data.execute("insert into seller_accounts(legal_business_name,slug,status) values('Settlement fixture','settlement','approved')")
                delivered_sale()
            if os.getenv("QA_FINANCE_ONLY") == "1":
                encrypt = r"""require 'vendor/autoload.php';
                    $cipher = new Illuminate\Encryption\Encrypter(base64_decode(substr(getenv('APP_KEY'), 7)), 'AES-256-CBC');
                    echo $cipher->encryptString(stream_get_contents(STDIN));"""
                details = subprocess.check_output(["php", "-r", encrypt], input=json.dumps({"bank_account":"12345678"}), text=True, env=fixture_env)
                invoice = dict(key="invoice-2", type="GST invoice", order="QA-SET", number="FIN-QA",
                               issued="2026-12-22", total=1000, groups=[dict(number="QA-S2", amount=1000,
                               shipping=0, rows=[dict(units=1,amount=1000,parts=dict(cgst=55,sgst=55,utgst=0,igst=0))])])
                snapshot = subprocess.check_output(["php", "-r", encrypt], input=json.dumps(invoice), text=True, env=fixture_env)
                with data:
                    data.execute("insert into invoice_versions(order_id,seller_order_id,document_key,version,number,snapshot,created_at) values(2,2,'invoice-2',1,'FIN-QA',?,CURRENT_TIMESTAMP)", (snapshot,))
                    data.execute("insert into seller_profiles(seller_account_id,submitted_by,status,details,created_at) values(2,2,'approved',?,CURRENT_TIMESTAMP)", (details,))
                    data.execute("insert into seller_payouts(seller_account_id,seller_profile_id,requested_by,request_key,amount_minor,status,created_at) values(2,1,2,'00000000-0000-4000-8000-000000123456',100,'requested',CURRENT_TIMESTAMP)")
                    data.execute("insert into payment_intents(order_id,provider,provider_payment_id,amount,amount_minor,status,captured_at) values(1,'razorpay','qa-pay',10,1000,'captured',CURRENT_TIMESTAMP)")
                    data.execute("insert into payment_transactions(payment_intent_id,transaction_type,status,amount,provider_transaction_id) values(1,'payment','captured',10,'qa-pay')")
                    data.execute("update orders set payment_status='paid' where id=1")
                    data.execute("insert into payment_transactions(payment_intent_id,transaction_type,status,amount,provider_transaction_id) values(1,'refund','processed',1,'qa-refund')")
                for width in (390,768,1024,1440,1920):
                    page.set_viewport_size({"width":width,"height":850})
                    day = data.execute("select date(created_at) from orders where id=2").fetchone()[0]
                    assert page.goto(origin+f"/admin?seller_account_id=2&from={day}&until={day}").ok
                    for label in ("GMV 10.00","Net sales 10.00","Net commission 1.25","Seller earnings 8.75"):
                        expect(page.locator("main")).to_contain_text(label)
                    expect(page.locator("meter[aria-label^='Daily GMV']")).to_have_attribute("value",re.compile(r"^10(?:[.]0+)?$"))
                    recent = page.get_by_role("region",name="Recent order list")
                    expect(recent).not_to_contain_text("QA-MESSAGE")
                    assert page.evaluate("document.documentElement.scrollWidth<=innerWidth")
                    recent.get_by_text("QA-SET").click()
                    expect(page.get_by_role("row").filter(has_text="QA-SET")).to_have_count(1)
                    for section, label in [("payments","Unmatched refund"),("discrepancies","Inspect transactions"),("payouts","****123456"),("ledger","Append an adjustment")]:
                        assert page.goto(origin + "/admin/finance/" + section).ok
                        expect(page.locator("main")).to_contain_text(label)
                        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
                        capture(page, f"{section}-{width}")
                        if section == "payouts":
                            assert "12345678" not in page.content()
                            with page.expect_download() as file:
                                page.get_by_role("link",name="Export filtered CSV").click()
                            assert "****123456" in file.value.path().read_text()
                    for section, field, expected in [("transactions?transaction_type=refund&currency=inr","amount_minor","100"),
                                                     ("transactions?transaction_type=payment&currency=INR","amount_minor","1000"),
                                                     ("earned-commissions?seller_account_id=2","commission_minor","125"),
                                                     ("settlements?status=approved","net_minor","875"),
                                                     ("payouts?status=requested","amount_minor","100"),
                                                     ("discrepancies?currency=INR","refunded_minor","100"),
                                                     ("invoice-gst?seller_account_id=2","net_tax_minor","110")]:
                        assert page.goto(origin+"/admin/finance/"+section).ok
                        summary=page.get_by_role("region",name="Filtered totals")
                        expect(summary).to_contain_text("1 included, 0 excluded")
                        expect(summary.get_by_text(expected,exact=True).first).to_be_visible()
                        assert page.evaluate("document.documentElement.scrollWidth<=innerWidth")
                        with page.expect_download() as download:
                            summary.get_by_role("link",name="CSV with totals").click()
                        with open(download.value.path(),encoding="utf-8-sig",newline="") as stream:
                            detail,total=csv.DictReader(stream)
                            assert detail[field]==total[field]==expected
                        if section.startswith("invoice-gst"):
                            with page.expect_download() as workbook:
                                summary.get_by_role("link",name="Excel with totals").click()
                            with zipfile.ZipFile(workbook.value.path()) as book:
                                xml=book.read("xl/worksheets/sheet1.xml")
                                assert b"net_tax_minor" in xml and b"Total INR" in xml and snapshot.encode() not in xml
                    print("Finance reports and masked CSV",width)
                assert page.goto(origin+"/admin/finance/ledger").ok
                page.get_by_text("Append an adjustment").click()
                form=page.locator("form[action$='/finance/ledger']")
                for name,value in dict(seller_account_id="2",seller_order_id="2",amount_minor="10",reason="Fixture credit",reference="00000000-0000-4000-8000-000000123457",current_password=password).items():
                    form.locator(f'[name="{name}"]').fill(value)
                form.locator("select").select_option("credit")
                form.get_by_role("button").click()
                page.get_by_role("button",name="Confirm",exact=True).click()
                expect(page.locator("main")).to_contain_text("manual-00000000",timeout=30000)
                assert page.goto(origin+"/admin/finance/discrepancies").ok
                page.get_by_label("Review notes").fill("Refund requires matching")
                page.get_by_label("Current password").fill(password)
                page.get_by_role("button",name="Open review #1").click()
                page.get_by_role("button",name="Confirm",exact=True).click()
                expect(page.locator("main")).to_contain_text("Refund requires matching",timeout=30000)
                assert data.execute("select count(*) from payment_reviews").fetchone()==(1,)
                assert page.goto(origin+"/admin/finance/payouts").ok
                page.get_by_text("Review #1",exact=True).click()
                page.locator("form[action$='/finance/payouts/1'] select[name=status]").select_option("rejected")
                page.locator("form[action$='/finance/payouts/1'] input[name=reason]").fill("Fixture rejection")
                page.get_by_label("Your password").fill(password)
                page.get_by_role("button",name="Record decision #1").click()
                page.get_by_role("button",name="Confirm",exact=True).click()
                expect(page.locator("main")).to_contain_text("Fixture rejection",timeout=30000)
                assert data.execute("select status from seller_payouts").fetchone()==("rejected",)
                print("Credit, review and payout rejection passed")
                with data:
                    data.execute("insert into seller_users(user_id,seller_account_id,membership_role,status) values(2,2,'owner','active')")
                    data.execute("insert into user_roles(user_id,role_id) select 2,id from roles where name='seller_owner'")
                    data.execute("update orders set payment_status='partially_refunded',payment_method='razorpay' where id=1")
                owner=browser.new_page(user_agent="QA Browser")
                owner.set_default_timeout(30000)
                owner.goto(origin)
                token = owner.evaluate("""async password => {
                    const response = await fetch('/api/v1/auth/login', {method:'POST',
                        headers:{'Content-Type':'application/json','Accept':'application/json'},
                        body: JSON.stringify({login:'author@example.test',password})})
                    if (!response.ok) return false
                    sessionStorage.setItem('marketplace_access_token', (await response.json()).data.access_token)
                    return true
                }""", password)
                assert token
                for width in (390,768,1440):
                    owner.set_viewport_size({"width":width,"height":850})
                    assert owner.goto(origin+"/seller#finance").ok
                    expect(owner.get_by_role("heading",name="Account statement")).to_be_visible(timeout=30000)
                    assert owner.evaluate("document.documentElement.scrollWidth<=innerWidth")
                    with owner.expect_download() as download:
                        owner.get_by_role("button",name="Statement CSV").click()
                    with open(download.value.path(),encoding="utf-8-sig",newline="") as stream:
                        row,=csv.DictReader(stream)
                        assert row["seller_account_id"]=="2" and row["closing_unreserved_minor"]=="885"
                    assert owner.goto(origin+"/seller#reports") is None or owner.url.endswith("#reports")
                    expect(owner.get_by_role("heading",name="Reports",exact=True)).to_be_visible(timeout=30000)
                    owner.locator('select[name="type"]').select_option("reconciliation")
                    owner.get_by_role("button",name="Run report").click()
                    expect(owner.locator("body")).to_contain_text("unclaimed",timeout=30000)
                    with owner.expect_download() as workbook:
                        owner.get_by_role("button",name="Export Excel",exact=True).click()
                    with zipfile.ZipFile(workbook.value.path()) as book:
                        xml=book.read("xl/worksheets/sheet1.xml")
                        assert b"QA-S2" in xml and b"QA-S1" not in xml and b"885" in xml
                    assert owner.goto(origin+"/account/orders/1").ok
                    expect(owner.locator("body")).to_contain_text("Part of your payment has been refunded",timeout=30000)
                    assert owner.evaluate("document.documentElement.scrollWidth<=innerWidth")
                    print("Seller statement, scoped CSV and customer refund message",width)
                with data:
                    data.execute("insert into order_adjustments(seller_order_id,payment_intent_id,requested_by,kind,status,previous_status,amount_minor,shipping_minor,lines,refund_reference,created_at) values(1,1,2,'return','refunded','delivered',100,0,'[]','qa-refund',CURRENT_TIMESTAMP)")
                    data.execute("insert into seller_ledger(seller_account_id,seller_order_id,order_adjustment_id,event_key,amount_minor,commission_minor,lines,created_at) values(1,1,1,'adjustment-1',-100,-12,'[]',CURRENT_TIMESTAMP)")
                assert page.goto(origin+"/admin?seller_account_id=2").ok
                expect(page.locator("main")).to_contain_text("Net sales 10.00")
                expect(page.locator("main")).to_contain_text("Seller earnings 8.85")
                assert page.goto(origin+"/admin?seller_account_id=1").ok
                for label in ("Net sales 9.00","Seller earnings 7.87","Net commission 1.13","Completed refunds","Recent staff activity","admin.finance"):
                    expect(page.locator("main")).to_contain_text(label)
                responsive(page)
                print("Partial refund and commission reversal passed")
                browser.close()
                return
            url = origin + "/admin/settlements/2"
            for width in (390,768,1440):
                page.set_viewport_size({"width":width,"height":850})
                assert page.goto(url).ok
                page.get_by_role("checkbox",name="QA-S2",exact=False).check(timeout=5000)
                page.get_by_role("button",name="Preview selected orders").click()
                expect(page.locator("main")).to_contain_text("Statement net INR 8.75")
                expect(page.locator("main")).to_contain_text("Commission INR 1.25")
                assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
                assert data.execute("select count(*) from settlement_entries where ledger_id=2").fetchone()[0] == 0
                print("Settlement preview passed",width)
            page.get_by_role("button",name="Prepare statement for review").click()
            page.get_by_role("button",name="Confirm",exact=True).click()
            expect(page.locator("main")).to_contain_text("Another finance reviewer")
            expect(page.locator('option[value=approved]')).to_have_count(0)
            page.get_by_label("Decision").select_option("rejected")
            page.get_by_label("Reason",exact=True).fill("Fixture review")
            page.get_by_label("Your password").fill(password)
            page.get_by_role("button",name="Record decision for #3").click()
            page.get_by_role("button",name="Confirm",exact=True).click()
            expect(page.locator("main")).to_contain_text("Fixture review")
            expect(page.get_by_role("checkbox",name="QA-S2",exact=False)).to_be_visible()
            assert data.execute("select claimed_ledger_id from settlement_entries where ledger_id=2").fetchone() == (None,)
            browser.close()
            return
        if os.getenv("QA_LEDGER_ONLY") == "1":
            for width in (390, 768, 1440):
                page.set_viewport_size({"width":width,"height":850})
                assert page.goto(origin + "/admin/finance/ledger?seller_account_id=1&statement_id=1").ok
                expect(page.locator("main")).to_contain_text("Net 875 paise")
                expect(page.get_by_text("Statement #1 · approved")).to_be_visible()
                assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
                with page.expect_download() as file:
                    page.get_by_role("link", name="Export filtered CSV").click()
                with open(file.value.path(), encoding="utf-8-sig", newline="") as stream:
                    row, = csv.DictReader(stream)
                    assert row["statement_id"] == "1" and row["net_minor"] == "875"
                page.get_by_role("link", name="Balance for seller #1").click()
                expect(page.get_by_text("Balance withheld", exact=False)).to_be_visible()
                page.get_by_role("link", name="Seller ledger", exact=True).click()
                page.locator('[data-filter-toggle]').click()
                page.get_by_label("Entry type").select_option("debit")
                page.get_by_role("button", name="Apply filters").click()
                expect(page.get_by_text("No matching records.")).to_be_visible()
                print("Ledger and withheld balance passed",width)
            browser.close()
            return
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
            verify_voucher(width)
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
            page.locator("tbody tr").filter(has_text="Reading preference").get_by_role("link").click()
            box = page.locator("main")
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
            expect(matched).to_contain_text("Credit issued" if width == 390 else "Credit documented")
            expect(page.get_by_role("row").filter(has_text="QA-BAD")).not_to_contain_text("Credit documented")
            expect(matched.get_by_role("cell", name="12", exact=True)).to_be_visible()
            expect(page.get_by_role("row").filter(has_text="QA-BAD")).to_contain_text("Review credit history")
            assert snapshot not in page.content()
            assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
            page.goto(origin + "/admin/settings")
            page.locator('[aria-controls=labels]').click()
            for key, label in {"in_stock":"Stock available", "out_of_stock":"Nothing available", "return_requested":"Review pending", "return_accepted":"Awaiting parcel",
                               "return_refunded":"Case complete", "refund_completed":"Refund recorded",
                               "pending_payment":"Awaiting payment", "credit_issued":"Credit documented"}.items():
                page.locator(f'input[name="display_labels[{key}][label]"]').fill(label)
            page.locator('input[name="display_labels[pending_payment][description]"]').fill("Check order")
            page.locator('select[name="display_labels[pending_payment][active]"]').select_option("0" if width == 768 else "1")
            page.locator('input[name="display_labels[in_stock][position]"]').fill("9" if width == 768 else "0")
            page.locator('input[name="display_labels[out_of_stock][position]"]').fill("1")
            page.locator('[aria-controls=returns]').click()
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
            page.locator("[data-filter-toggle]").click()
            page.get_by_label("Stock status").select_option("available")
            page.get_by_role("button", name="Apply Filters").click()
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
                    page.locator(f'main input[name="{name}"]').fill(value)
                page.locator("main select[name=active]").select_option("1")
                page.get_by_role("button", name="Save location").click()
                page.get_by_role("button", name="Confirm", exact=True).click()
                expect(page.get_by_role("status")).to_have_text("Location saved.")
            page.goto(origin + "/admin/locations?seller=1")
            page.locator("tbody tr").filter(has_text="Seller branch / branch / Active").get_by_role("link").click()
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
        page.locator("tbody tr").filter(has_text="QA-MESSAGE").get_by_text("View order").click()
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
            expect(page.locator("main")).to_contain_text("Invoice GST 120 | Credited GST 12 | Net GST 108 paise")
            assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
            with page.expect_download() as report:
                page.get_by_role("link", name="Export filtered CSV").click()
            with open(report.value.path(), encoding="utf-8-sig", newline="") as stream:
                rows = list(csv.DictReader(stream))
                assert len(rows) == 1 and rows[0]["net_igst_minor"] == "108" and rows[0]["net_amount_minor"] == "900"
            page.goto(origin + "/admin/orders")
            page.locator("tbody tr").filter(has_text="QA-MESSAGE").get_by_text("View order").click()
            print("Seller GST reconciliation, export and PDFs passed", width)
        assert before == versions()
        accesses = data.execute("select entities from marketplace_audits where action='admin.document.access' and actor_id=1 order by id").fetchall()
        assert [json.loads(r[0]) for r in accesses] == [{"order":1,"seller_order_id":1},{"order":1,"seller_order_id":1,"credit_id":case.lastrowid}]*3
        browser.close()



if __name__ == "__main__":
    from admin_browser import run
    with tempfile.TemporaryDirectory(prefix="visit-qa-") as folder:
        try:
            run(folder, analytics=True)
        except KeyboardInterrupt:
            print("QA interrupted.")
