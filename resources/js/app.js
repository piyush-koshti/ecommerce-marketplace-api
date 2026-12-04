const $ = (selector, root = document) => root.querySelector(selector);
const API = '/api/v1';
const tokenKey = 'marketplace_access_token';
const guestKey = 'marketplace_guest_cart_token';
const token = () => sessionStorage.getItem(tokenKey);
const guestToken = () => sessionStorage.getItem(guestKey);

function showToast(message, type = 'success') {
    const region = $('#toast-region');
    if (!region) return;
    const toast = document.createElement('div');
    toast.className = `toast${type === 'error' ? ' toast-error' : ''}`;
    toast.textContent = message;
    region.append(toast);
    window.setTimeout(() => toast.remove(), 3600);
}
window.marketplaceUI = { toast: showToast };
async function api(path, options = {}) {
    const headers = { Accept: 'application/json', ...(options.headers || {}) };
    if (options.body && !(options.body instanceof FormData)) headers['Content-Type'] = 'application/json';
    if (token()) headers.Authorization = `Bearer ${token()}`;
    if (guestToken()) headers['X-Guest-Cart-Token'] = guestToken();
    const response = await fetch(`${API}${path}`, { ...options, headers, credentials: 'same-origin' });
    const newGuest = response.headers.get('X-Guest-Cart-Token');
    if (newGuest) sessionStorage.setItem(guestKey, newGuest);
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) {
        const message = payload?.message || payload?.error?.message || Object.values(payload?.errors || {}).flat()[0] || 'Something went wrong.';
        const error = new Error(message); error.status = response.status; error.fields = payload?.error?.fields || payload?.errors || {};
        if (response.status === 401) sessionStorage.removeItem(tokenKey);
        throw error;
    }
    return payload?.data;
}
const money = value => `₹${Number(value || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));

const menuToggle = $('[data-mobile-menu-toggle]');
const mobileNav = $('[data-mobile-nav]');
menuToggle?.addEventListener('click', () => {
    const open = mobileNav?.classList.toggle('is-open');
    menuToggle.setAttribute('aria-expanded', String(Boolean(open)));
});

async function refreshCartCount() {
    try {
        const cart = await api('/cart');
        const count = (cart?.items || []).reduce((sum, item) => sum + Number(item.quantity || 0), 0);
        document.querySelectorAll('[data-cart-count]').forEach(el => el.textContent = count); renderMiniCart(cart);
    } catch { /* Header remains usable if cart is unavailable. */ }
}
function setAuth(data) {
    if (data?.access_token) sessionStorage.setItem(tokenKey, data.access_token);
}
async function mergeGuestCart() {
    const guest = guestToken();
    if (!guest || !token()) return;
    try {
        await api('/cart/merge-guest', { method: 'POST', body: JSON.stringify({ guest_token: guest }) });
        sessionStorage.removeItem(guestKey);
    } catch (error) { showToast(error.message, 'error'); }
}
$('[data-send-otp]')?.addEventListener('click', async () => {
    const email = $('[data-auth-form] input[name="email"]')?.value;
    const message = $('[data-form-message]');
    if (!email) { if (message) message.textContent = 'Enter your email first.'; return; }
    try { const result = await api('/auth/otp/send',{method:'POST',body:JSON.stringify({email})}); if(message) message.textContent = result?.message || 'If eligible, an OTP will be sent.'; }
    catch(error) { if(message) message.textContent = error.message; }
});

document.querySelectorAll('[data-auth-form]').forEach(form => form.addEventListener('submit', async event => {
    event.preventDefault();
    const message = $('[data-form-message]', form);
    const button = $('button[type="submit"]', form);
    const data = Object.fromEntries(new FormData(form).entries());
    clearErrors(form);
    button.disabled = true;
    if (message) message.textContent = 'Please wait…';
    try {
        const action = form.dataset.authForm;
        let result;
        if (action === 'login') result = await api('/auth/login', { method: 'POST', body: JSON.stringify(data) });
        else if (action === 'register') result = await api('/auth/register', { method: 'POST', body: JSON.stringify(data) });
        else if (action === 'forgot-password') result = await api('/auth/forgot-password', { method: 'POST', body: JSON.stringify(data) });
        else if (action === 'reset-password') result = await api('/auth/reset-password', { method: 'POST', body: JSON.stringify(data) });
        else if (action === 'verify-otp') result = await api('/auth/otp/verify', { method: 'POST', body: JSON.stringify(data) });
        else if (action === 'verify-email') result = await api('/auth/email/verification-notification', { method: 'POST' });
        if (result?.access_token) {
            setAuth(result);
            await mergeGuestCart();
            window.location.href = '/';
            return;
        }
        if (message) message.textContent = result?.message || 'Request completed.';
    } catch (error) {
        showFormErrors(form, error, message);
    } finally { button.disabled = false; }
}));

document.querySelectorAll('[data-add-cart], [data-detail-add]').forEach(button => button.addEventListener('click', async () => {
    let offerId = button.dataset.offerId;
    let quantity = 1;
    if (button.hasAttribute('data-detail-add')) {
        const select = $('[data-offer-select]');
        offerId = select?.value;
        quantity = Number($('[data-detail-quantity]')?.value || 1);
    }
    if (!offerId) return;
    button.disabled = true;
    try {
        await api('/cart/items', { method: 'POST', body: JSON.stringify({ seller_offer_id: Number(offerId), quantity }) });
        showToast('Added to your bag.');
        await refreshCartCount();
        openPanel('cart',true);
        await loadCartPage();
    } catch (error) { showToast(error.message, 'error'); }
    finally { button.disabled = false; }
}));
const offerSelect = $('[data-offer-select]');
function updateOfferMeta() {
    const option = offerSelect?.selectedOptions[0];
    if (!option) return;
    $('[data-detail-price]').textContent = money(option.dataset.price);
    $('[data-detail-meta]').textContent = `${option.dataset.sku ? `SKU: ${option.dataset.sku} · ` : ''}${option.dataset.seller} · ${option.dataset.stock} available`;
    const qty = $('[data-detail-quantity]');
    if (qty) qty.max = Math.max(1, Number(option.dataset.stock || 1));
}
offerSelect?.addEventListener('change', updateOfferMeta);
updateOfferMeta();

document.querySelectorAll('[data-wishlist-add]').forEach(button => button.addEventListener('click', async () => {
    if (!token()) { window.location.href = '/account/login'; return; }
    try {
        await api('/wishlist/items', { method: 'POST', body: JSON.stringify({ product_id: Number(button.dataset.productId) }) });
        showToast('Added to your wishlist.');
    } catch (error) { showToast(error.message, 'error'); }
}));

async function loadAccountPage() {
    const root = $('[data-account-page]');
    if (!root) return;
    if (!token()) { root.innerHTML = '<div class="empty-state"><h2>Please sign in</h2><a class="button button-primary" href="/account/login">Sign in</a></div>'; return; }
    try {
        const user = await api('/user');
        const profile = await api('/customer/profile');
        const addresses = await api('/customer/addresses');
        const path = location.pathname;
        const nav = [['/account','Dashboard'],['/account/profile','My profile'],['/account/addresses','Address book'],['/account/security','Account security'],['/wishlist','Wishlist'],['/cart','Shopping bag']];
        const field = (name,label,value='',type='text',required=true) => `<label>${label}<input name="${name}" type="${type}" value="${esc(value)}" ${required?'required':''}></label>`;
        const submit = label => `<button class="button button-primary" type="submit">${label}</button><p role="status" data-account-message></p>`;
        const addressText = a => a ? `${esc(a.recipient_name)}<br>${esc(a.address_line_1)}, ${esc(a.city)}, ${esc(a.state)} ${esc(a.postal_code)}` : 'Not set';
        let content = '';
        if(path === '/account/profile') {
            content = `<h2>Personal information</h2><form data-account-form="profile">${field('first_name','First name',profile?.first_name)}${field('last_name','Last name',profile?.last_name,'text',false)}<p>Email: ${esc(user.email)} · ${user.email_verified_at?'Verified':'Not verified'}</p><p>Mobile: ${esc(user.mobile || 'Not set')}</p><p>Mobile changes require a verified SMS service.</p>${submit('Save profile')}</form>`;
        } else if(path === '/account/security') {
            content = `<h2>Account security</h2><form data-account-form="password"><h3>Change password</h3>${field('current_password','Current password','','password')}${field('password','New password','','password')}${field('password_confirmation','Confirm password','','password')}${submit('Change password')}</form><form data-account-form="email"><h3>Change email</h3>${field('email','New email',user.email,'email')}${field('current_password','Current password','','password')}${submit('Update email')}</form><a class="button button-secondary" href="/account/verify-email">Verify email</a>`;
        } else if(path === '/account/addresses/create' || /^\/account\/addresses\/\d+\/edit$/.test(path)) {
            const id = path.split('/')[3]; const editing = id !== 'create';
            const a = editing ? await api(`/customer/addresses/${id}`) : {};
            content = `<h2>${editing?'Edit':'Add'} address</h2><form data-account-form="address" data-id="${editing?esc(id):''}"><label>Address type<select name="label">${['home','work','other'].map(x=>`<option value="${x}" ${a.label===x?'selected':''}>${x}</option>`).join('')}</select></label>${[['recipient_name','Full name'],['mobile','Mobile number'],['address_line_1','Address line 1'],['address_line_2','Address line 2'],['landmark','Landmark'],['city','City'],['state','State'],['country_code','Country code'],['postal_code','PIN / postal code']].map(([k,l])=>field(k,l,a[k]??(k==='country_code'?'IN':''),'text',!['address_line_2','landmark'].includes(k))).join('')}<label class="account-check"><input type="checkbox" name="is_default" ${a.is_default?'checked':''}> Default shipping</label><label class="account-check"><input type="checkbox" name="is_default_billing" ${a.is_default_billing?'checked':''}> Default billing</label>${submit('Save address')}</form>`;
        } else if(path === '/account/addresses') {
            content = `<h2>Address book</h2><a class="button button-primary" href="/account/addresses/create">Add address</a><div class="account-cards">${addresses.map(a=>`<article><h3>${esc(a.label)}</h3><p>${addressText(a)}</p><p>${a.is_default?'Default shipping ':''}${a.is_default_billing?'Default billing':''}</p><a class="text-link" href="/account/addresses/${a.id}/edit">Edit</a> <button class="text-button" data-delete-address="${a.id}">Delete</button></article>`).join('') || '<p>No saved addresses.</p>'}</div>`;
        } else {
            const orders = await api('/orders');
            content = `<h2>Welcome, ${esc(profile?.first_name || user.name)}</h2><p>${esc(user.email)} · ${user.email_verified_at?'Email verified':'Email not verified'}</p><div class="account-cards"><article><h3>Shipping address</h3><p>${addressText(addresses.find(a=>a.is_default))}</p></article><article><h3>Billing address</h3><p>${addressText(addresses.find(a=>a.is_default_billing))}</p></article></div><h3>Recent orders</h3>${(orders?.data||[]).slice(0,3).map(o=>`<p>Order ${esc(o.order_number || o.id)} · ${esc(o.status)}</p>`).join('') || '<p>No orders yet.</p>'}<a class="button button-primary" href="/products">Continue shopping</a>`;
        }
        root.innerHTML = `<div class="account-layout"><nav aria-label="Account navigation">${nav.map(([url,label])=>`<a href="${url}" ${path===url?'aria-current="page"':''}>${label}</a>`).join('')}<button class="text-button" data-logout>Sign out</button></nav><section class="account-content">${content}</section></div>`;
        $('[data-logout]',root).onclick = async () => { try { await api('/auth/logout',{method:'POST'}); sessionStorage.removeItem(tokenKey); location.href='/'; } catch(e) { showToast(e.message,'error'); } };
        root.querySelectorAll('[data-delete-address]').forEach(btn=>btn.onclick=async()=>{ if(!confirm('Delete this address?'))return; try{await api(`/customer/addresses/${btn.dataset.deleteAddress}`,{method:'DELETE'});await loadAccountPage();}catch(e){showToast(e.message,'error');} });
        root.querySelectorAll('[data-account-form]').forEach(form=>form.onsubmit=async e=>{
            e.preventDefault(); clearErrors(form); const msg=$('[data-account-message]',form); const button=$('button[type="submit"]',form); button.disabled=true;
            try { const kind=form.dataset.accountForm; const data=Object.fromEntries(new FormData(form));
                if(kind==='address'){ for(const key of ['is_default','is_default_billing']) data[key]=form.elements[key].checked; await api('/customer/addresses'+(form.dataset.id?'/'+form.dataset.id:''),{method:form.dataset.id?'PUT':'POST',body:JSON.stringify(data)}); location.href='/account/addresses'; }
                else { await api(kind==='profile'?'/customer/profile':'/customer/security/'+kind,{method:'PUT',body:JSON.stringify(data)}); if(kind!=='profile'){sessionStorage.removeItem(tokenKey);location.href='/account/login';}else msg.textContent='Profile saved.'; }
            } catch(err){showFormErrors(form,err,msg);} finally{button.disabled=false;}
        });
    } catch(error) { root.innerHTML = `<div class="empty-state"><p>${esc(error.message)}</p><a class="button button-secondary" href="/account/login">Sign in</a></div>`; }
}
async function loadCartPage() {
    const root = $('[data-cart-page]');
    if (!root) return;
    try {
        const cart = await api('/cart');
        const items = cart?.items || [];
        if (!items.length) { root.innerHTML = '<div class="empty-state"><h2>Your bag is empty</h2><p>Discover products and add something you love.</p><a class="button button-primary" href="/products">Browse products</a></div>'; return; }
        root.innerHTML = `<div class="cart-lines">${items.map(item => {
            const offer = item.offer || {}; const product = offer.variant?.product || {};
            const price = Number(offer.price || 0); const qty = Number(item.quantity || 1);
            return `<article class="cart-line" data-cart-item="${item.id}"><div><strong>${esc(product.name || 'Marketplace product')}</strong><p class="muted">${esc(offer.seller_account?.name || 'Seller offer')} · ${esc(offer.seller_sku || '')}</p><span>${money(price)} each</span></div><div class="cart-line-actions"><input type="number" min="1" max="1000" value="${qty}" aria-label="Quantity" data-cart-quantity><strong>${money(price * qty)}</strong><button class="text-button" data-cart-remove>Remove</button></div></article>`;
        }).join('')}</div><div class="cart-summary"><strong>Items subtotal (offer prices)</strong><strong>${money(items.reduce((sum,item)=>sum + Number(item.offer?.price || 0)*Number(item.quantity || 0),0))}</strong><p class="fine-print">Shipping, tax and final payable total are calculated by the server during checkout.</p><a class="button button-primary" href="/checkout">Continue to checkout</a></div>`;
        root.querySelectorAll('[data-cart-item]').forEach(line => {
            const id = line.dataset.cartItem;
            $('[data-cart-quantity]', line)?.addEventListener('change', async e => {
                try { await api(`/cart/items/${id}`, { method:'PATCH', body:JSON.stringify({ quantity:Number(e.target.value) }) }); await loadCartPage(); await refreshCartCount(); }
                catch(error) { showToast(error.message,'error'); }
            });
            $('[data-cart-remove]', line)?.addEventListener('click', async () => {
                try { await api(`/cart/items/${id}`, { method:'DELETE' }); await loadCartPage(); await refreshCartCount(); }
                catch(error) { showToast(error.message,'error'); }
            });
        });
    } catch(error) { root.innerHTML = `<p class="error-message">${esc(error.message)}</p>`; }
}
async function loadWishlistPage() {
    const root = $('[data-wishlist-page]');
    if (!root) return;
    if (!token()) { root.innerHTML = '<div class="empty-state"><h2>Sign in to view your wishlist</h2><a class="button button-primary" href="/account/login">Sign in</a></div>'; return; }
    try {
        const wishlist = await api('/wishlist');
        const items = wishlist?.items || [];
        if (!items.length) { root.innerHTML = '<div class="empty-state"><h2>Your wishlist is empty</h2><a class="button button-primary" href="/products">Explore products</a></div>'; return; }
        root.innerHTML = `<div class="product-grid">${items.map(item => `<article class="product-card"><a class="product-card-link" href="/products/${encodeURIComponent(item.product?.slug || '')}"><div class="product-image-wrap"><span class="product-image-placeholder"><span class="placeholder-letter">${esc((item.product?.name || 'P').charAt(0))}</span></span></div><div class="product-card-content"><h3>${esc(item.product?.name)}</h3></div></a><button class="button button-secondary" data-wishlist-remove="${item.id}">Remove</button></article>`).join('')}</div>`;
        root.querySelectorAll('[data-wishlist-remove]').forEach(btn => btn.addEventListener('click', async () => { await api(`/wishlist/items/${btn.dataset.wishlistRemove}`,{method:'DELETE'}); loadWishlistPage(); }));
    } catch(error) { root.innerHTML = `<p class="error-message">${esc(error.message)}</p>`; }
}

const searchInput = $('[data-search-input]');
const suggestions = $('[data-search-suggestions]');
let searchTimer;
function closeSuggestions() { if (suggestions) suggestions.hidden = true; searchInput?.setAttribute('aria-expanded','false'); }
searchInput?.addEventListener('input', () => {
    clearTimeout(searchTimer);
    const query = searchInput.value.trim();
    if (query.length < 2) { closeSuggestions(); return; }
    searchTimer = setTimeout(async () => {
        try {
            const result = await api(`/catalog/products?q=${encodeURIComponent(query)}&per_page=5`);
            const products = result?.data || [];
            if (!products.length) { closeSuggestions(); return; }
            suggestions.innerHTML = products.map(product => `<a role="option" href="/products/${encodeURIComponent(product.slug)}">${esc(product.name)}</a>`).join('');
            suggestions.hidden = false; searchInput.setAttribute('aria-expanded','true');
        } catch { closeSuggestions(); }
    }, 250);
});
document.addEventListener('click', event => { if (!event.target.closest('[data-search-form]')) closeSuggestions(); });

function clearErrors(form) {
    form.querySelectorAll('[data-field-error]').forEach(e=>e.remove());
    form.querySelectorAll('[aria-invalid="true"]').forEach(e=>{e.removeAttribute('aria-invalid'); e.removeAttribute('aria-describedby');});
    form.querySelectorAll('[data-form-message],[data-account-message]').forEach(e=>e.classList.remove('form-error'));
}
function showFormErrors(form,error,message) {
    let first=null, unmatched=[];
    for(const [name,errors] of Object.entries(error.fields||{})) {
        const field=form.elements.namedItem(name);
        const text=[errors].flat().join(' ');
        if(!field || !field.insertAdjacentElement){unmatched.push(text);continue;}
        const note=document.createElement('span'); note.dataset.fieldError=''; note.className='field-error'; note.id='field-error-'+Math.random().toString(36).slice(2); note.textContent=text;
        field.setAttribute('aria-invalid','true'); field.setAttribute('aria-describedby',note.id); field.insertAdjacentElement('afterend',note); first ||= field;
    }
    if(message){message.classList.add('form-error');message.textContent=unmatched.join(' ') || (first?'':error.message);}
    first?.focus();
}
document.addEventListener('input',e=>{const field=e.target;if(field.getAttribute('aria-invalid')==='true'){document.getElementById(field.getAttribute('aria-describedby'))?.remove();field.removeAttribute('aria-invalid');field.removeAttribute('aria-describedby');}});
const panels=[...document.querySelectorAll('[data-header-panel]')];
function closePanels(){panels.forEach(w=>{ $('[data-panel]',w).hidden=true; $('[data-panel-toggle]',w).setAttribute('aria-expanded','false');});}
function openPanel(name,auto=false){clearTimeout(closeTimer);closePanels();const w=panels.find(w=>w.dataset.headerPanel===name);if(w){$('[data-panel]',w).classList.toggle('is-auto',auto);$('[data-panel]',w).hidden=false;$('[data-panel-toggle]',w).setAttribute('aria-expanded','true');}}
let closeTimer;
panels.forEach(w=>{const toggle=$('[data-panel-toggle]',w);w.addEventListener('pointerenter',e=>{if(e.pointerType==='mouse'){clearTimeout(closeTimer);if($('[data-panel]',w).hidden)openPanel(w.dataset.headerPanel);}});w.addEventListener('pointerleave',e=>{if(e.pointerType==='mouse')closeTimer=setTimeout(()=>{if(!w.matches(':hover')&&!w.contains(document.activeElement)&&!$('[data-panel]',w).hidden)closePanels();},250);});toggle.addEventListener('click',()=>{clearTimeout(closeTimer);if($('[data-panel]',w).hidden)openPanel(w.dataset.headerPanel);else closePanels();});});
document.addEventListener('click',e=>{if(!e.target.closest('[data-header-panel]')&&!e.target.closest('[data-add-cart],[data-detail-add]'))closePanels();});
document.addEventListener('keydown',e=>{if(e.key==='Escape'){const w=panels.find(w=>!$('[data-panel]',w).hidden);closePanels();$('[data-panel-toggle]',w||document)?.focus();}});
function renderMiniCart(cart){
 const root=$('[data-mini-items]');if(!root)return;const items=cart?.items||[];
 root.innerHTML=items.map(item=>{const product=item.offer?.variant?.product||{};const qty=Number(item.quantity);const price=Number(item.offer?.price||0);return `<article class="mini-line" data-mini-id="${Number(item.id)}"><div><a href="/products/${encodeURIComponent(product.slug||'')}"><strong>${esc(product.name||'Product')}</strong></a><small>${money(price)} each</small><div class="mini-controls"><button type="button" data-mini-qty="${qty-1}" ${qty<=1?'disabled':''} aria-label="Decrease quantity">−</button><span>${qty}</span><button type="button" data-mini-qty="${qty+1}" aria-label="Increase quantity" ${qty>=1000?'disabled':''}>+</button><button type="button" data-mini-remove aria-label="Remove ${esc(product.name)}">Remove</button></div></div><strong>${money(price*qty)}</strong></article>`;}).join('')||'<p>Your cart is empty.</p>';
 $('[data-mini-total]').textContent=money(items.reduce((sum,i)=>sum+Number(i.offer?.price||0)*Number(i.quantity),0));
}
$('[data-mini-items]')?.addEventListener('click',async e=>{const b=e.target.closest('button');const line=b?.closest('[data-mini-id]');if(!line||b.disabled)return;const root=$('[data-mini-items]');if(root.dataset.busy)return;root.dataset.busy='1';root.querySelectorAll('button').forEach(x=>x.disabled=true);try{await api('/cart/items/'+line.dataset.miniId,b.hasAttribute('data-mini-remove')?{method:'DELETE'}:{method:'PATCH',body:JSON.stringify({quantity:Number(b.dataset.miniQty)})});await refreshCartCount();await loadCartPage();}catch(error){showToast(error.message,'error');await refreshCartCount();}finally{delete root.dataset.busy;}});
async function refreshAccountMenu(){const root=$('[data-account-menu]');if(!root||!token())return;try{const user=await api('/user');root.innerHTML=`<strong>Welcome, ${esc(user.name)}</strong><a href="/account">My account</a><a href="/account/profile">My profile</a><a href="/account/orders">My orders</a><a href="/account/addresses">Address book</a><a href="/account/security">Account security</a><a href="/wishlist">Wishlist</a><button type="button" data-header-logout>Sign out</button>`; $('[data-header-logout]',root).onclick=async()=>{try{await api('/auth/logout',{method:'POST'});sessionStorage.removeItem(tokenKey);location.href='/';}catch(e){showToast(e.message,'error');}};}catch(e){if(e.status!==401)showToast(e.message,'error');}}
refreshAccountMenu();

refreshCartCount();
loadCartPage();
loadWishlistPage();

loadAccountPage();

// Phase 8: server-authoritative quote preview. Placement stays unavailable here
// until the approved shipping, tax and payment policies are implemented.
async function loadCheckout() {
 const root=$('[data-checkout]'); if(!root)return;
 if(!token()){root.innerHTML='<p>Sign in to preview your checkout. Guest order placement is not yet available.</p><a class="button button-primary" href="/account/login">Sign in</a>';return;}
 try {
  const [addresses,cart]=await Promise.all([api('/customer/addresses'),api('/cart')]);
  if(!cart?.items?.length){root.textContent='Your cart is empty.';return;}
  if(!addresses.length){root.innerHTML='<p>Add a delivery address first.</p><a href="/account/addresses/create">Add address</a>';return;}
  root.innerHTML=`<form data-quote-form><h2>Delivery address</h2><label for="checkout-address">Select address</label><select id="checkout-address" name="address_id">${addresses.map(a=>`<option value="${Number(a.id)}" ${a.is_default?'selected':''}>${esc([a.recipient_name,a.address_line_1,a.city,a.postal_code].filter(Boolean).join(', '))}</option>`).join('')}</select><p><a href="/account/addresses">Manage addresses</a></p><button class="button button-primary">Review order</button></form><div data-quote-result aria-live="polite"></div>`;
  const form=$('[data-quote-form]',root), result=$('[data-quote-result]',root);
  form.addEventListener('change',()=>{result.textContent='';});
  form.addEventListener('submit',async e=>{e.preventDefault();const button=$('button',form);button.disabled=true;form.elements.address_id.disabled=true;result.textContent='Calculating…';try{const q=await api('/checkout/quote',{method:'POST',body:JSON.stringify({address_id:Number(form.elements.address_id.value)})});result.innerHTML=`<h2>Order review</h2>${q.items.map(i=>`<p>${esc(i.product_name)} · ${esc(i.seller_name)} · Qty ${Number(i.quantity)} · ${money(i.line_total)}</p>`).join('')}<p>Merchandise subtotal: ${money(q.subtotal)}</p><p>Shipping, GST, discounts and payment eligibility are not finalized. Order placement is unavailable on this page.</p>`;}catch(error){result.textContent=error.message;}finally{button.disabled=false;form.elements.address_id.disabled=false;}});
 }catch(error){root.textContent=error.message;}
}
async function loadOrders(){
 const root=$('[data-orders]');if(!root)return;
 if(!token()){root.innerHTML='<p>Sign in to view your orders.</p><a href="/account/login">Sign in</a>';return;}
 const id=root.dataset.orderId;
 async function page(n=1){try{const data=await api(id?'/orders/'+encodeURIComponent(id):'/orders?page='+n);if(id){root.innerHTML=`<p><a href="/account/orders">All orders</a></p><h2>${esc(data.order_number)}</h2><p>Status: ${esc(data.status)} · Payment: ${esc(data.payment_status)}</p><p>Total: ${money(data.grand_total)}</p>${(data.seller_orders||[]).map(s=>`<article><h3>${esc(s.seller_order_number)} — ${esc(s.status)}</h3>${(s.items||[]).map(i=>`<p>${esc(i.product_name)} × ${Number(i.quantity)} — ${money(i.line_total)}</p>`).join('')}${(s.shipments||[]).map(t=>`<p>Shipment: ${esc(t.carrier_name)} · ${esc(t.tracking_number)} · ${esc(t.status)}</p>`).join('')}</article>`).join('')}<h3>Order history</h3>${(data.histories||[]).map(h=>`<p>${esc(h.to_status)} · ${esc(h.created_at)}</p>`).join('')}`;return;}
 root.innerHTML=(data.data||[]).map(o=>`<article><h3><a href="/account/orders/${Number(o.id)}">${esc(o.order_number)}</a></h3><p>${esc(o.status)} · ${money(o.grand_total)}</p></article>`).join('')||'<p>No orders yet.</p>';const nav=document.createElement('div');for(const [label,target] of [['Previous',n-1],['Next',n+1]]){if(target<1||target>Number(data.last_page))continue;const b=document.createElement('button');b.textContent=label;b.className='button';b.onclick=()=>page(target);nav.append(b);}root.append(nav);
 }catch(error){root.textContent=error.message;}}
 await page();
}
loadCheckout();loadOrders();
