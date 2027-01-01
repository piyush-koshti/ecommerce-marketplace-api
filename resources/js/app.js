import './dialogs';
import { loadCheckout, loadCheckoutRules } from "./checkout";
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
        if (response.status === 401 && token() && headers.Authorization === 'Bearer '+token()) {
            sessionStorage.removeItem(tokenKey);
            window.dispatchEvent(new Event('marketplace:session-expired'));
        }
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

const departments = $('.departments');
document.addEventListener('click', event => {
    if (departments && !departments.contains(event.target)) departments.open = false;
});
document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    if (departments?.open) {
        departments.open = false;
        $('summary', departments).focus();
    } else if (mobileNav?.classList.contains('is-open')) {
        menuToggle.click();
        menuToggle.focus();
    }
});

const filtersPanel = $('.catalog-filters');
if (filtersPanel) {
    const compact = matchMedia('(max-width: 900px)');
    filtersPanel.open = !compact.matches;
    compact.addEventListener('change', event => { filtersPanel.open = !event.matches; });
}

const gallery = $('[data-gallery-main]');
if (gallery) {
    const viewer = $('[data-enlarged]');
    const enlarged = $('[data-current-image]', viewer);
    const allItems = [...document.querySelectorAll('[data-gallery-item]')];
    let items = allItems;
    const zoom = $('[data-zoom]', viewer);
    function setZoom(on) {
        enlarged.parentElement.classList.toggle('is-zoomed', on);
        zoom.setAttribute('aria-pressed', String(on));
        zoom.textContent = on ? 'Zoom out' : 'Zoom in';
    }
    zoom.onclick = () => setZoom(zoom.getAttribute('aria-pressed') !== 'true');
    const thumbnails = $('[data-viewer-thumbs]');
    let selected = 0;

    function select(index, scroll = true) {
        setZoom(false);
        selected = items.length ? (index + items.length) % items.length : 0;
        const photo = items.length ? $('img', items[selected]) : gallery;
        for (const image of [gallery, enlarged]) {
            if (image.src !== photo.src) image.src = photo.src;
            image.alt = photo.alt;
        }
        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
            enlarged.animate([{ opacity: .55 }, { opacity: 1 }], 180);
        }
        $('[data-counter]', viewer).textContent = `${selected + 1} / ${items.length || 1}`;
        items.forEach((button, i) => {
            const state = String(i === selected);
            button.setAttribute('aria-pressed', state);
            thumbnails.children[i].setAttribute('aria-pressed', state);
        });
        const active = viewer.open ? thumbnails.children[selected] : items[selected];
        if (scroll) active?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    }

    function showShade(shade) {
        items = allItems.filter(button => !button.dataset.shade || button.dataset.shade === shade);
        if (!items.length) items = allItems;
        for (const button of allItems) button.hidden = !items.includes(button);
        thumbnails.replaceChildren();
        items.forEach((button, i) => {
            const copy = button.cloneNode(true);
            copy.removeAttribute('data-gallery-item');
            thumbnails.append(copy);
            button.onclick = copy.onclick = () => select(i);
        });
        if (items.length) select(0, false);
    }
    gallery.addEventListener('shade', event => showShade(event.detail));
    showShade($('[data-offer-select]')?.selectedOptions[0]?.dataset.shade);
    $('[data-enlarge]').addEventListener('click', () => {
        viewer.showModal();
        select(selected);
    });
    viewer.addEventListener('close', () => items[selected]?.scrollIntoView({ block: 'nearest', inline: 'nearest' }));
    viewer.querySelectorAll('[data-step]').forEach(button => {
        button.onclick = () => select(selected + Number(button.dataset.step));
    });
    $('.detail-gallery').addEventListener('keydown', event => {
        if (!items.length || (!viewer.open && !items.includes(event.target))) return;
        const next = { ArrowLeft: selected - 1, ArrowRight: selected + 1, Home: 0, End: items.length - 1 }[event.key];
        if (next === undefined) return;
        event.preventDefault();
        select(next);
        if (!viewer.open) items[selected].focus();
        else if (thumbnails.contains(event.target)) thumbnails.children[selected].focus();
    });
    let start;
    enlarged.addEventListener('touchstart', event => {
        start = event.touches.length === 1 ? event.touches[0] : null;
    });
    enlarged.addEventListener('touchend', event => {
        if (!start || !items.length || zoom.getAttribute('aria-pressed') === 'true') return;
        const end = event.changedTouches[0];
        const dx = start.clientX - end.clientX;
        if (Math.abs(dx) > Math.max(45, Math.abs(start.clientY - end.clientY))) select(selected + Math.sign(dx));
        start = null;
    });
}

