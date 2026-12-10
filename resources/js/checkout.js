const $ = (selector, root) => root.querySelector(selector);

const errorMessage = error => Object.values(error.fields || {}).flat().join(' ') || error.message;

export async function loadCheckout({ api, token, esc, money }) {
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
    const submit = $('button', form);
    let expires;
    let formVersion = 0;

    function syncAddresses() {
        savedBilling.hidden = savedShipping.hidden || same.checked;
        billingSelect.disabled = savedBilling.hidden;
        shipping.hidden = shipping.disabled = Boolean(shippingSelect.value);
        billing.hidden = billing.disabled = same.checked || Boolean(billingSelect.value);
    }

    function renderQuote(quote) {
        const snapshot = quote.pricing_snapshot;
        const pending = snapshot.rules_pending.map(esc);
        const canPlace = root.dataset.placement === 'enabled' && pending.length === 0;
        const formatAddress = address => [address.recipient_name, address.address_line_1, address.address_line_2, address.city, address.state, address.postal_code].filter(Boolean).map(esc).join(', ');
        result.innerHTML = [
            '<h2>Order review</h2>',
            '<p><strong>Shipping</strong> · ' + formatAddress(snapshot.shipping_address) + '</p>',
            '<p><strong>Billing</strong> · ' + formatAddress(snapshot.billing_address) + '</p>',
            ...quote.items.map(item => '<p>' + esc(item.product_name) + ' · ' + esc(item.seller_name) + ' · Qty ' + Number(item.quantity) + ' · ' + money(item.line_total) + '</p>'),
            '<dl><dt>Merchandise</dt><dd>' + money(quote.subtotal) + '</dd>',
            '<dt>Shipping</dt><dd>' + money(quote.shipping_total) + '</dd>',
            '<dt>Discount</dt><dd>' + money(quote.discount_total) + '</dd>',
            '<dt>Total GST</dt><dd>' + money(quote.tax_total) + '</dd>',
            ...Object.entries(snapshot.gst).filter(([, value]) => Number(value)).map(([type, value]) => '<dt>' + esc(type.toUpperCase()) + '</dt><dd>' + money(value) + '</dd>'),
            '<dt>' + (pending.length ? 'Estimated total' : 'Total') + '</dt><dd><strong>' + money(quote.grand_total) + '</strong></dd></dl>',
            ...(pending.length ? ['<p>Configuration pending for ' + pending.join(' and ') + '.</p>'] : []),
            '<p>Quote expires at ' + esc(new Date(quote.expires_at).toLocaleTimeString()) + '.</p>',
            canPlace ? '<button type="button" class="button button-primary" data-place-order>Place cash on delivery order</button><p data-placement-message role="status"></p>' : '<p>Order placement is currently unavailable.</p>',
        ].join('');
        expires = window.setTimeout(() => {
            result.textContent = 'Your quote expired. Review your order again for a new quote.';
        }, Math.max(0, Date.parse(quote.expires_at) - Date.now()));
        if (canPlace) {
            const place = $('[data-place-order]', result);
            const message = $('[data-placement-message]', result);
            place.addEventListener('click', async () => {
                const controls = Array.from(form.elements).filter(element => !element.disabled);
                for (const control of controls) control.disabled = true;
                place.disabled = true;
                message.textContent = 'Placing your order…';
                try {
                    const order = await api('/checkout/' + encodeURIComponent(quote.public_id) + '/place', {
                        method: 'POST',
                        body: JSON.stringify({ payment_method: 'cod' }),
                    });
                    window.clearTimeout(expires);
                    form.hidden = true;
                    result.textContent = 'Order ' + order.order_number + ' confirmed.';
                } catch (error) {
                    message.textContent = errorMessage(error);
                    place.disabled = false;
                } finally {
                    for (const control of controls) control.disabled = false;
                }
            });
        }
    }

    try {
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
        form.hidden = false;
        result.textContent = '';
        form.addEventListener('input', () => {
            formVersion++;
            window.clearTimeout(expires);
            result.textContent = '';
            syncAddresses();
        });
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const data = { coupon_code: form.elements.coupon_code.value || null };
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
            const version = formVersion;
            window.clearTimeout(expires);
            submit.disabled = true;
            result.textContent = 'Calculating…';
            try {
                const quote = await api('/checkout/quote', { method: 'POST', body: JSON.stringify(data) });
                if (version === formVersion) renderQuote(quote);
            } catch (error) {
                if (version === formVersion) result.textContent = errorMessage(error);
            } finally {
                submit.disabled = false;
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
        ['legal_name', 'Registered legal name', 'text'],
    ],
    coupon: [
        ['active', 'Active', 'checkbox'],
        ['kind', 'Discount type', ['fixed', 'percentage']],
        ['value', 'Value in INR or percent', 'number'],
        ['minimum', 'Minimum eligible subtotal in INR', 'number', 'optional'],
        ['starts_at', 'Starts at (local time)', 'datetime-local'],
        ['ends_at', 'Ends at (local time)', 'datetime-local'],
        ['usage_limit', 'Total usage limit', 'number', 'optional'],
        ['customer_limit', 'Usage limit per customer', 'number', 'optional'],
        ['registered_only', 'Registered customers only', 'checkbox'],
        ['reduces_taxable_value', 'Discount reduces taxable value', 'checkbox'],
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
                if (kind === 'checkbox') input[name] = field.checked;
                else if (kind === 'datetime-local') input[name] = new Date(field.value).toISOString().replace('Z', '+00:00').replace(/\.\d+/, '');
                else if (name === 'offer_ids') input[name] = field.value.split(',').map(value => value.trim()).filter(Boolean);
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
