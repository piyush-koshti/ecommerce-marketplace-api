const $ = (selector, root) => root.querySelector(selector);

const errorMessage = error => Object.values(error.fields || {}).flat().join(' ') || error.message;

export async function loadCheckout({ api, token, esc, money, refreshCartCount }) {
    const root = document.querySelector('[data-checkout]');
    if (!root) return;

    const form = $('[data-quote-form]', root);
    const result = $('[data-quote-result]', root);
    const template = $('[data-checkout-address]', root);
    const shipping = $('[data-address="shipping"]', form);
    const billing = $('[data-address="billing"]', form);
    const savedShipping = $('[data-saved-address]', form);
    const savedBilling = $('[data-saved-billing]', form);
    const shippingSelect = form.elements.address_id;
    const billingSelect = form.elements.billing_address_id;
    const same = form.elements.same_billing;
    const email = form.elements.email;
    const submit = $('button[type=submit]', form);
    const steps = $('[data-steps]', root);
    const remove = $('[data-remove-coupon]', form);
    const coupon = form.elements.coupon_code;
    const progress = [...steps.querySelectorAll('button')];

    function markStep(index) {
        steps.hidden = false;
        progress.forEach((button, i) => {
            button.disabled = i >= index;
            if (i === index) button.setAttribute('aria-current', 'step');
            else button.removeAttribute('aria-current');
        });
    }

    let lastQuote;

    function recoverQuote(message) {
        window.clearTimeout(expires);
        formVersion++;
        form.hidden = true;
        markStep(1);
        progress[0].onclick = editAddress;
        result.replaceChildren();
        const notice = document.createElement('p');
        notice.setAttribute('role', 'alert');
        notice.textContent = message;
        const retry = document.createElement('button');
        retry.type = 'button';
        retry.className = 'button button-primary';
        retry.dataset.retryQuote = '';
        retry.textContent = 'Refresh delivery and prices';
        retry.onclick = refreshQuote;
        const edit = document.createElement('button');
        edit.type = 'button';
        edit.dataset.editAddress = '';
        edit.textContent = 'Edit address or coupon';
        edit.onclick = editAddress;
        result.append(notice, retry, edit);
        retry.focus();
    }

    function refreshQuote() {
        if (submit.disabled) return;
        form.requestSubmit();
    }

    function editAddress() {
        window.clearTimeout(expires);
        formVersion++;
        result.replaceChildren();
        form.hidden = false;
        markStep(0);
        form.querySelector('input:enabled:not([hidden]), select:enabled')?.focus();
        steps.scrollIntoView({ block: 'nearest' });
    }

    function couponState() {
        remove.hidden = !coupon.value.trim();
        submit.textContent = remove.hidden ? 'Continue to delivery' : 'Apply coupon and continue';
    }
    let expires;
    let formVersion = 0;

    function syncAddresses() {
        savedBilling.hidden = savedShipping.hidden || same.checked;
        billingSelect.disabled = savedBilling.hidden;
        shipping.hidden = shipping.disabled = Boolean(shippingSelect.value);
        billing.hidden = billing.disabled = same.checked || Boolean(billingSelect.value);
    }

    const paymentKey = 'marketplace_pending_razorpay';
    let checkoutScript;

    function openRazorpay() {
        if (window.Razorpay) return Promise.resolve();
        checkoutScript ??= new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://checkout.razorpay.com/v1/checkout.js';
            script.onload = resolve;
            script.onerror = () => {
                script.remove();
                checkoutScript = undefined;
                reject(new Error('Razorpay Checkout could not load. Try again.'));
            };
            document.head.append(script);
        });
        return checkoutScript;
    }

    function showReceipt(order, message, destination) {
        const dialog = document.querySelector('[data-order-success]');
        if (!dialog?.showModal) return;
        const details = $('[data-order-details]', dialog);
        if (token() && order.id) {
            details.href = details.href.replace('ORDER_NUMBER', encodeURIComponent(order.id));
            details.hidden = false;
        }
        const address = destination || order.shipping_address_snapshot;
        if (address?.city) {
            const delivery = $('[data-receipt-shipping]', dialog);
            delivery.textContent = 'Deliver to ' + [address.city, address.state, address.postal_code].filter(Boolean).join(', ');
            delivery.hidden = false;
        }
        const date = new Date(order.placed_at).toLocaleDateString('en-IN', { dateStyle: 'long', timeZone: 'Asia/Kolkata' });
        $('[data-receipt-payment]', dialog).textContent = order.payment_method === 'cod' ? 'Payment due on delivery' : 'Payment successful';
        const methods = { cod: 'Cash on delivery', upi: 'UPI', emi: 'EMI', netbanking: 'Netbanking', paylater: 'Pay later' };
        $('[data-receipt-details]', dialog).innerHTML = [
            ['Order number', order.order_number], ['Order date', date],
            ['Payment method', methods[order.payment_method] || order.payment_method],
            ['Payment status', order.payment_status], ['Order status', order.status],
        ].map(([label, value]) => '<div><dt class="text-slate-500">' + label +
            '</dt><dd class="font-semibold capitalize">' + esc(value) + '</dd></div>').join('');
        $('[data-receipt-items]', dialog).innerHTML = order.items.map(item =>
            '<li class="flex items-center gap-4 py-4">' +
            '<div class="relative grid size-16 shrink-0 place-items-center overflow-hidden rounded-xl bg-slate-100 text-xl" aria-hidden="true">' +
            esc(item.product_name.slice(0, 1)) +
            (item.image_url ? '<img class="absolute size-full bg-white object-contain" alt="" src="' + esc(item.image_url) + '">' : '') +
            '</div><div class="min-w-0 wrap-anywhere"><strong>' + esc(item.product_name) +
            '</strong><p class="text-slate-600">' + esc(item.variant_name) + ' · Sold by ' + esc(item.seller_name) +
            '</p><p>Qty ' + Number(item.quantity) + ' × ' + money(item.unit_price) + '</p></div></li>'
        ).join('');
        dialog.querySelectorAll('img').forEach(image => image.addEventListener('error', () => image.remove()));
        $('[data-receipt-totals]', dialog).innerHTML = [
            ['Subtotal', order.subtotal], ['Discount', -Number(order.discount_total) || 0],
            ['Shipping', order.shipping_total], ['GST', order.tax_total], ['Grand total', order.grand_total],
        ].map(([label, value]) => '<div class="flex justify-between gap-2 last:border-t last:border-slate-200 last:pt-3 last:text-lg last:font-bold"><dt>' +
            label + '</dt><dd>' + money(value) + '</dd></div>').join('');
        message.tabIndex = -1;
        dialog.addEventListener('close', () => message.focus({ preventScroll: true }), { once: true });
        dialog.showModal();
    }

    function renderPayment(id, initial, notice) {
        steps.hidden = true;
        let confirmed = false;
        const path = '/checkout/' + encodeURIComponent(id);
        window.clearTimeout(expires);
        form.hidden = true;
        result.innerHTML = '<h2>Razorpay Test Mode</h2><p data-payment-status role="status"></p><div class="checkout-payment-actions"><button type="button" class="button button-primary" data-retry-payment hidden>Retry payment</button><button type="button" class="button" data-check-payment>Check payment status</button><a href="/cart" class="button" data-return-to-cart hidden>Return to cart</a></div>';
        const message = $('[data-payment-status]', result);
        const retry = $('[data-retry-payment]', result);
        const check = $('[data-check-payment]', result);
        const returnToCart = $('[data-return-to-cart]', result);
        const reconcile = () => api(path + '/payment/reconcile', { method: 'POST' });
        returnToCart.addEventListener('click', () => {
            if (sessionStorage.getItem(paymentKey) === id) sessionStorage.removeItem(paymentKey);
        });

        function show(payment, detail) {
            if (confirmed) return;
            retry.hidden = !payment?.checkout;
            check.hidden = Boolean(payment?.order_number);
            returnToCart.hidden = !payment?.order_number && payment?.status !== 'expired';
            if (payment?.order_number && sessionStorage.getItem(paymentKey) === id) {
                sessionStorage.removeItem(paymentKey);
            }
            const status = {
                created: 'Waiting for Razorpay to confirm the payment order.',
                pending: 'Payment is pending.',
                authorized: 'Payment authorized. Waiting for capture.',
                captured: 'Payment captured. Waiting for order confirmation.',
                failed: 'Payment failed. You can retry while the quote is valid.',
                expired: 'The payment window expired. Check status if you completed a payment.',
                refunded: 'Payment refunded.',
                partially_refunded: 'Payment partially refunded.',
            };
            message.textContent = payment?.order_number && !['refunded', 'partially_refunded'].includes(payment.status)
                ? 'Payment successful. Order ' + payment.order_number + ' confirmed.'
                : detail || status[payment?.status] || 'Check payment status to continue.';
            const order = payment?.confirmation;
            if (payment?.status === 'captured' && order?.payment_status === 'paid' &&
                order.status === 'confirmed' && order.order_number === payment.order_number) {
                confirmed = true;
                refreshCartCount();
                showReceipt(order, message);
            }
        }

        async function run(action) {
            retry.disabled = check.disabled = true;
            result.setAttribute('aria-busy', 'true');
            message.textContent = 'Checking payment…';
            try {
                return await action();
            } catch (error) {
                show(null, errorMessage(error));
            } finally {
                retry.disabled = check.disabled = false;
                result.removeAttribute('aria-busy');
            }
        }

        function launch(payment) {
            if (confirmed) return;
            return run(async () => {
                if (!payment?.checkout) {
                    show(payment);
                    return;
                }
                await openRazorpay();
                await new Promise((resolve, reject) => {
                    let verifying = false;
                    const modal = new window.Razorpay({
                        ...payment.checkout,
                        name: 'Marketplace',
                        description: 'Test Mode payment',
                        handler: async response => {
                            verifying = true;
                            message.textContent = 'Verifying payment…';
                            try {
                                show(await api(path + '/payment/verify', { method: 'POST', body: JSON.stringify(response) }));
                                resolve();
                            } catch (error) {
                                reject(error);
                            }
                        },
                        modal: {
                            ondismiss: () => {
                                if (verifying) return;
                                if (!message.textContent.startsWith('Payment failed')) show(payment, 'Payment window closed. Check status or retry.');
                                resolve();
                            },
                        },
                    });
                    modal.on('payment.failed', () => {
                        show(payment, 'Payment failed. Retry in Razorpay Checkout or close it to check status.');
                    });
                    modal.open();
                });
            });
        }

        check.addEventListener('click', () => run(async () => show(await reconcile())));
        retry.addEventListener('click', () => run(async () => {
            const payment = await reconcile();
            await launch(payment);
        }));
        show(initial, notice);
        return { launch, refresh: () => run(async () => show(await reconcile())) };
    }

    function clearFieldErrors() {
        for (const field of form.querySelectorAll('[aria-invalid]')) {
            field.removeAttribute('aria-invalid');
            field.removeAttribute('aria-describedby');
        }
        form.querySelectorAll('[data-quote-error]').forEach(error => error.remove());
    }

    function showFieldErrors(fields) {
        for (const [path, messages] of Object.entries(fields || {})) {
            const [group, key] = path.split('.');
            const scope = group === 'billing' ? billing : group === 'shipping' ? shipping : form;
            const input = scope.elements.namedItem(key || group);
            if (!(input instanceof HTMLElement) || input.matches(':disabled')) continue;
            const error = document.createElement('small');
            error.dataset.quoteError = '';
            error.id = 'quote-error-' + path;
            error.textContent = [messages].flat().join(' ');
            input.setAttribute('aria-invalid', 'true');
            input.setAttribute('aria-describedby', error.id);
            input.after(error);
        }
    }

    function renderQuote(quote) {
        const deadline = Date.parse(quote.expires_at);
        function isCurrent() {
            if (Number.isFinite(deadline) && Date.now() < deadline) return true;
            recoverQuote('Your quote expired. Refresh to check current prices, availability and shipping before you pay.');
            return false;
        }
        if (!isCurrent()) return;
        const previous = lastQuote;
        lastQuote = quote;
        const snapshot = quote.pricing_snapshot;
        const pending = snapshot.rules_pending.map(esc);
        const canPlace = !pending.length && quote.payment_methods.includes('cod');
        const canPay = !pending.length && quote.payment_methods.includes('online');
        const sellers = new Map();
        const sellerByOffer = new Map(snapshot.lines.map(line => [Number(line.offer_id), line.seller_account_id]));
        for (const item of quote.items) {
            const sellerId = sellerByOffer.get(Number(item.seller_offer_id));
            if (!sellers.has(sellerId)) sellers.set(sellerId, []);
            sellers.get(sellerId).push(item);
        }
        const formatAddress = address => [address.recipient_name, address.address_line_1, address.address_line_2, address.city, address.state, address.postal_code].filter(Boolean).map(esc).join(', ');
        result.innerHTML = [
            '<div class="shipment-list"><h2 tabindex="-1"></h2>',
            '<button type="button" data-edit-address>Edit address or coupon</button>',
            '<p><strong>Shipping</strong> · ' + formatAddress(snapshot.shipping_address) + '</p>',
            '<p data-billing-review><strong>Billing</strong> · ' + formatAddress(snapshot.billing_address) + '</p>',
            ...Array.from(sellers, ([seller, items]) => '<section><h3>' + esc(items[0].seller_name) + '</h3>' +
                '<p>Shipping &middot; ' + (pending.includes('shipping') || snapshot.deliveries[seller]?.charge == null ? 'Pending' : money(snapshot.deliveries[seller].charge)) + '</p>' +
                items.map(item => '<p class="checkout-product">' +
                    (item.image_url ? '<img width="56" height="56" alt="" src="' + esc(item.image_url) + '">' :
                        '<span aria-hidden="true" class="product-initial">' + esc(item.product_name.slice(0, 1)) + '</span>') +
                    '<strong>' + esc(item.product_name) + '</strong> ' + esc(item.variant_name || '') + ' · ' + Number(item.quantity) + ' × ' + money(item.unit_price) + ' · ' + money(item.line_total) + '</p>').join('') + '</section>'),
            snapshot.coupon ? '<p role="status" class="font-semibold text-emerald-800">Coupon ' + esc(snapshot.coupon.code) + ' applied. You save ' + money(quote.discount_total) + '.</p>' : '',
            '</div><aside><h3>Order summary</h3><dl><dt>Merchandise</dt><dd>' + money(quote.subtotal) + '</dd>',
            '<dt>Shipping</dt><dd>' + (pending.includes('shipping') ? 'Pending' : money(quote.shipping_total)) + '</dd>',
            '<dt>Discount</dt><dd>' + money(quote.discount_total) + '</dd>',
            '<dt>GST added to price</dt><dd>' + money(snapshot.exclusive_tax_total) + '</dd>',
            '<dt>Total GST (including embedded GST)</dt><dd>' + money(quote.tax_total) + '</dd>',
            ...Object.entries(snapshot.gst).filter(([, value]) => Number(value)).map(([type, value]) => '<dt>' + esc(type.toUpperCase()) + '</dt><dd>' + money(value) + '</dd>'),
            '<dt>' + (pending.length ? 'Estimated total' : 'Total') + '</dt><dd><strong>' + money(quote.grand_total) + '</strong></dd></dl>',
            pending.length ? '<p role="alert">We cannot confirm ' +
                (pending.includes('shipping') && pending.includes('tax') ? 'shipping costs and GST' :
                    pending.includes('shipping') ? 'shipping costs' : 'GST') +
                ' for this order yet. This is an estimate. Payment is unavailable. Retry or contact support if this continues.</p>' : '',
            previous && !pending.length ? '<p role="status">' +
                (['subtotal', 'shipping_total', 'tax_total', 'discount_total', 'grand_total'].some(key => previous[key] !== quote[key])
                    ? 'Your costs changed. Previous total ' + money(previous.grand_total) + ', new total ' + money(quote.grand_total) + '. Check shipping, GST and discounts before continuing.'
                    : 'Prices refreshed. Check your items and delivery details before continuing.') + '</p>' : '',
            '<p>Quote expires at ' + esc(new Date(quote.expires_at).toLocaleTimeString()) + '.</p>',
            '<div data-step-actions><button class="button button-secondary" type="button" data-back>Back</button><button class="button button-primary" type="button" data-next>Continue</button></div>',
            '<div data-methods hidden>',
            canPay ? '<button type="button" class="button button-primary" data-pay-now>Pay Now with Razorpay · Test Mode</button>' : '',
            canPay ? '<p>UPI, cards, net banking and supported wallets</p>' : '',
            canPlace ? '<button type="button" class="button button-primary" data-place-order>Place cash on delivery order</button>' : '',
            '</div>',
            !pending.length && !canPay && !canPlace ? (Number(quote.grand_total) === 0
                ? '<p>This checkout requires a positive total. Remove the coupon or change your cart.</p>'
                : '<p>No payment method is available for this order. Check your PIN and order amount, or change your cart.</p>') : '',
            '<p data-placement-message role="status"></p></aside>',
        ].join('');
        form.hidden = true;
        let step;
        const next = $('[data-next]', result);
        const heading = $('h2', result);
        function showStep(index) {
            if (index === 0) return editAddress();
            if (!isCurrent()) return;
            if (pending.length && index > 1) return;
            if (index > 3 || (index === 3 && !canPay && !canPlace)) return;
            step = index;
            markStep(index);
            $('[data-billing-review]', result).hidden = index === 1;
            heading.textContent = ['', 'Delivery', 'Order review', 'Payment'][index];
            for (const control of result.querySelectorAll('[data-methods] button')) control.disabled = index !== 3;
            next.hidden = index === 3 || (index === 2 && !canPay && !canPlace);
            next.textContent = pending.length ? 'Retry delivery and prices' : index === 1 ? 'Review order' : 'Continue to payment';
            $('[data-methods]', result).hidden = index !== 3;
            heading.focus();
        }
        progress.forEach((button, i) => {
            button.onclick = () => { if (i < step) showStep(i); };
        });
        $('[data-edit-address]', result).onclick = editAddress;
        $('[data-back]', result).onclick = () => showStep(step - 1);
        next.onclick = pending.length ? refreshQuote : () => showStep(step + 1);
        showStep(1);

        function scheduleExpiry() {
            expires = window.setTimeout(() => {
                if (isCurrent()) scheduleExpiry();
            }, Math.max(1, deadline - Date.now()));
        }
        scheduleExpiry();
        if (canPay) {
            $('[data-pay-now]', result).addEventListener('click', async () => {
                if (step !== 3 || !isCurrent()) return;
                window.clearTimeout(expires);
                const controls = [...form.elements, ...progress, ...result.querySelectorAll('button')].filter(element => !element.disabled);
                for (const control of controls) control.disabled = true;
                const message = $('[data-placement-message]', result);
                message.textContent = 'Starting payment…';
                sessionStorage.setItem(paymentKey, quote.public_id);
                try {
                    const payment = await api('/checkout/' + encodeURIComponent(quote.public_id) + '/place', {
                        method: 'POST',
                        body: JSON.stringify({ payment_method: 'online' }),
                    });
                    await renderPayment(quote.public_id, payment).launch(payment);
                } catch (error) {
                    if (error.status && error.status < 500) {
                        sessionStorage.removeItem(paymentKey);
                        if (error.status === 409) recoverQuote(errorMessage(error));
                        else {
                            message.textContent = errorMessage(error);
                            scheduleExpiry();
                        }
                    } else {
                        renderPayment(quote.public_id, null, errorMessage(error));
                    }
                } finally {
                    for (const control of controls) control.disabled = false;
                }
            });
        }
        if (canPlace) {
            const place = $('[data-place-order]', result);
            const message = $('[data-placement-message]', result);
            place.addEventListener('click', async () => {
                if (step !== 3 || !isCurrent()) return;
                window.clearTimeout(expires);
                const controls = [...form.elements, ...progress, ...result.querySelectorAll('button')].filter(element => !element.disabled);
                for (const control of controls) control.disabled = true;
                message.textContent = 'Placing your order…';
                try {
                    const order = await api('/checkout/' + encodeURIComponent(quote.public_id) + '/place', {
                        method: 'POST',
                        body: JSON.stringify({ payment_method: 'cod' }),
                    });
                    window.clearTimeout(expires);
                    form.hidden = true;
                    steps.hidden = true;
                    result.textContent = 'Order ' + order.order_number + ' confirmed. Pay ' + money(order.grand_total) + ' on delivery.';
                    showReceipt({ ...order, items: quote.items }, result, snapshot.shipping_address);
                    refreshCartCount();
                } catch (error) {
                    if (error.status === 409) recoverQuote(errorMessage(error));
                    else {
                        message.textContent = errorMessage(error);
                        scheduleExpiry();
                    }
                } finally {
                    for (const control of controls) control.disabled = false;
                }
            });
        }
    }

    try {
        const pendingId = sessionStorage.getItem(paymentKey);
        if (pendingId) {
            try {
                const payment = await api('/checkout/' + encodeURIComponent(pendingId) + '/payment/reconcile', { method: 'POST' });
                renderPayment(pendingId, payment);
                return;
            } catch (error) {
                if (error.status !== 404) {
                    renderPayment(pendingId, null, errorMessage(error));
                    return;
                }
                sessionStorage.removeItem(paymentKey);
            }
        }
        const signedIn = Boolean(token());
        const [addresses, cart] = await Promise.all([signedIn ? api('/customer/addresses') : [], api('/cart')]);
        if (!cart?.items?.length) {
            result.textContent = 'Your cart is empty.';
            return;
        }
        email.disabled = signedIn;
        email.required = !signedIn;
        $('[data-guest-email]', form).hidden = signedIn;
        for (const fieldset of [shipping, billing]) fieldset.append(template.content.cloneNode(true));
        if (addresses.length) {
            savedShipping.hidden = false;
            for (const select of [shippingSelect, billingSelect]) {
                select.add(new Option('Enter a different address', ''));
                for (const address of addresses) {
                    const label = [address.recipient_name, address.address_line_1, address.city, address.postal_code].filter(Boolean).join(', ');
                    select.add(new Option(label, address.id));
                }
            }
            shippingSelect.value = addresses.find(address => address.is_default)?.id ?? addresses[0].id;
            billingSelect.value = addresses.find(address => address.is_default_billing)?.id ?? '';
        }
        syncAddresses();
        markStep(0);
        couponState();
        form.hidden = false;
        result.textContent = '';
        window.addEventListener('pageshow', event => {
            if (event.persisted && form.hidden && !steps.hidden && !sessionStorage.getItem(paymentKey)) {
                recoverQuote('Check delivery and prices again before continuing.');
            }
        });
        form.addEventListener('input', () => {
            clearFieldErrors();
            couponState();
            formVersion++;
            window.clearTimeout(expires);
            result.textContent = '';
            syncAddresses();
        });
        $('[data-remove-coupon]', form).addEventListener('click', () => {
            form.elements.coupon_code.value = '';
            form.elements.coupon_code.dispatchEvent(new Event('input', { bubbles: true }));
            if (!submit.disabled && form.checkValidity()) form.requestSubmit();
        });
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (submit.disabled) return;
            clearFieldErrors();
            const data = { coupon_code: form.elements.coupon_code.value.trim() || null };
            const inline = fieldset => ({
                country_code: 'IN',
                ...Object.fromEntries(Array.from(fieldset.elements, input => [input.name, input.value])),
            });
            if (!signedIn) data.email = email.value;
            if (shippingSelect.value) data.address_id = Number(shippingSelect.value);
            else data.shipping = inline(shipping);
            if (!same.checked) {
                if (billingSelect.value) data.billing_address_id = Number(billingSelect.value);
                else data.billing = inline(billing);
            }
            const version = ++formVersion;
            if (form.hidden) markStep(1);
            window.clearTimeout(expires);
            remove.disabled = submit.disabled = true;
            result.textContent = 'Calculating…';
            try {
                const quote = await api('/checkout/quote', { method: 'POST', body: JSON.stringify(data) });
                if (version === formVersion) renderQuote(quote);
            } catch (error) {
                if (version === formVersion) {
                    const message = error.status >= 500
                        ? 'Checkout is temporarily unavailable. Try again shortly.'
                        : error instanceof TypeError
                            ? 'Unable to get a quote. Check your connection and retry.'
                            : errorMessage(error);
                    const addressError = Object.keys(error.fields || {}).some(key =>
                        /^(shipping[.]|billing[.]|address_id|billing_address_id|email|coupon_code)/.test(key) ||
                        (key === 'shipping' && /PIN|postal|address/i.test(message)));
                    if (addressError) {
                        editAddress();
                        showFieldErrors(error.fields);
                        result.textContent = message;
                        form.querySelector('[aria-invalid]')?.focus();
                    } else {
                        recoverQuote(message);
                    }
                }
            } finally {
                remove.disabled = submit.disabled = false;
            }
        });
    } catch (error) {
        result.textContent = errorMessage(error);
    }
}

