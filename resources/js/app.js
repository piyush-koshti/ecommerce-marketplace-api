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
        throw new Error(message);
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
        document.querySelectorAll('[data-cart-count]').forEach(el => el.textContent = count);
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
        if (message) message.textContent = error.message;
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
        const profile = await api('/customer/profile').catch(() => null);
        root.innerHTML = `<div class="account-overview"><div><p class="eyebrow">SIGNED IN</p><h2>${esc(user?.name || 'Customer')}</h2><p>${esc(user?.email || '')}</p><p>${esc(user?.mobile || '')}</p></div><div class="account-actions"><a class="button button-secondary" href="/account/verify-email">Verify email</a><a class="button button-secondary" href="/account/verify-otp">Verify with OTP</a><a class="button button-secondary" href="/wishlist">My wishlist</a><a class="button button-secondary" href="/cart">My bag</a><button class="button button-primary" data-logout>Sign out</button></div></div>`;
        $('[data-logout]', root)?.addEventListener('click', async () => {
            try { await api('/auth/logout', {method:'POST'}); } catch {}
            sessionStorage.removeItem(tokenKey); window.location.href='/';
        });
    } catch (error) { sessionStorage.removeItem(tokenKey); root.innerHTML = `<div class="empty-state"><h2>Your session has expired</h2><a class="button button-primary" href="/account/login">Sign in again</a></div>`; }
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
        }).join('')}</div><div class="cart-summary"><strong>Items subtotal (offer prices)</strong><strong>${money(items.reduce((sum,item)=>sum + Number(item.offer?.price || 0)*Number(item.quantity || 0),0))}</strong><p class="fine-print">Shipping, tax and final payable total are calculated by the server during checkout.</p><a class="button button-primary" href="/account/login">Continue to checkout</a></div>`;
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
refreshCartCount();
loadCartPage();
loadWishlistPage();