let cartRequest = 0;
async function refreshCartCount() {
    const request = ++cartRequest;
    try {
        const cart = await api('/cart?presentation=storefront');
        if (request !== cartRequest) return;
        const count = (cart?.items || []).reduce((sum, item) => sum + Number(item.quantity || 0), 0);
        document.querySelectorAll('[data-cart-count]').forEach(el => el.textContent = count); renderMiniCart(cart);
        renderCartPage(cart);
    } catch (error) {
        const page = $('[data-cart-page]');
        if (page && request === cartRequest) page.innerHTML = `<p role="alert">${esc(error.message)}</p>`;
    }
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

async function loadCustomerFields(form, context) {
    const button = form.querySelector('button[type="submit"]');
    button.disabled = true;
    try {
        const path = context === 'registration' ? '/auth/fields/registration'
            : '/customer/fields/' + context + (form.dataset.id ? '/' + form.dataset.id : '');
        const fields = await api(path);
        for (const field of fields) {
            const name = 'custom_fields.' + field.id;
            const label = esc(field.label) + (field.required ? ' (required)' : '');
            const attrs = 'name="' + name + '"' + (field.required ? ' required' : '');
            const answer = esc(field.answer);
            let control;
            if (field.kind === 'radio') {
                control = '<fieldset><legend>' + label + '</legend>' + field.choices.map(option =>
                    '<label><input type="radio" ' + attrs + ' value="' + esc(option) + '"' +
                    (option === field.answer ? ' checked' : '') + '>' + esc(option) + '</label>').join('') + '</fieldset>';
            } else {
                let input;
                if (field.kind === 'select') {
                    input = '<select ' + attrs + '><option value="">Choose an option</option>' + field.choices.map(option =>
                        '<option value="' + esc(option) + '"' + (option === field.answer ? ' selected' : '') + '>' + esc(option) + '</option>').join('') + '</select>';
                } else if (field.kind === 'textarea') {
                    input = '<textarea maxlength="2000" ' + attrs + '>' + answer + '</textarea>';
                } else if (field.kind === 'checkbox') {
                    input = '<input type="checkbox" ' + attrs + ' value="1"' + (field.answer === '1' ? ' checked' : '') + '>';
                } else {
                    input = '<input type="' + esc(field.kind) + '" ' + attrs + ' value="' + answer + '"' +
                        (field.kind === 'number' ? ' step="any"' : ' maxlength="255"') + '>';
                }
                control = '<label>' + label + input + '</label>';
            }
            button.insertAdjacentHTML('beforebegin', control);
        }
        button.disabled = false;
    } catch {
        button.insertAdjacentHTML('beforebegin', '<p role="alert">Could not load additional fields. Reload this page to retry.</p>');
    }
}

function customerFormData(form) {
    const data = Object.fromEntries(new FormData(form));
    for (const input of form.querySelectorAll('[name^="custom_fields."]')) {
        const key = input.name.split('.')[1];
        data.custom_fields ??= {};
        if (input.type === 'radio' && !input.checked) continue;
        data.custom_fields[key] = input.type === 'checkbox' ? input.checked : input.value;
        delete data[input.name];
    }
    return data;
}

const registration = $('[data-auth-form="register"]');
if (registration) loadCustomerFields(registration, 'registration');

document.querySelectorAll('[data-auth-form]').forEach(form => form.addEventListener('submit', async event => {
    event.preventDefault();
    const message = $('[data-form-message]', form);
    const button = $('button[type="submit"]', form);
    const data = customerFormData(form);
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
        if (!$('[data-detail-quantity]').reportValidity()) return;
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
    } catch (error) { showToast(error.message, 'error'); }
    finally { button.disabled = false; }
}));
const offerSelect = $('[data-offer-select]');
function updateOfferMeta() {
    const option = offerSelect?.selectedOptions[0];
    if (!option) return;
    $('[data-detail-price]').textContent = money(option.dataset.price);
    const stockText = [option.dataset.stockLabel, option.dataset.stockDescription].filter(Boolean).join(' / ');
    $('[data-detail-meta]').textContent = `${option.dataset.sku ? `SKU: ${option.dataset.sku} · ` : ''}${option.dataset.seller} · ${option.dataset.stock} available / ${stockText}`;
    const qty = $('[data-detail-quantity]');
    if (qty) qty.max = Math.min(1000, Math.max(1, Number(option.dataset.stock || 1)));
}
const choices = $('[data-clothing-options]');
if (choices && offerSelect?.selectedOptions.length) {
    const colour = $('[data-choice=colour]', choices);
    const size = $('[data-choice=size]', choices);
    const offers = [...offerSelect.options];
    const initial = offerSelect.selectedOptions[0];
    colour.value = initial.dataset.colour;
    size.value = initial.dataset.size;
    function markAvailable(select, candidates) {
        for (const option of select.options) {
            option.disabled = !candidates.has(option.value);
            option.textContent = option.value + (option.disabled ? ' — sold out' : '');
        }
    }
    function matchOffers() {
        const matching = offers.filter(option => option.dataset.colour === colour.value);
        markAvailable(size, new Set(matching.map(option => option.dataset.size)));
        if (size.selectedOptions[0]?.disabled) size.value = matching[0].dataset.size;
        const selected = matching.filter(option => option.dataset.size === size.value);
        offerSelect.replaceChildren(...selected);
        offerSelect.selectedIndex = 0;
        $('[data-detail-quantity]').value = 1;
        updateOfferMeta();
    }
    markAvailable(colour, new Set(offers.map(option => option.dataset.colour)));
    colour.onchange = () => {
        matchOffers();
        gallery?.dispatchEvent(new CustomEvent('shade', {detail: offerSelect.selectedOptions[0].dataset.shade}));
    };
    size.onchange = matchOffers;
    matchOffers();
    choices.hidden = false;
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
            content = `<h2>Welcome, ${esc(profile?.first_name || user.name)}</h2><p>${esc(user.email)} · ${user.email_verified_at?'Email verified':'Email not verified'}</p><div class="account-cards"><article><h3>Shipping address</h3><p>${addressText(addresses.find(a=>a.is_default))}</p></article><article><h3>Billing address</h3><p>${addressText(addresses.find(a=>a.is_default_billing))}</p></article></div><h3>Recent orders</h3>${(orders?.data||[]).slice(0,3).map(o=>`<p><a class="underline" href="${orderUrl(o.id)}">Order ${esc(o.order_number || o.id)}</a> · ${esc(o.status)}</p>`).join('') || '<p>No orders yet.</p>'}<a class="button button-primary" href="/products">Continue shopping</a>`;
        }
        root.innerHTML = `<div class="account-layout"><nav aria-label="Account navigation">${nav.map(([url,label])=>`<a href="${url}" ${path===url?'aria-current="page"':''}>${label}</a>`).join('')}<button class="text-button" data-logout>Sign out</button></nav><section class="account-content">${content}</section></div>`;
        $('[data-logout]',root).onclick = async () => { try { await api('/auth/logout',{method:'POST'}); sessionStorage.removeItem(tokenKey); location.href='/'; } catch(e) { showToast(e.message,'error'); } };
        root.querySelectorAll('[data-delete-address]').forEach(btn=>btn.onclick=async()=>{ if(!confirm('Delete this address?'))return; try{await api(`/customer/addresses/${btn.dataset.deleteAddress}`,{method:'DELETE'});await loadAccountPage();}catch(e){showToast(e.message,'error');} });
        const customForm = root.querySelector('[data-account-form="profile"],[data-account-form="address"]');
        if (customForm) loadCustomerFields(customForm, customForm.dataset.accountForm);
        root.querySelectorAll('[data-account-form]').forEach(form=>form.onsubmit=async e=>{
            e.preventDefault(); clearErrors(form); const msg=$('[data-account-message]',form); const button=$('button[type="submit"]',form); button.disabled=true;
            try { const kind=form.dataset.accountForm; const data=customerFormData(form);
                if(kind==='address'){ for(const key of ['is_default','is_default_billing']) data[key]=form.elements[key].checked; await api('/customer/addresses'+(form.dataset.id?'/'+form.dataset.id:''),{method:form.dataset.id?'PUT':'POST',body:JSON.stringify(data)}); location.href='/account/addresses'; }
                else { await api(kind==='profile'?'/customer/profile':'/customer/security/'+kind,{method:'PUT',body:JSON.stringify(data)}); if(kind!=='profile'){sessionStorage.removeItem(tokenKey);location.href='/account/login';}else msg.textContent='Profile saved.'; }
            } catch(err){showFormErrors(form,err,msg);} finally{button.disabled=false;}
        });
    } catch(error) { root.innerHTML = `<div class="empty-state"><p>${esc(error.message)}</p><a class="button button-secondary" href="/account/login">Sign in</a></div>`; }
}
function productVisual(product, className) {
    const name = product?.name || 'Product';
    return product?.image_url
        ? `<img class="${className}" width="180" height="180" loading="lazy" src="${esc(product.image_url)}" alt="${esc(name)}">`
        : `<span aria-hidden="true" class="${className} product-image-placeholder"><span class="placeholder-letter">${esc(name.charAt(0))}</span></span>`;
}