const ruleFields = {
    shipping: [
        ['serviceable', 'Serviceable', 'checkbox'],
        ['charge', 'Shipping charge in INR', 'number'],
        ['free_above', 'Free shipping threshold in INR', 'number', 'optional'],
        ['state_code', 'Destination state code', 'text', 'optional'],
        ['gst_rate', 'Shipping GST percentage', 'number'],
        ['gst_mode', 'Shipping GST treatment', ['exclusive', 'inclusive']],
    ],
    tax: [
        ['hsn', 'HSN code', 'text'],
        ['rate', 'GST percentage', 'number'],
        ['mode', 'GST treatment', ['exclusive', 'inclusive']],
    ],
    seller_gst: [
        ['gstin', 'GSTIN', 'text'],
        ['state_code', 'GST registration state code', 'text'],
        ['address','Registered business address','text','optional'],
        ['legal_name', 'Registered legal name', 'text'],
    ],
    coupon: [
        ['active', 'Active', 'checkbox'],
        ['kind', 'Discount type', ['fixed', 'percentage']],
        ['value', 'Value in INR or percent', 'number'],
        ['maximum_discount', 'Maximum discount in INR', 'number', 'optional'],
        ['minimum', 'Minimum eligible subtotal in INR', 'number', 'optional'],
        ['starts_at', 'Starts at (local time)', 'datetime-local'],
        ['ends_at', 'Ends at (local time)', 'datetime-local'],
        ['usage_limit', 'Total usage limit', 'number', 'optional'],
        ['customer_limit', 'Usage limit per customer', 'number', 'optional'],
        ['registered_only', 'Registered customers only', 'checkbox'],
        ['reduces_taxable_value', 'Discount reduces taxable value', 'checkbox'],
        ['product_ids', 'Eligible product IDs, separated by commas', 'text', 'optional'],
        ['customer_ids', 'Customer IDs, separated by commas', 'text', 'optional'],
        ['customer_group_ids', 'Active customer group IDs, separated by commas', 'text', 'optional'],
        ['category_ids', 'Eligible category IDs, separated by commas', 'text', 'optional'],
        ['offer_ids', 'Eligible offer IDs, separated by commas', 'text', 'optional'],
    ],
};

const ruleLabels = { shipping: 'Shipping', tax: 'Offer GST', seller_gst: 'Seller GST', coupon: 'Coupon' };
const codeLabels = { shipping: 'PIN code or * for default', tax: 'Seller offer ID', seller_gst: 'Profile key', coupon: 'Coupon code' };

export function loadCheckoutRules({ api, token }) {
    const root = document.querySelector('[data-checkout-rules]');
    if (!root) return;

    const scope = $('[data-rule-scope]', root);
    const editor = $('[data-rule-editor]', root);
    const message = $('[data-rule-message]', root);
    const list = $('[data-rule-list]', root);
    const pages = $('[data-rule-pages]', root);
    const sellerField = scope.elements.seller;
    const typeField = editor.elements.type;
    const codeField = editor.elements.code;
    let endpoint;
    let page = 1;

    function editFields(settings = {}) {
        const type = typeField.value;
        $('[data-rule-code-label]', editor).textContent = codeLabels[type];
        codeField.readOnly = type === 'seller_gst';
        if (codeField.readOnly) codeField.value = 'profile';
        else if (codeField.value === 'profile') codeField.value = '';
        const container = $('[data-rule-fields]', editor);
        container.replaceChildren();
        for (const [name, title, kind, optional] of ruleFields[type]) {
            if (name.startsWith('customer_') && name.endsWith('_ids') && endpoint?.startsWith('/seller/')) continue;
            const label = document.createElement('label');
            label.textContent = title + ' ';
            const input = document.createElement(Array.isArray(kind) ? 'select' : 'input');
            input.name = name;
            if (Array.isArray(kind)) {
                for (const option of kind) input.add(new Option(option, option));
            } else {
                input.type = kind;
            }
            input.required = kind !== 'checkbox' && !optional;
            if (kind === 'number') {
                input.min = '0';
                input.step = name.endsWith('_limit') ? '1' : '0.01';
            }
            const value = settings[name];
            if (kind === 'checkbox') {
                input.checked = Boolean(value === '0' ? 0 : value);
            } else if (kind === 'datetime-local' && value) {
                const date = new Date(value);
                input.value = new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
            } else if (value != null) {
                input.value = Array.isArray(value) ? value.join(', ') : value;
            }
            label.append(input);
            container.append(label);
        }
    }

    async function load(target, targetPage = 1) {
        editor.hidden = true;
        list.replaceChildren();
        pages.replaceChildren();
        const data = await api(target + '?page=' + targetPage);
        endpoint = target;
        page = targetPage;
        const selected = typeField.value;
        typeField.replaceChildren(...data.types.map(type => new Option(ruleLabels[type], type)));
        if (data.types.includes(selected)) typeField.value = selected;
        editFields();
        editor.hidden = false;

        for (const rule of data.rules.data) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'button';
            button.textContent = ruleLabels[rule.type] + ' · ' + rule.code;
            button.addEventListener('click', () => {
                typeField.value = rule.type;
                codeField.value = rule.code;
                editFields(rule.settings);
                codeField.focus();
            });
            list.append(button);
        }
        for (const [label, next] of [['Previous', page - 1], ['Next', page + 1]]) {
            if (next < 1 || next > data.rules.last_page) continue;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'button';
            button.textContent = label;
            button.addEventListener('click', () => load(target, next).catch(error => { message.textContent = errorMessage(error); }));
            pages.append(button);
        }
    }

    if (!token()) {
        scope.hidden = true;
        const link = document.createElement('a');
        link.href = '/account/login';
        link.textContent = 'Sign in to configure checkout rules';
        message.append(link);
        return;
    }
    scope.elements.scope.addEventListener('change', () => {
        const seller = scope.elements.scope.value === 'seller';
        sellerField.required = seller;
        $('[data-rule-seller]', scope).hidden = !seller;
        editor.hidden = true;
        list.replaceChildren();
        pages.replaceChildren();
    });
    scope.addEventListener('submit', async event => {
        event.preventDefault();
        message.textContent = '';
        const seller = scope.elements.scope.value === 'seller';
        try {
            await load(seller ? '/seller/accounts/' + Number(sellerField.value) + '/checkout-rules' : '/admin/checkout-rules');
        } catch (error) {
            message.textContent = errorMessage(error);
        }
    });
    typeField.addEventListener('change', () => {
        codeField.value = '';
        editFields();
    });
    editor.addEventListener('submit', async event => {
        event.preventDefault();
        const button = $('button', editor);
        button.disabled = true;
        const input = {};
        try {
            for (const [name, , kind] of ruleFields[typeField.value]) {
                const field = editor.elements[name];
                if (!field) continue;
                if (kind === 'checkbox') input[name] = field.checked;
                else if (kind === 'datetime-local') input[name] = new Date(field.value).toISOString().replace('Z', '+00:00').replace(/\.\d+/, '');
                else if (name.endsWith('_ids')) input[name] = field.value.split(',').map(value => value.trim()).filter(Boolean);
                else input[name] = field.value || null;
            }
            await api(endpoint + '/' + typeField.value + '/' + encodeURIComponent(codeField.value.trim()), { method: 'PUT', body: JSON.stringify(input) });
            codeField.value = '';
            await load(endpoint, page);
            message.textContent = 'Rule saved.';
        } catch (error) {
            message.textContent = errorMessage(error);
        } finally {
            button.disabled = false;
        }
    });
}