function renderCartPage(cart) {
    const root = $('[data-cart-page]');
    if (!root) return;
    const items = cart?.items || [];
    if (!items.length) {
        root.innerHTML = '<div class="empty-state"><h2>Your bag is empty</h2><p>Discover products and add something you love.</p><a class="button button-primary" href="/products">Browse products</a></div>';
        return;
    }
    const sellers = new Map();
    for (const item of items) {
        const seller = item.offer?.seller_account;
        const key = seller?.id ?? item.offer?.seller_account_id;
        if (!sellers.has(key)) sellers.set(key, { name: seller?.display_name || seller?.slug || 'Seller offer', lines: [] });
        sellers.get(key).lines.push(item);
    }
    const ready = items.every(item => item.available) && cart.items_subtotal != null;
    const lines = Array.from(sellers.values(), seller => `
        <section class="cart-group">
            <h2>Sold by ${esc(seller.name)}</h2>
            ${seller.lines.map(item => {
                const offer = item.offer || {};
                const product = offer.variant?.product;
                const name = esc(product?.name || 'Unavailable product');
                return `<article class="cart-line" data-cart-item="${Number(item.id)}">
                    ${productVisual(product, 'cart-photo')}
                    <div>
                        <strong>${product?.slug ? `<a href="/products/${encodeURIComponent(product.slug)}">${name}</a>` : name}</strong>
                        <p class="muted">${esc(offer.variant?.name)} &middot; ${esc(offer.seller_sku)}</p>
                        <span>${offer.price == null ? 'Price unavailable' : money(offer.price) + ' each'}</span>
                        ${item.available ? '' : '<p class="error-message">Offer or quantity unavailable. Update your bag to continue.</p>'}
                    </div>
                    <div class="cart-line-actions">
                        <input type="number" min="1" max="1000" required value="${Number(item.quantity)}" aria-label="Quantity for ${name} from ${esc(seller.name)}" data-cart-quantity>
                        <strong>${item.line_subtotal == null ? 'Unavailable' : money(item.line_subtotal)}</strong>
                        <button class="text-button" data-cart-save>Save for later</button>
                        <button class="text-button" data-cart-remove>Remove</button>
                    </div>
                </article>`;
            }).join('')}
        </section>`).join('');
    root.innerHTML = `<div class="cart-lines">${lines}</div>
        <aside class="cart-summary">
            <h2>Order summary</h2>
            <div><span>Items subtotal (offer prices)</span><strong>${cart.items_subtotal == null ? 'Unavailable' : money(cart.items_subtotal)}</strong></div>
            <p class="fine-print">Apply a coupon at checkout. Shipping, tax and the final payable amount depend on your quote.</p>
            ${ready ? '<a class="button button-primary" href="/checkout">Continue to checkout</a>' : ''}
            <a class="button button-secondary" href="/products">Continue shopping</a>
        </aside>`;
    root.querySelectorAll('[data-cart-item]').forEach(line => {
        const id = line.dataset.cartItem;
        $('[data-cart-quantity]', line)?.addEventListener('change', async e => {
            if (!e.target.reportValidity()) {
                e.target.value = e.target.defaultValue;
                return;
            }
            e.target.disabled = true;
            try { await api(`/cart/items/${id}`, { method:'PATCH', body:JSON.stringify({ quantity:Number(e.target.value) }) }); await refreshCartCount(); }
            catch(error) { e.target.disabled = false; e.target.value = e.target.defaultValue; showToast(error.message,'error'); }
        });
        $('[data-cart-save]', line)?.addEventListener('click', async event => {
            const button = event.currentTarget;
            button.disabled = true;
            try {
                await api('/cart/items/' + id + '/save', {method:'POST'});
                await refreshCartCount();
                showToast('Saved to your lists.');
            } catch (error) { button.disabled = false; showToast(error.message,'error'); }
        });
        $('[data-cart-remove]', line)?.addEventListener('click', async () => {
            try { await api(`/cart/items/${id}`, { method:'DELETE' }); await refreshCartCount(); }
            catch(error) { showToast(error.message,'error'); }
        });
    });
}
async function loadWishlistPage() {
    const root = $('[data-wishlist-page]');
    if (!root) return;
    if (!token()) { root.innerHTML = '<div class="empty-state"><h2>Sign in to view your wishlist</h2><a class="button button-primary" href="/account/login">Sign in</a></div>'; return; }
    try {
        const wishlist = await api('/wishlist?presentation=storefront');
        const items = wishlist?.items || [];
        if (!items.length) { root.innerHTML = '<div class="empty-state"><h2>Your wishlist is empty</h2><a class="button button-primary" href="/products">Explore products</a></div>'; return; }
        root.innerHTML = `<div class="product-grid">${items.map(item => {
            const product = item.product;
            const available = product?.status === 'approved' && product.slug;
            const content = `<div class="product-image-wrap">${productVisual(product,'wish-photo')}</div>
                <div class="product-card-content"><h3 class="product-name">${esc(product?.name || 'Unavailable product')}</h3></div>`;
            return `<article class="product-card">
                ${available ? `<a class="product-card-link" href="/products/${encodeURIComponent(product.slug)}">${content}</a>` : content}
                <div class="card-actions"><button class="button button-secondary" data-wishlist-remove="${Number(item.id)}">Remove</button></div>
            </article>`;
        }).join('')}</div>`;
        root.querySelectorAll('[data-wishlist-remove]').forEach(btn => btn.addEventListener('click', async () => {
            btn.disabled = true;
            try {
                await api(`/wishlist/items/${btn.dataset.wishlistRemove}`, {method:'DELETE'});
                await loadWishlistPage();
            } catch (error) {
                btn.disabled = false;
                showToast(error.message, 'error');
            }
        }));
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
 root.innerHTML=items.map(item=>{const product=item.offer?.variant?.product||{};const qty=Number(item.quantity);const price=Number(item.offer?.price||0);return `<article class="mini-line" data-mini-id="${Number(item.id)}"><div><a href="/products/${encodeURIComponent(product.slug||'')}"><strong>${esc(product.name||'Product')}</strong></a><small>${money(price)} each</small><div class="mini-controls"><button type="button" data-mini-qty="${qty-1}" ${qty<=1?'disabled':''} aria-label="Decrease quantity">−</button><span>${qty}</span><button type="button" data-mini-qty="${qty+1}" aria-label="Increase quantity" ${qty>=1000?'disabled':''}>+</button><button type="button" data-mini-remove aria-label="Remove ${esc(product.name)}">Remove</button></div></div><strong>${item.line_subtotal == null ? 'Unavailable' : money(item.line_subtotal)}</strong></article>`;}).join('')||'<p>Your cart is empty.</p>';
 $('[data-mini-total]').textContent=items.length && cart.items_subtotal == null ? 'Unavailable' : money(cart?.items_subtotal);
}
$('[data-mini-items]')?.addEventListener('click',async e=>{const b=e.target.closest('button');const line=b?.closest('[data-mini-id]');if(!line||b.disabled)return;const root=$('[data-mini-items]');if(root.dataset.busy)return;root.dataset.busy='1';root.querySelectorAll('button').forEach(x=>x.disabled=true);try{await api('/cart/items/'+line.dataset.miniId,b.hasAttribute('data-mini-remove')?{method:'DELETE'}:{method:'PATCH',body:JSON.stringify({quantity:Number(b.dataset.miniQty)})});await refreshCartCount();}catch(error){showToast(error.message,'error');await refreshCartCount();}finally{delete root.dataset.busy;}});
async function refreshAccountMenu(){const root=$('[data-account-menu]');if(!root||!token())return;try{const user=await api('/user');root.innerHTML=`<strong>Welcome, ${esc(user.name)}</strong><a href="/account">My account</a><a href="/seller">Seller workspace</a><a href="/account/notifications">Notifications</a>${user.workspaces?.operations?'<a href="/seller/review">Seller applications</a><a href="/account/moderation">Moderation</a><a href="/account/cancellations">Order requests</a>':''}${user.workspaces?.finance?'<a href="/seller/finance-review">Financial review</a>':''}${user.workspaces?.audit?'<a href="/account/audit">Audit history</a>':''}<a href="/account/profile">My profile</a><a href="/account/orders">My orders</a><a href="/account/addresses">Address book</a><a href="/account/security">Account security</a><a href="/wishlist">Wishlist</a><button type="button" data-header-logout>Sign out</button>`; $('[data-header-logout]',root).onclick=async()=>{try{await api('/auth/logout',{method:'POST'});sessionStorage.removeItem(tokenKey);location.href='/';}catch(e){showToast(e.message,'error');}};}catch(e){if(e.status!==401)showToast(e.message,'error');}}
refreshAccountMenu();

refreshCartCount();
loadWishlistPage();

loadAccountPage();

$('[data-orders]')?.addEventListener('submit', async event => {
    const form = event.target.closest('[data-reorder]');
    if (!form) return;
    event.preventDefault();
    const button = form.querySelector('button');
    if (button.disabled) return;
    const status = form.querySelector('[role="status"]');
    button.disabled = true;
    status.textContent = 'Checking price and stock…';
    try {
        const item = await api('/order-items/' + form.dataset.reorder + '/reorder', {
            method: 'POST', body: JSON.stringify({ quantity: Number(form.elements.quantity.value) }),
        });
        showToast('Added to your bag at the current price.');
        status.textContent = 'In your bag: ' + item.quantity + ' at ' + money(item.offer.price) + ' each.';
        await refreshCartCount();
        openPanel('cart', true);
    } catch (error) {
        status.textContent = error.message;
    } finally {
        button.disabled = false;
    }
});

$('[data-orders]')?.addEventListener('submit', async event => {
    const form = event.target.closest('[data-cancel-group]');
    if (!form) return;
    event.preventDefault();
    const button = form.querySelector('button');
    if (button.disabled) return;
    button.disabled = true;
    button.textContent = 'Submitting…';
    try {
        await api('/seller-orders/' + form.dataset.cancelGroup + '/cancellation', {
            method: 'POST', body: JSON.stringify({ reason: form.elements.reason.value, quantities: Object.fromEntries(
                Array.from(form.querySelectorAll('[data-cancel-item]'), field => [field.dataset.cancelItem, Number(field.value)])
            ) }),
        });
        location.reload();
    } catch (error) {
        form.querySelector('[role="alert"]').textContent = error.message;
        button.disabled = false;
        button.textContent = 'Request cancellation';
    }
});

document.addEventListener('click', async event => {
    const button = event.target.closest('[data-document]');
    if (!button || button.disabled) return;
    const label = button.textContent;
    button.disabled = true;
    button.textContent = 'Preparing PDF…';
    try {
        const order = Number(button.dataset.documentOrder || button.closest('[data-orders]')?.dataset.orderId);
        if (!Number.isSafeInteger(order) || order < 1) throw new Error('Unable to identify the order.');
        const body = {};
        if (button.dataset.group) body.seller_order_id = Number(button.dataset.group);
        if (button.dataset.credit) body.credit_id = Number(button.dataset.credit);
        const response = await fetch(API + '/orders/' + order + '/documents', {
            method: 'POST', headers: { Authorization: 'Bearer ' + token(), Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify(body),
        });
        if (!response.ok) {
            const error = await response.json().catch(() => ({}));
            throw new Error(error.error?.message || error.message || 'Unable to prepare this document.');
        }
        const link = document.createElement('a');
        link.href = URL.createObjectURL(await response.blob());
        link.download = response.headers.get('Content-Disposition')?.match(/filename="([A-Z0-9-]+\.pdf)"/)?.[1] || 'order.pdf';
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 30000);
    } catch (error) { showToast(error.message, 'error'); }
    finally { button.textContent = label; button.disabled = false; }
});

async function loadVouchers(root) {
    if (!token()) {
        root.textContent = 'Sign in to see available vouchers.';
        return;
    }
    const session = token();
    const clear = () => { root.textContent = 'Reload to check voucher availability.'; };
    window.addEventListener('pagehide', clear);
    window.addEventListener('marketplace:session-expired', clear);
    try {
        const rows = await api('/vouchers');
        if (session !== token()) return clear();
        root.textContent = rows.length ? '' : 'No vouchers available to claim.';
        for (const row of rows) {
            const item = document.createElement('p');
            item.className = 'my-3 break-all';
            const button = document.createElement('button');
            button.className = 'button';
            button.textContent = 'Reveal test code once';
            item.append(money(row.amount / 100) + ' / expires ' + row.expires_on + ' ', button);
            root.append(item);
            if (row.claimed) {
                button.remove();
                const form = document.createElement('form');
                form.className = 'grid gap-2 sm:grid-cols-2';
                form.innerHTML = '<label>My order ID<input name="order_id" type="number" min="1" required></label><label>Voucher amount in paise<input name="amount_minor" type="number" min="1" required></label><button class="button">Simulate payment split</button><output aria-live="polite"></output>';
                item.after(form);
                const action = form.querySelector('button');
                const output = form.querySelector('output');
                const key = crypto.randomUUID();
                action.disabled = row.amount <= 0;
                form.onsubmit = async event => {
                    event.preventDefault();
                    if (session !== token()) return clear();
                    action.disabled = true;
                    const body = new FormData(form);
                    body.set('request_key', key);
                    try {
                        const split = await api('/vouchers/' + row.id + '/simulate', {method:'POST', body});
                        if (session !== token()) return clear();
                        output.textContent = 'Simulation in paise. Voucher ' + split.voucher_minor + ', other ' + split.other_minor + ', remaining ' + split.remaining_minor + '. No payment taken.';
                    } catch {
                        output.textContent = 'Check your order and available balance. Reload to verify before retrying.';
                        action.disabled = false;
                    }
                };
                continue;
            }
            button.onclick = async () => {
                button.disabled = true;
                if (session !== token()) return clear();
                try {
                    const result = await api('/vouchers/' + row.id + '/claim', {method:'POST'});
                    if (session !== token()) return clear();
                    item.textContent = 'One-time test code: ' + result.code;
                } catch {
                    item.textContent = 'Code unavailable. Reload to check the claim status.';
                }
            };
        }
    } catch {
        root.textContent = 'Vouchers could not be loaded.';
    }
}
if ($('[data-voucher-list]')) loadVouchers($('[data-voucher-list]'));

function orderUrl(id) {
    return esc($('[data-order-route]').dataset.orderRoute.replace(/0$/, String(Number(id))));
}

async function loadOrders(){
 const root=$('[data-orders]');if(!root)return;
 if(!token()){root.innerHTML='<p>Sign in to view your orders.</p><a href="/account/login">Sign in</a>';return;}
 const orderLabels = JSON.parse(root.dataset.orderLabels || '{}');
 const displayStatus = code => {
     const entry = orderLabels[code];
     return entry?.label ? esc([entry.label, entry.description].filter(Boolean).join(' / ')) : esc(code);
 };
 const id=root.dataset.orderId;
 const filters=$('[data-order-search]');
 if(filters){
   filters.hidden=false;
   filters.onreset = () => setTimeout(() => page(), 0);
   filters.onsubmit=event=>{event.preventDefault();page();};
 }
 const date = value => {
    if (!value) return '';
    const timestamp = /^\d{4}-\d{2}-\d{2} /.test(value) ? value.replace(' ', 'T') + 'Z' : value;
    return esc(new Date(timestamp).toLocaleString('en-IN', {
    dateStyle:'medium', timeStyle:'short', timeZone:'Asia/Kolkata',
    })) + ' IST';
 };
 const orderProduct = (i, detail = false) => {
    const description = `${thumbnail(i)}<span><strong>${esc(i.product_name)}</strong> ${esc(i.variant_name || '')}</span>`;
    const product = i.product_url ? `<a class="order-product" href="${esc(i.product_url)}">${description}</a>` : `<div class="order-product">${description}</div>`;
    return `<div class="order-line">${product}${i.seller_offer_id ? `<form data-reorder="${Number(i.id)}" class="flex flex-wrap items-center gap-3">
<label>Qty <input class="w-20 rounded border p-2" name="quantity" type="number" min="1" max="1000" value="${detail ? Number(i.quantity) : 1}" required></label>
<button class="button button-secondary" type="submit">${$('#buy-again').innerHTML}</button>
<small>At current price</small><span role="status"></span></form>` : '<p>Original offer unavailable</p>'}</div>`;
 };
 const thumbnail = item => item.thumbnail_url ? `<img width="56" height="64" loading="lazy" alt="" src="${esc(item.thumbnail_url)}">` : '';
 const badges = order => `<span class="order-badge">Order · ${displayStatus(order.status)}</span>
    <span class="order-badge">Payment · ${esc(order.payment_status)}</span>`;
 function address(label,value){
   if(!value)return '';
   const parts=[value.recipient_name,value.address_line_1,value.address_line_2,value.landmark,value.city,value.state,value.state_code,value.postal_code,value.country_code,value.mobile];
   return `<p><strong>${label}</strong> ${parts.filter(Boolean).map(esc).join(', ')}</p>`;
 }
 let latest=0;
 async function page(n=1){
 const current=++latest;
 root.textContent='Loading orders…';
 try{
 const params=new URLSearchParams(filters?new FormData(filters):undefined);
 params.set('page',String(n));
 const data=await api(id?'/orders/'+encodeURIComponent(id):'/orders?'+params);
 if(current!==latest)return;
 if(id){
 const snapshot = data.pricing_snapshot || {};
 const download = $('#order-download').innerHTML;
 const totals = [
    ['Merchandise subtotal', data.subtotal], ['Discounts', data.discount_total],
    ['Shipping', data.shipping_total], ['GST included', data.included_gst],
    ['Additional GST', snapshot.exclusive_tax_total], ['Total GST', data.tax_total],
    ['Grand total', data.grand_total],
 ];
 root.innerHTML=`<header><h1>${esc(data.order_number)}</h1>${date(data.placed_at)} ${badges(data)}</header>
 <div class="grid gap-4 lg:grid-cols-2">
 <section class="shopping-panel"><h2>Customer and delivery</h2>
 <p>${esc(snapshot.email || data.guest_email || '')}</p>
 ${address("Shipping",data.shipping_address_snapshot)}${address("Billing",data.billing_address_snapshot)}
 ${snapshot.delivery_method ? '<p>Delivery method · '+esc(snapshot.delivery_method)+'</p>' : ''}
 <h3>Payment · ${esc(data.payment_method)}</h3>
 ${data.payment_intents.map(p => `<p>${esc(p.method || '')} · ${esc(p.status)} · ${money(p.amount)}
 ${p.captured_at ? 'Captured '+date(p.captured_at) : 'Attempt '+date(p.created_at)}
 ${esc(p.provider_payment_id || '')}</p>`).join('')}</section>
 <section class="shopping-panel"><h2>Recorded totals</h2>
 ${snapshot.coupon?.code ? 'Coupon '+esc(snapshot.coupon.code) : ''}
 <dl>${totals.filter(([,value])=>value!=null).map(([label,value])=>`<div class="flex justify-between border-b py-2"><dt>${label}</dt><dd>${money(value)}</dd></div>`).join('')}</dl></section></div>

${data.payment_status==='partially_refunded'?'<p role="status">Part of your payment has been refunded. See the amounts and credit notes below.</p>':data.payment_status==='refunded'?'<p role="status">Your full payment has been refunded.</p>':''}
${data.customer_notes?.length ? `<section><h3>Messages about your order</h3>${data.customer_notes.map(note => `<p class="wrap-anywhere"><time>${date(note.created_at)}</time> ${esc(note.body)}</p>`).join("")}</section>` : ""}
${data.histories?.some(h => h.to_status === 'confirmed') && !data.pricing_review_required ? '<button class="button" data-document>'+download+' Order summary PDF</button>' : ''}
${data.pricing_review_required ? '<p role="alert">Historical pricing needs review. Contact support.</p>' : ''}
${data.collection_due != null ? `<p><strong>COD due: ${money(data.collection_due)}</strong></p>` : ''}${(data.seller_orders||[]).map(s=>`<article class="shopping-panel"><h3>${esc(s.items[0]?.seller_name || "")} · ${esc(s.seller_order_number)} — ${esc(s.status)}</h3>
${data.histories?.some(h => h.to_status === 'confirmed') && !data.pricing_review_required ? `<button class="button" data-document data-group="${Number(s.id)}">${download} Seller invoice PDF</button>` : ''}
${(s.adjustments || []).filter(row => ['refunded','adjusted'].includes(row.status)).map(row => `<button class="button" data-document data-group="${Number(s.id)}" data-credit="${Number(row.id)}">${download} Credit note · ${money(row.amount)}</button>`).join('')}
${s.collection_due != null ? `<p>Group COD due: ${money(s.collection_due)}</p>` : ''}
${(s.adjustments || []).map(row => `<p>${esc(row.kind)} · ${esc(row.status)} · ${money(row.amount)}</p>${row.events.map(entry=>`<p>${date(entry.created_at)} · ${esc(entry.status)} · ${esc(entry.reason || "")}</p>`).join('')}`).join('')}
${s.can_cancel ? `<form data-cancel-group="${Number(s.id)}" class="flex flex-wrap gap-3 items-end">
<fieldset class="w-full"><legend>Units to cancel · enter zero to keep a line</legend>
${s.items.filter(item => item.remaining_quantity > 0).map(item => `<label class="block py-2">${esc(item.product_name)} ${esc(item.variant_name || '')}
<input class="w-24 rounded border p-2" type="number" min="0" data-cancel-item="${Number(item.id)}" max="${Number(item.remaining_quantity)}" value="${Number(item.remaining_quantity)}" required></label>`).join('')}
</fieldset><label>Reason for cancelling this seller’s items
<input class="block rounded border p-2" name="reason" required maxlength="500"></label>
<button type="submit" class="button">Request cancellation</button>
<span role="alert"></span></form>` : ''}${(s.items||[]).map(i=>`<div class="border-t pt-4">${orderProduct(i, true)}<div>
${i.seller_sku ? 'SKU '+esc(i.seller_sku) : ''}<p>${['discount','taxable_amount','cgst','sgst','utgst','igst'].filter(k=>i.tax_snapshot?.[k]!=null).map(k=>k.toUpperCase().replace('_',' ')+' '+money(i.tax_snapshot[k])).join(' · ')}</p></div></div><p>Unit price · ${money(i.unit_price)} × ${Number(i.quantity)} — ${money(i.line_total)}</p>
${i.replacement ? `<p class="break-words">${esc(i.replacement.label)} / ${Number(i.replacement.quantity)} units / ${date(i.replacement.updated_at)} ${esc(i.replacement.reference || '')}</p>` : ''}
${i.can_request_replacement ? `<form class="flex flex-wrap items-end gap-3" data-replacement-item="${Number(i.id)}">
<label>Replacement quantity<input class="w-20 rounded border p-2" type="number" name="quantity" required min="1" max="${Number(i.returnable_quantity)}" value="1"></label>
<button class="button">Request replacement</button><p>Simulation only. This will block returns for this item.</p><p role="alert"></p></form>` : ''}
${returnForm(i)}`).join('')}${(s.shipments||[]).map(t=>`<p>Parcel #${Number(t.id)} / ${esc(t.carrier_name)} · ${esc(t.tracking_number || 'Tracking pending')} · ${esc(t.status)} ${t.items?.length ? ' / Units '+t.items.reduce((sum,item)=>sum+Number(item.quantity),0) : ''}
${t.shipped_at?' / Dispatched '+date(t.shipped_at):''}${t.delivered_at?' / Delivered '+date(t.delivered_at):''} ${t.tracking_url?'<a class="underline" rel="noreferrer noopener" href="'+esc(t.tracking_url)+'">Track with courier</a>':''}</p>`).join('')}</article>`).join('')}<h3>Order history</h3>
${data.placed_at ? '<p>Placed · '+date(data.placed_at)+'</p>' : ''}
${data.payment_intents.filter(p=>p.captured_at).map(p=>'<p>Payment captured · '+date(p.captured_at)+'</p>').join('')}
${(data.histories||[]).sort((a,b)=>new Date(a.created_at)-new Date(b.created_at)).map(h=>`<p>${esc(data.seller_orders.find(group=>group.id===h.seller_order_id)?.seller_order_number || "")} ${esc(h.to_status)} · ${date(h.created_at)}</p>`).join('')}`;return;}
 root.innerHTML = data.data.map(order => {
    const items = order.seller_orders.flatMap(group => group.items);
    const count = items.reduce((sum, item) => sum + Number(item.quantity), 0);
    const url = orderUrl(order.id);
    return `<article class="shopping-panel order-row">
        <div><h3><a href="${url}">${esc(order.order_number)}</a></h3>${date(order.placed_at)}
        <p>${count} item${count===1?'':'s'} · ${order.seller_orders.length} seller${order.seller_orders.length===1?'':'s'}</p></div>
        <div>${items.map(item => orderProduct(item)).join('')}</div>
        <div>${badges(order)}</div>
        <div><strong>${money(order.grand_total)}</strong><a class="button button-primary" href="${url}">${$('#view-order').innerHTML}</a></div>
    </article>`;
 }).join('') || (params.get('q') || params.get('status') ? '<p>No matching orders. Try clearing your filters.</p>' : '<p>No orders yet.</p>');
 const nav=document.createElement('div');for(const [label,target] of [['Previous',n-1],['Next',n+1]]){if(target<1||target>Number(data.last_page))continue;const b=document.createElement('button');b.textContent=label;b.className='button';b.onclick=()=>page(target);nav.append(b);}root.append(nav);
 }catch(error){if(current===latest)root.textContent=error.message;}}
 await page();
}
loadCheckout({ api, token, esc, money, refreshCartCount }); loadCheckoutRules({ api, token }); loadOrders();

async function loadCancellations(page = 1) {
    const root = $('[data-cancellations]');
    if (!root) return;
    if (!token()) {
        root.innerHTML = '<a href="/account/login">Sign in to review requests</a>';
        return;
    }
    root.textContent = 'Loading requests…';
    try {
        const { admin, requests } = await api('/cancellations?page=' + page);
        if (!requests.data.length && page > 1) return loadCancellations(page - 1);
        root.innerHTML = requests.data.map(group => `
            <article class="shopping-panel min-w-0 break-words">
                <h2>${esc(group.seller_order_number)}</h2>
                <p>Adjustment: ${group.adjustment_amount == null ? 'Needs review' : money(group.adjustment_amount)}</p>
                <ul>${group.items.filter(item => group.requested_lines?.[item.id]).map(item => `<li>${Number(group.requested_lines[item.id].quantity)} × ${esc(item.product_name)} ${esc(item.variant_name || '')}</li>`).join('')}</ul>
                <p class="my-3">Customer reason: ${esc(group.reason)}</p>
                <form class="grid gap-3">
                    <label>Decision reason<input name="reason" required maxlength="500" class="block w-full rounded border p-2"></label>
                    <div class="flex flex-wrap gap-3">
                        <button type="submit" class="button" value="cancelled">Approve cancellation</button>
                        <button type="submit" class="button" value="declined">Decline and resume fulfilment</button>
                    </div>
                    <span role="alert"></span>
                </form>
            </article>`).join('') || '<p>No cancellation requests awaiting review.</p>';
        root.querySelectorAll('form').forEach((form, index) => {
            const group = requests.data[index];
            form.onsubmit = async event => {
                event.preventDefault();
                const status = event.submitter?.value;
                if (!status || form.dataset.busy) return;
                if (!confirm(status === 'cancelled' ? 'Cancel this seller order and restore stock?' : 'Resume fulfilment?')) return;
                const path = admin ? `/admin/seller-orders/${group.id}/cancellation`
                    : `/seller/accounts/${group.seller_account_id}/orders/${group.id}/status`;
                form.dataset.busy = '1';
                const message = form.querySelector('[role="alert"]');
                message.textContent = 'Saving decision…';
                try {
                    await api(path, { method: 'PATCH', body: JSON.stringify({ status, reason: form.elements.reason.value }) });
                    await loadCancellations(page);
                } catch (error) {
                    message.textContent = error.message;
                    delete form.dataset.busy;
                }
            };
        });
        for (const next of [page - 1, page + 1]) {
            if (next < 1 || next > requests.last_page) continue;
            const button = document.createElement('button');
            button.className = 'button';
            button.textContent = next < page ? 'Previous page' : 'Next page';
            button.onclick = () => loadCancellations(next);
            root.append(button);
        }
    } catch (error) {
        root.textContent = error.message;
    }
}
loadCancellations();

$('[data-orders]')?.addEventListener('submit', async event => {
    const form = event.target.closest('[data-return-item], [data-replacement-item]');
    if (!form) return;
    event.preventDefault();
    const button = form.querySelector('button');
    if (button.disabled) return;
    button.disabled = true;
    button.textContent = 'Submitting…';
    try {
        const action = form.dataset.replacementItem ? form.dataset.replacementItem + '/replacements' : form.dataset.returnItem + '/returns';
        await api('/order-items/' + action, { method: 'POST', body: new FormData(form) });
        location.reload();
    } catch (error) {
        form.querySelector('[role="alert"]').textContent = error.message;
        button.disabled = false;
        button.textContent = form.dataset.replacementItem ? 'Request replacement' : 'Request return';
    }
});

$('[data-orders]')?.addEventListener('change', event => {
    if (!event.target.matches('[name="reason_code"]')) return;
    const form = event.target.form;
    const required = event.target.selectedOptions[0]?.dataset.details === 'yes';
    form.elements.reason.required = required;
    form.querySelector('[data-detail-label]').textContent = required ? 'Details (required)' : 'Details (optional)';
});

function returnForm(item) {
    if (!item.returnable_quantity) return '';
    const reasons = Object.entries(JSON.parse($('[data-orders]').dataset.returnReasons || '{}'));
    const choices = reasons.map(([code, option]) => '<option value="' + esc(code) + '" data-details="' + (option.details ? 'yes' : 'no') + '">' + esc(option.label) + '</option>').join('');
    const reasonInput = reasons.length
        ? '<label>Reason<select name="reason_code" class="block w-full rounded border p-2" required><option value="">Choose a reason</option>' + choices + '</select></label><label><span data-detail-label>Details</span><textarea class="block w-full rounded border p-2" maxlength="450" name="reason"></textarea></label>'
        : '<label>Reason <textarea class="block w-full rounded border p-2" required maxlength="500" name="reason"></textarea></label>';
    return `<details class="my-3">
        <summary>Return items · eligible through ${esc(item.return_until)}</summary>
        <form data-return-item="${Number(item.id)}" class="grid gap-3 py-4">
            <label>Quantity <input class="w-20 rounded border p-2" name="quantity" type="number" min="1" max="${Number(item.returnable_quantity)}" value="1" required></label>
            ${reasonInput}
            <label>Optional photo · JPEG, PNG or WebP, up to 4 MB
                <input class="block max-w-full" type="file" name="evidence" accept="image/jpeg,image/png,image/webp"></label>
            <button type="submit" class="button">Request return</button><span role="alert"></span>
        </form>
    </details>`;
}

async function loadAdjustments(page = 1) {
    const root = $('[data-adjustments]');
    if (!root) return;
    if (!token()) {
        root.innerHTML = '<a href="/account/login">Sign in to review returns</a>';
        return;
    }
    root.textContent = 'Loading decisions…';
    try {
        const { admin, requests } = await api('/adjustments?page=' + page);
        const labels = JSON.parse(root.dataset.labels || '{}');
        const choices = {
            requested: {accepted:'Accept return',declined:'Decline return'},
            accepted: {received:'Confirm receipt'},
            received: {refund_pending:'Recommend refund',declined:'Reject after inspection'},
            refund_pending: admin ? {approved:'Approve refund',declined:'Decline refund'} : {},
            approved: admin ? {refunded:'Reconcile completed refund'} : {},
        };
        root.innerHTML = requests.data.map(row => {
            const actions = row.kind === 'cancel' && row.status === 'requested' ? {} : choices[row.status] || {};
            return `<article class="shopping-panel min-w-0 break-words">
                <h3>${esc(row.seller_order_number)} · ${esc(row.kind)} · ${money(row.amount_minor / 100)}</h3>
                ${row.kind === 'return' ? `<p>${esc(labels['return_' + row.status]?.label || row.status)} ${row.status === 'refunded' ? esc(labels.refund_completed.label) : ''}</p>` : ''}
                <ul>${row.lines.map(line => `<li>${Number(line.quantity)} × ${esc(line.name)}</li>`).join('')}</ul>
                <ol class="my-3">${row.history.map(entry => `<li>${esc(entry.created_at)} · ${esc(entry.status)} · ${esc(entry.reason)}</li>`).join('')}</ol>
                ${row.has_evidence ? '<button class="button" data-evidence>Download photo</button>' : ''}
                ${admin && !row.collected ? `<form class="grid gap-3 my-4" data-collection>
                    <strong>Record verified seller COD collection</strong>
                    <label>Amount collected <input class="block w-full border p-2" name="amount" required placeholder="0.00"></label>
                    <label>Collection reference <input class="block w-full border p-2" name="reference" required maxlength="100"></label>
                    <button class="button">Record collection</button></form>` : ''}
                ${row.can_submit_test_refund?'<button class="button" data-submit-refund>Submit Razorpay test refund</button>':''}
                ${row.submission?'<p>Test submission · '+esc(row.submission.status)+' '+esc(row.submission.provider_reference||'Review provider records')+'</p>':''}
                ${Object.keys(actions).length ? `<form class="grid gap-3">
                    <label>Reason or inspection findings <textarea class="block w-full border p-2" name="reason" maxlength="500" required></textarea></label>
                    ${row.status === 'received' ? '<label><input type="checkbox" name="restock"> Inspected and suitable for resale</label>' : ''}
                    ${row.status === 'approved' ? `<label>${row.prepaid ? 'Processed Razorpay refund ID' : 'Completed manual transfer reference'}<input class="block w-full border p-2" name="reference" maxlength="100" required></label>` : ''}
                    <div class="flex flex-wrap gap-3">${Object.entries(actions).map(([status,label])=>`<button class="button" value="${status}">${label}</button>`).join('')}</div>
                </form>` : ''}
                <p role="status"></p>
            </article>`;
        }).join('') || '<p>No returns or prepaid adjustments yet.</p>';
        root.querySelectorAll('article').forEach((article, index) => {
            const row = requests.data[index];
            const path = '/adjustments/' + row.id;
            const message = article.querySelector('[role="status"]');
            article.querySelector('[data-submit-refund]')?.addEventListener('click',async event=>{
                if(!confirm('Submit this approved amount in Razorpay Test Mode?'))return;
                event.currentTarget.disabled=true;
                try{await api(path+'/test-refund',{method:'POST'});await loadAdjustments(page);}
                catch(error){message.textContent=error.message+' Reload and check submission history before proceeding.';}
            });
            article.querySelector('[data-evidence]')?.addEventListener('click', async () => {
                try {
                    const response = await fetch(API + path + '/evidence', { headers: { Authorization: 'Bearer ' + token(), Accept: 'application/json' } });
                    if (!response.ok) throw new Error('Cannot access evidence.');
                    const link = document.createElement('a');
                    link.href = URL.createObjectURL(await response.blob());
                    link.download = 'return-photo-' + row.id;
                    link.click();
                    setTimeout(() => URL.revokeObjectURL(link.href), 30000);
                } catch (error) { message.textContent = error.message; }
            });
            article.querySelectorAll('form').forEach(form => {
                form.onsubmit = async event => {
                    event.preventDefault();
                    if (!event.submitter || article.dataset.busy || !confirm(event.submitter.textContent + '?')) return;
                    article.dataset.busy = '1';
                    message.textContent = 'Saving…';
                    const data = Object.fromEntries(new FormData(form));
                    const collection = form.hasAttribute('data-collection');
                    if (!collection) {
                        data.status = event.submitter.value;
                        data.restock = Boolean(data.restock);
                    }
                    try {
                        await api(collection ? '/admin/seller-orders/' + row.seller_order_id + '/collection' : path,
                            { method: collection ? 'POST' : 'PATCH', body: JSON.stringify(data) });
                        await loadAdjustments(page);
                    } catch (error) {
                        message.textContent = error.message;
                        delete article.dataset.busy;
                    }
                };
            });
        });
        for (const n of [page - 1, page + 1]) {
            if (n < 1 || n > requests.last_page) continue;
            const button = document.createElement('button');
            button.className = 'button';
            button.textContent = n < page ? 'Previous returns' : 'More returns';
            button.onclick = () => loadAdjustments(n);
            root.append(button);
        }
    } catch (error) { root.textContent = error.message; }
}
loadAdjustments();

async function loadInbox(page = 1) {
    const root = $('[data-notice-center]');
    if (!root) return;
    const inbox = root.querySelector('[data-inbox]');
    const form = root.querySelector('form');
    if (!token()) {
        inbox.innerHTML = '<a href="/account/login">Sign in to see your notifications</a>';
        return;
    }
    inbox.textContent = 'Loading messages…';
    try {
        const {items, unread_count, preferences, deliveries} = await api('/notifications?page=' + page);
        form.hidden = false;
        for (const [name, value] of Object.entries(preferences)) form.elements[name].checked = value;
        const unsubscribe = form.querySelector('[data-unsubscribe]');
        unsubscribe.onclick = async () => {
            const save = form.querySelector('[type="submit"]');
            const message = form.querySelector('[role="status"]');
            save.disabled = unsubscribe.disabled = true;
            message.textContent = 'Unsubscribing...';
            try {
                await api('/notifications/unsubscribe', {method:'PATCH'});
                form.elements.marketing.checked = false;
                message.textContent = 'Marketing disabled';
            } catch (error) { message.textContent = error.message; }
            finally { save.disabled = unsubscribe.disabled = false; }
        };
        form.onsubmit = async event => {
            event.preventDefault();
            const button = form.querySelector('button');
            const message = form.querySelector('[role="status"]');
            button.disabled = unsubscribe.disabled = true;
            message.textContent = 'Saving…';
            try {
                const body = Object.fromEntries(Object.keys(preferences).map(key => [key,form.elements[key].checked]));
                await api('/notifications/preferences', {method:'PUT', body:JSON.stringify(body)});
                message.textContent = 'Saved';
            } catch (error) { message.textContent = error.message; }
            finally { button.disabled = unsubscribe.disabled = false; }
        };
        inbox.innerHTML = `<h2>Inbox · ${Number(unread_count)} unread</h2>
            ${unread_count ? '<button class="button" data-read="read-all">Mark all read</button>' : ''}
            ${items.data.map(item=>`<article class="shopping-panel my-3 break-words"><small>${esc(item.created_at)}</small>
            <p>${esc(item.data.message || item.data.event || 'Account update')}</p>
            ${item.read_at ? 'Read' : `<button class="button" data-read="${esc(item.id)}/read">Mark read</button>`}</article>`).join('') || '<p>No messages yet.</p>'}
            ${page > 1 ? '<button class="button" data-step="-1">Previous</button>' : ''}
            ${page < items.last_page ? '<button class="button" data-step="1">Next</button>' : ''}
            <details class="my-4"><summary>Recent delivery history</summary>
            ${deliveries.map(d=>`<p class="py-2 break-words">${esc(d.created_at)} · ${esc(d.channel)} · ${esc(d.status)} · ${esc(d.message)}</p>`).join('') || '<p>No delivery attempts.</p>'}</details>`;
        inbox.onclick = async event => {
            const button = event.target.closest('button');
            if (!button) return;
            button.disabled = true;
            try {
                if (button.dataset.read) await api('/notifications/' + button.dataset.read,{method:'PATCH'});
                await loadInbox(page + Number(button.dataset.step || 0));
            } catch (error) { button.disabled = false; showToast(error.message,'error'); }
        };
    } catch (error) { inbox.textContent = error.message; }
}
loadInbox();

async function loadReview() {
    const root = $('[data-review-product]');
    if (!root || !token()) return;
    const path = '/products/' + root.dataset.reviewProduct + '/review';
    root.textContent = 'Checking purchase…';
    try {
        const { eligible, review } = await api(path);
        if (!eligible) {
            root.textContent = 'You can review this item after delivery.';
            return;
        }
        root.innerHTML = `<form class="shopping-panel grid gap-3">
            <p>${review ? esc(review.status) + ' ' + esc(review.reason || '') : 'How was this product?'}</p>
            <label>Rating <select name="rating" required><option value="">Choose</option>
            ${[5,4,3,2,1].map(rating => `<option value="${rating}">${rating} / 5</option>`).join('')}</select></label>
            <label>Review <textarea name="body" required maxlength="2000" class="block w-full border rounded p-3"></textarea></label>
            <button class="button">${review ? 'Update review' : 'Submit for moderation'}</button>
            <div role="status"></div></form>`;
        const form = root.querySelector('form');
        form.elements.rating.value = review?.rating || '';
        form.elements.body.value = review?.body || '';
        form.onsubmit = async event => {
            event.preventDefault();
            form.querySelector('button').disabled = true;
            try {
                await api(path, {method:review ? 'PUT':'POST', body:JSON.stringify(Object.fromEntries(new FormData(form)))});
                location.reload();
            } catch (error) {
                form.querySelector('[role="status"]').textContent = error.message;
                form.querySelector('button').disabled = false;
            }
        };
    } catch (error) { root.textContent = error.message; }
}

async function loadModeration(page = 1) {
    const root = $('[data-moderation]');
    if (!root) return;
    try {
        const pending = await api('/admin/reviews?page=' + page);
        if (!pending.data.length && page > 1) return loadModeration(page - 1);
        root.innerHTML = pending.data.map(row => `<form class="shopping-panel grid gap-3 break-words">
            <h2>${esc(row.name)} · ${Number(row.rating)}/5</h2><p>${esc(row.body)}</p>
            <label>Reason for rejection<input name="reason" class="block w-full border rounded p-2" maxlength="500"></label>
            <div><button class="button" value="approved">Publish</button> <button class="button" value="rejected">Reject</button></div>
            <span role="status"></span></form>`).join('') || '<p>No pending reviews.</p>';
        root.querySelectorAll('form').forEach((form,index) => {
            form.onsubmit = async event => {
                event.preventDefault();
                if (!event.submitter || form.dataset.busy) return;
                form.dataset.busy = '1';
                try {
                    await api('/admin/reviews/' + pending.data[index].id, {method:'PATCH', body:JSON.stringify({status:event.submitter.value,reason:form.elements.reason.value})});
                    await loadModeration(page);
                } catch (error) {
                    form.querySelector('[role="status"]').textContent = error.message;
                    delete form.dataset.busy;
                }
            };
        });
        for (const n of [page-1,page+1]) {
            if (n < 1 || n > pending.last_page) continue;
            const button = document.createElement('button');
            button.className = 'button';
            button.textContent = n < page ? 'Previous' : 'Next';
            button.onclick = () => loadModeration(n);
            root.append(button);
        }
    } catch (error) { root.textContent = error.message; }
}
loadReview();
loadModeration();

let recentUpdate = Promise.resolve();
const viewed = $('[data-review-product]');
if (viewed) {
    recentUpdate = api('/cart/lists/' + viewed.dataset.reviewProduct, {method:'POST', body:JSON.stringify({kind:'recent'})})
        .catch(() => showToast('Recent view could not be saved.', 'error'));
}
document.querySelectorAll('[data-compare]').forEach(button => button.onclick = async () => {
    button.disabled = true;
    try {
        await recentUpdate;
        await api('/cart/lists/' + button.dataset.compare, {method:'POST', body:JSON.stringify({kind:'compare'})});
        location.href = '/lists';
    } catch (error) { button.disabled = false; showToast(error.message, 'error'); }
});

async function loadLists() {
    const root = $('[data-lists]');
    if (!root) return;
    try {
        const entries = await api('/cart/lists');
        const remove = item => `<button class="text-button" data-remove="${item.kind}/${Number(item.id)}">Remove</button>`;
        const title = item => item.url ? `<a class="font-semibold underline" href="${esc(item.url)}">${esc(item.name)}</a>` : 'Unavailable product';
        const stock = item => item.available ? 'Available' : 'Unavailable';
        const price = item => item.price != null ? money(item.price) : '—';
        const compare = entries.filter(item => item.kind === 'compare');
        const specs = {
            Product:title, Image:item => productVisual(item, 'wish-photo'), Brand:item => esc(item.brand || '—'), 'From':price, Stock:stock,
            Specifications:item => esc(item.description || '—'),
            Variants:item => item.variants.map(v => `<p>${esc(v.name)} ${Object.entries(v.attributes || {}).map(([key,val]) => esc(key) + ': ' + esc(typeof val === 'object' ? JSON.stringify(val) : val)).join(' · ')}</p>`).join(''),
            Actions:remove,
        };
        root.innerHTML = `<h2 class="mt-6">Comparison</h2>` + (compare.length ?
            `<div class="overflow-x-auto" tabindex="0"><table class="w-full text-left"><tbody>
            ${Object.entries(specs).map(([label,render])=>`<tr class="border-b"><th scope="row" class="p-3">${label}</th>
            ${compare.map(item=>`<td class="min-w-48 max-w-80 break-words p-3 align-top">${render(item)}</td>`).join('')}</tr>`).join('')}
            </tbody></table></div>` : '<p>Add products from the catalogue to compare them.</p><a class="button button-secondary" href="/products">Browse products</a>');
        for (const [kind,label] of [['saved','Saved for later'],['recent','Recently viewed']]) {
            const items = entries.filter(item => item.kind === kind);
            root.insertAdjacentHTML('beforeend',`<h2 class="mt-6">${label}</h2>
                ${kind === 'recent' && items.length ? '<button class="text-button" data-remove="recent">Clear history</button>' : ''}
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">${items.map(item=>`
                <article class="shopping-panel min-w-0 break-words">${title(item)}
                <p>${price(item)} · ${stock(item)}</p>
                ${kind === 'saved' ? `<button class="button" data-restore="${Number(item.id)}" ${item.available ? '' : 'disabled'}>Restore ${Number(item.quantity)} to bag</button>` : ''}
                ${remove(item)}</article>`).join('') || '<p>No products yet.</p>'}</div>`);
        }
        root.onclick = async event => {
            const button = event.target.closest('button');
            if (!button) return;
            button.disabled = true;
            try {
                if (button.dataset.restore) {
                    await api('/cart/saved/' + button.dataset.restore + '/restore', {method:'POST'});
                    await refreshCartCount();
                } else {
                    await api('/cart/lists/' + button.dataset.remove, {method:'DELETE'});
                }
                await loadLists();
            } catch (error) { showToast(error.message,'error'); button.disabled = false; }
        };
    } catch (error) { root.textContent = error.message; }
}
loadLists();

if ($('[data-portal]')) {
    import('./seller-portal').then(({sellerPortal})=>sellerPortal({api,esc,money,token,tokenKey,API}))
        .catch(()=>{ $('[data-portal-status]').textContent='Unable to load seller tools. Reload to retry.'; });
}

const auditForm = $('[data-audit]');
async function loadAudit(page = 1) {
    if (!auditForm) return;
    const root = $('[data-audit-results]');
    const query = new URLSearchParams(new FormData(auditForm));
    query.set('page',page);
    root.textContent = 'Loading audit…';
    try {
        const rows = await api('/admin/audits?' + query);
        root.innerHTML = rows.data.length ? `<table class="w-full text-left"><thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Entities</th><th>Result</th></tr></thead><tbody>
            ${rows.data.map(row=>`<tr class="border-b"><td class="p-2">${esc(row.created_at)}</td><td>${esc(row.actor_id || 'System')}</td>
            <td>${esc(row.method)} ${esc(row.action)}</td><td class="p-2">${esc(row.entities)}</td><td>${esc(row.response_status)} ${esc(row.transition || '')}</td></tr>`).join('')}
            </tbody></table>` : '<p>No matching events.</p>';
        for (const n of [page-1,page+1]) {
            if (n < 1 || n > rows.last_page) continue;
            const button = document.createElement('button');
            button.className = 'button';
            button.textContent = n < page ? 'Previous' : 'Next';
            button.onclick = () => loadAudit(n);
            root.append(button);
        }
    } catch (error) { root.textContent = error.message; }
}
auditForm?.addEventListener('submit', event => {event.preventDefault(); loadAudit();});
loadAudit();

async function productQueue(page=1) {
    const root=$('[data-product-queue]');
    if(!root) return;
    root.setAttribute('aria-busy','true');
    try {
        const pending=await api('/admin/products?status=pending_review&page='+page);
        if(!pending.data.length && page>1) return productQueue(page-1);
        root.innerHTML=pending.data.map(item=>`<form class="shopping-panel grid gap-3 min-w-0 break-words">
            <h3>${esc(item.name)} · ${esc(item.category?.name||'')}</h3>
            <p>${esc(item.brand?.name||'')} ${esc(item.description||'')}</p>
            ${item.variants.map(row=>'<p>'+esc(row.name)+' '+esc(JSON.stringify(row.attribute_values||{}))+'</p>').join('')}
            <div class="flex flex-wrap gap-2">${item.media.map(m=>'<img class="w-32 object-contain" data-image="'+Number(m.id)+'" alt="'+esc(m.alt_text||item.name)+'">').join('')}</div>
            <label>Reason for rejection<input name="reason" class="block w-full border rounded p-2" maxlength="2000"></label>
            <div><button class="button" value="approve">Approve product</button> <button class="button" value="reject">Reject product</button></div>
            <span role="status"></span></form>`).join('') || '<p>No products waiting for review.</p>';
        root.querySelectorAll('form').forEach((form,i)=>{
            const path='/admin/products/'+pending.data[i].id;
            for(const img of form.querySelectorAll('[data-image]')) {
                fetch(API+path+'/images/'+img.dataset.image,{headers:{Authorization:'Bearer '+token()}})
                    .then(response=>{if(!response.ok) throw new Error(); return response.blob();})
                    .then(blob=>{
                        const url=URL.createObjectURL(blob);
                        img.onload=img.onerror=()=>URL.revokeObjectURL(url);
                        img.src=url;
                    }).catch(()=>{img.alt='Photo unavailable';});
            }
            form.onsubmit=async event=>{
                event.preventDefault();
                if(!event.submitter||form.dataset.busy)return;
                form.dataset.busy='1';
                try {
                    await api(path+'/'+event.submitter.value,{method:'POST',body:JSON.stringify({reason:form.elements.reason.value})});
                    await productQueue(page);
                } catch(error) {
                    form.querySelector('[role=status]').textContent=error.message;
                    delete form.dataset.busy;
                }
            };
        });
        for(const n of [page-1,page+1]){
            if(n<1||n>pending.last_page)continue;
            const button=document.createElement('button');
            button.className='button';
            button.textContent=n<page?'Previous products':'Next products';
            button.onclick=()=>productQueue(n);
            root.append(button);
        }
    } catch(error) {root.textContent=error.message;}
    finally {root.removeAttribute('aria-busy');}
}
productQueue();

async function supportTickets() {
    const root = $('[data-support]');
    if (!root) return;
    const feedback = $('[data-feedback]', root);
    if (!token()) {
        feedback.innerHTML = '<a href="/account/login">Sign in to contact support</a>';
        return;
    }
    const create = $('[data-new-ticket]', root);
    const list = $('[data-ticket-list]', root);
    const thread = $('[data-thread]', root);
    const reply = $('form', thread);
    let busy = false;
    async function run(task) {
        if (busy) return;
        busy = true;
        feedback.textContent = 'Please wait…';
        root.setAttribute('aria-busy', 'true');
        try {
            await task();
            feedback.textContent = '';
        } catch (error) {
            feedback.textContent = error.message;
        } finally {
            busy = false;
            root.removeAttribute('aria-busy');
        }
    }
    function action(container, label, task) {
        const button = document.createElement('button');
        button.className = 'button button-secondary';
        button.textContent = label;
        button.onclick = () => run(task);
        container.append(button);
    }
    function pages(container, data, load) {
        if (data.current_page > 1) action(container, 'Previous', () => load(data.current_page - 1));
        if (data.current_page < data.last_page) action(container, 'Next', () => load(data.current_page + 1));
    }
    async function openTicket(ticket, page = 1) {
        const messages = await api('/support/' + ticket.id + '?page=' + page);
        const container = $('[data-messages]', thread);
        const heading = $('h2', thread);
        heading.textContent = '#' + ticket.id + ' · ' + ticket.subject;
        thread.hidden = false;
        heading.focus();
        container.replaceChildren();
        for (const message of messages.data) {
            const row = document.createElement('p');
            row.style.overflowWrap = 'anywhere';
            row.textContent = message.created_at + ' · ' + message.kind + ' · ' + message.body;
            container.append(row);
        }
        pages(container, messages, n => openTicket(ticket, n));
        reply.hidden = page !== 1;
        reply.reset();
        $('button', reply).textContent = ticket.status === 'resolved' ? 'Reopen and reply' : 'Reply';
        reply.onsubmit = event => {
            event.preventDefault();
            run(async () => {
                await api('/support/' + ticket.id, {method:'POST', body:JSON.stringify({body:reply.elements.body.value,last_message:messages.data[0].id})});
                reply.reset();
                await load();
                await openTicket({...ticket, status:'open'});
            });
        };
    }
    async function load(page = 1) {
        const {tickets, categories} = await api('/support?page=' + page);
        if (create.hidden) {
            create.elements.category.replaceChildren(...categories.map(value => new Option(value, value)));
            create.hidden = false;
        }
        list.replaceChildren();
        if (!tickets.data.length) list.textContent = 'No tickets yet.';
        for (const ticket of tickets.data) {
            const row = document.createElement('p');
            row.style.overflowWrap = 'anywhere';
            row.textContent = '#' + ticket.id + ' · ' + ticket.subject + ' · ' + ticket.status + ' ';
            action(row, 'View messages', () => openTicket(ticket));
            list.append(row);
        }
        pages(list, tickets, load);
    }
    create.onsubmit = event => {
        event.preventDefault();
        run(async () => {
            const fields = Object.fromEntries(new FormData(create));
            const ticket = await api('/support', {method:'POST',body:JSON.stringify(fields)});
            create.reset();
            await load();
            await openTicket({...ticket,subject:fields.subject,status:'open'});
        });
    };
    await run(load);
}
supportTickets();