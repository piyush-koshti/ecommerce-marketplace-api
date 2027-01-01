import {validateCatalogueImage} from './catalogue-image';
export async function sellerPortal({api, esc, money, token, tokenKey, API}) {
    const root = document.querySelector('[data-portal]');
    if (!root) return;
    const find = selector => root.querySelector(selector);
    const status = find('[data-portal-status]');
    const panel = find('[data-workspace]');
    const select = find('[data-business]');
    const review = root.dataset.review !== '0';
    let current = 0, query = new URLSearchParams(), accounts = [], page = 1;
    const endpoint = () => '/seller/accounts/' + select.value;
    const button = (label,action,id='') => `<button class="button" data-action="${action}" data-id="${Number(id)}">${esc(label)}</button>`;
    function pager(p, key='page') {
        return `<div class="flex flex-wrap gap-3 my-4">${p.current_page>1 ? button('Previous',key,p.current_page-1):''}
            <span>Page ${p.current_page} of ${p.last_page}</span>${p.current_page < p.last_page ? button('Next',key,p.current_page+1):''}</div>`;
    }
    function profile(row) {
        return `<article class="shopping-panel mb-4 break-words">
            <h3>${esc(row.display_name)} <span class="order-badge">${esc(row.status)}</span></h3><p>${esc(row.created_at)} · ${esc(row.reason || '')}</p>
            <p>${esc(row.address)} · ${esc(row.contact_email)} · ${esc(row.contact_mobile)}</p>
            <p>GSTIN ${esc(row.gstin || '—')} · ${esc(row.holder)} · ${esc(row.bank_account)} · ${esc(row.ifsc)}</p>
            <div class="flex flex-wrap gap-3 my-2" data-seller="${row.seller_account_id}">
            ${row.document ? button('Download proof','document',row.id):''} ${row.logo ? button('Download logo','logo',row.id):''}</div>
            ${review ? `<form data-review-id="${row.id}"><label>Reason for decision<input required name="reason"></label>
            <button class="button" value="approved">Approve</button> <button class="button" value="rejected">Reject</button></form>`:''}</article>`;
    }
    const cards = values => `<div class="grid grid-cols-2 xl:grid-cols-4 gap-3 my-4">${Object.entries(values).map(([key,val])=>`
        <div class="border border-slate-200 p-4 rounded-xl bg-white min-w-0"><small class="capitalize">${esc(key.replaceAll('_',' '))}</small>
        <div class="text-xl font-semibold break-words">${esc(val)}</div></div>`).join('')}</div>`;
    const dateForm = () => `<form data-filter class="grid sm:grid-cols-3 gap-3 my-4"><label>From<input type="date" name="from" value="${esc(query.get('from')||'')}"></label>
        <label>Through<input type="date" name="to" value="${esc(query.get('to')||'')}"></label><button class="button self-end">Filter dates</button></form>`;
    function overview(data) {
        const sales = data.sales;
        const max = Math.max(1,...Object.values(data.trend || {}));
        const totals = {orders:Object.values(data.counts).reduce((a,b)=>a+Number(b),0),...data.counts,returned_orders:data.returned_orders??0};
        return (data.orders ? dateForm() + '<h2>Order activity</h2>' + cards(totals) : '')
            + (data.inventory ? '<h2>Current stock</h2>' + cards(data.inventory) : '')
            + (!sales ? '' : `<h2>Order value</h2>
            ${cards(Object.fromEntries(Object.entries(sales).map(([k,v])=>[k,k==='review'?v:v===null?'Review required':money(v/100)])))}
            <p>Booked values precede adjustments. Net includes recorded reversals on these orders. Missing pricing or commission records require review.</p>
            <div class="shopping-panel my-4"><h3>Daily order value</h3>
            ${Object.entries(data.trend).map(([date,value])=>`<div class="my-3"><span>${esc(date)} · ${money(value/100)}</span>
            <progress class="w-full accent-teal-700" max="${max}" value="${Number(value)}"></progress></div>`).join('')||'<p>No confirmed orders for these dates.</p>'}</div>
            <h3>Top products · units ordered</h3>${Object.entries(data.products).map(([name,count])=>`<p>${esc(name)} · ${Number(count)}</p>`).join('') || '<p>No sales yet.</p>'}`)
            + (data.orders ? '<h2>Recent orders</h2>' + orders(data.orders,false,4) : '');
    }
    function orders(list, manage, limit=list.data.length) {
        const next = {confirmed:'accepted',accepted:'processing',processing:'packed',packed:'shipped',shipped:'delivered'};
        return list.data.slice(0,limit).map(row=>`<article class="shopping-panel my-3 break-words"><strong>${esc(row.seller_order_number)}</strong> <span class="order-badge">${esc(row.status)}</span>
            ${row.items.map(i=>`<p>${Number(i.remaining_quantity)} × ${esc(i.product_name)} ${esc(i.variant_name||'')}</p>`).join('')}
            ${row.items.filter(i=>i.replacement).map(i=>`<section class="my-3 break-words">
                <strong>${esc(i.product_name)} / ${esc(i.replacement.label)}</strong>
                <p>${Number(i.replacement.quantity)} units / ${esc(i.replacement.updated_at)} ${esc(i.replacement.reference || '')}</p>
                ${manage && i.replacement.status==='approved' ? `<form data-replacement="${Number(i.replacement.id)}"><label>Simulation shipment reference<input name="reference" required pattern="QA-[A-Z0-9\\-]{1,77}" maxlength="80" placeholder="QA-123"></label><button class="button">Record replacement shipment</button></form>` : ''}
            </section>`).join('')}
            ${row.shipments.map(t=>`<p>Parcel #${Number(t.id)} / ${esc(t.carrier_name)} · ${esc(t.tracking_number)} · ${esc(t.status)} ${t.tracking_url?'<a class="underline" rel="noreferrer noopener" href="'+esc(t.tracking_url)+'">Track with courier</a>':''} / Units ${t.items.reduce((sum,item)=>sum+Number(item.quantity),0)}</p>
            ${manage && row.status==='packed' && t.status==='created' ? `<details><summary>Edit parcel #${Number(t.id)} tracking</summary>
                <form data-tracking="${row.id}" data-parcel="${t.id}">
                    <input type="hidden" name="previous_carrier" value="${esc(t.carrier_name)}">
                    <input type="hidden" name="previous_number" value="${esc(t.tracking_number||'')}">
                    <label>Carrier<input name="carrier_name" required maxlength="100" value="${esc(t.carrier_name)}"></label>
                    <label>New tracking number<input name="tracking_number" required maxlength="150" value="${esc(t.tracking_number||'')}"></label>
                    <button class="button">Update tracking</button>
                </form></details>` : ''}
            ${manage && row.status==='packed' && t.status==='created' && (row.items.some(i=>i.unpacked>0) || row.shipments.filter(s=>s.status==='created').length>1) ? '<form data-dispatch="'+row.id+'" data-parcel="'+t.id+'"><button class="button">Dispatch this parcel</button></form>':''}`).join('')}
            ${manage && row.documents?.invoice ? '<div class="flex flex-wrap gap-2 my-3"><button type="button" class="button" data-document data-document-order="'+Number(row.order_id)+'" data-group="'+Number(row.id)+'">Seller invoice PDF</button>'+row.documents.credits.map(id=>'<button type="button" class="button" data-document data-document-order="'+Number(row.order_id)+'" data-group="'+Number(row.id)+'" data-credit="'+Number(id)+'">Credit note '+Number(id)+'</button>').join('')+'</div>' : ''}
            <details><summary>Order details and notes</summary>
            ${row.destination?'<p>'+esc(Object.values(row.destination).filter(Boolean).join(', '))+'</p>':''}
            ${row.items.map(i=>'<p>'+esc(i.seller_sku)+' · '+Number(i.unpacked)+' unpacked</p>').join('')}
            <ol>${row.timeline.map(event=>'<li>'+esc(event.created_at)+' · '+esc(event.to_status)+' '+esc(event.reason||'')+'</li>').join('')}</ol></details>
            ${manage && next[row.status] ? (row.status==='packed' && row.items.some(i=>i.unpacked>0) ?
            `<form data-shipment="${row.id}"><fieldset><legend>Units in this parcel</legend>${row.items.filter(i=>i.unpacked>0).map(i=>'<label>'+esc(i.seller_sku)+'<input type="number" required min="0" max="'+i.unpacked+'" value="'+i.unpacked+'" data-pack="'+i.id+'"></label>').join('')}</fieldset><label>Carrier<input required name="carrier_name"></label><label>Tracking number<input name="tracking_number" required></label><button class="button">Create shipment</button></form>` :
            `<form data-order="${row.id}"><label>Status note<input name="reason" maxlength="500"></label><button class="button" value="${next[row.status]}">Mark ${next[row.status]}</button></form>`) : ''}</article>`).join('') || '<p>No matching orders.</p>';
    }
    function inventory(list,owner) {
        return '<h2>Inventory</h2>' + (list.data.map(row=>`<article class="shopping-panel my-3 break-words">
            <h3>${esc(row.name)} · ${esc(row.sku)}</h3><p>${money(row.price)} <span class="order-badge">${esc(row.status)}</span> · ${row.available} available · ${row.reserved} reserved</p>
            ${row.available <= row.threshold ? '<strong class="text-rose-800">Replenishment needed</strong>':''}
            <div data-history="${row.id}">${button('Check counts and movements','movements',1)}</div>
            ${owner && row.available!=null ? `<form class="grid gap-2 sm:grid-cols-3" data-adjust="${row.id}"><label>Change (+/−)<input required type="number" name="quantity_change"></label><label>Reason<input required name="reason"></label><button class="button self-end">Adjust</button></form>
            <form data-threshold="${row.id}"><label>Low stock threshold<input type="number" name="low_stock_threshold" required min="0" value="${row.threshold}"></label><button class="button">Set threshold</button></form>`:''}</article>`).join('')||'<p>No offers yet.</p>') + pager(list,'stock_page');
    }
    function finances(data) {
        const balance = Object.fromEntries(Object.entries(data.balance).map(([key,value]) => [key,['exceptions','pending_orders'].includes(key)?value:money(value/100)]));
        return '<h2>Settlement balance</h2>' + cards(balance) + `
            <p>Pending balances include unsettled orders. Exceptions block payout requests until reviewed. Approved requests reserve funds without initiating transfers.</p>
            ${!balance.exceptions && data.balance.available>0 ? `<form data-payout="${crypto.randomUUID()}" class="shopping-panel my-4">
            <label>Approved statement<select name="seller_settlement_id"><option value="">General balance</option>${data.statements.map(s=>`<option value="${s.id}">#${s.id} - ${money(s.net_minor/100)}</option>`).join('')}</select></label>
            <label>Request in INR<input type="number" step="0.01" min="0.01" max="${data.balance.available/100}" required name="amount"></label><button class="button">Request payout</button></form>`:''}
            ${data.issues.length?'<h3>Reconciliation issues · first 100</h3>'+data.issues.map(issue=>'<p>'+esc(issue.order)+' · '+esc(issue.reason)+'</p>').join(''):''}
            <h3>Payout history</h3>
            ${data.payouts.map(p=>`<details class="my-3"><summary>${money(p.amount_minor/100)} · ${esc(p.status)} ****${esc(p.request_key.slice(-6))} ${p.seller_settlement_id?'Statement #'+p.seller_settlement_id:''}</summary>
                ${p.events.map(event=>`<p>${esc(event.created_at)} · ${esc(event.status)} · ${esc(event.reason)}</p>`).join('')}</details>`).join('')||'<p>No requests yet.</p>'}
            <h3>Account statement</h3><p>Dates include both days in UTC.</p>${dateForm()}
            <p>Refunded reversals are included in total reversals. Settlements do not reduce earnings. Payouts remain reserved until rejected. Unreserved earnings include pending orders.</p>
            ${data.statement.missing_commissions>0?'<p role="alert">Incomplete statement. Commission review required.</p>':''}
            ${cards(Object.fromEntries(Object.entries(data.statement).filter(([k])=>k.endsWith('_minor')).map(([k,v])=>[k.slice(0,-6),v==null?'Review':money(v/100)])))}
            ${button('Statement CSV','statement',1)} ${button('Statement Excel','statement',2)}
            <h3>Sales and adjustments</h3>
            <div class="overflow-x-auto"><table class="text-left w-full"><thead><tr><th>Order</th><th>Event</th><th>Amount</th><th>Commission</th><th>Net</th></tr></thead><tbody>
            ${data.ledger.data.map(row=>`<tr class="border-b"><td class="p-2">${esc(row.seller_order_number)}</td><td>${esc(row.event_key)}</td>
                <td>${money(row.amount_minor/100)}</td><td>${row.commission_minor==null?'Review':money(row.commission_minor/100)}</td>
                <td>${row.commission_minor==null?'—':money((row.amount_minor-row.commission_minor)/100)}</td></tr>`).join('')}
            </tbody></table></div>${data.ledger.total?'':'<p>No ledger entries in this period.</p>'}${pager(data.ledger)}`;
    }
    function financeAdmin(data) {
        return `<h2>Commission rules</h2>
        <form data-rule class="shopping-panel grid sm:grid-cols-2 gap-3">
            <p class="sm:col-span-2">For new orders only. Choose a seller, category or both. Commission applies to discounted goods before exclusive tax. One basis point is 0.01%.</p>
            <label>Seller ID<input name="seller_account_id" type="number" min="1"></label><label>Category ID<input name="category_id" type="number" min="1"></label>
            <label>Basis points<input name="rate_bps" type="number" required min="0" max="10000"></label>
            <label>Days after delivery<input name="hold_days" type="number" required min="0" max="3650"></label>
            <button class="button">Create rule</button>
        </form>
        ${data.rules.map(rule=>`<p>Seller ${rule.seller_account_id||'all'} · category ${rule.category_id||'all'} · ${rule.rate_bps} bps · ${rule.hold_days} days · ${esc(rule.created_at)}</p>`).join('')||'<p>No rules yet.</p>'}
        <h2>Approved requests · latest 25</h2>
        <p>Preview the reference and beneficiary profile for reconciliation. This does not transfer funds.</p>
        ${data.approved.map(p=>'<div class="my-3">'+button('Preview payout '+p.id+' · '+money(p.amount_minor/100),'instructions',p.id)+'<p role="status"></p></div>').join('')||'<p>No approved requests.</p>'}
        <h2>Payout requests</h2>
        ${data.requests.data.map(p=>`<form data-decision="${p.id}" class="shopping-panel my-3">
            Seller ${p.seller_account_id} · ${money(p.amount_minor/100)}
            <label>Decision reason<input name="reason" required maxlength="500"></label>
            <button value="approved" class="button">Approve without transfer</button>
            <button value="rejected" class="button">Reject</button></form>`).join('')||'<p>No pending requests.</p>'}
        ${pager(data.requests)}`;
    }
    const options=(rows,value)=>rows.map(item=>`<option value="${item.id}" ${Number(value)===item.id?'selected':''}>${esc(item.name)}</option>`).join('');
    function variantFields(item={}) {
        return `<fieldset data-variant="${item.id||''}" class="border p-3 rounded-xl my-2">
            <legend>Variant</legend>
            <label>Name<input required data-name value="${esc(item.name||'')}"></label>
            <label>Attributes · one key=value per line<textarea data-specs>${esc(Object.entries(item.attribute_values||{}).map(([key,value])=>key+'='+value).join('\n'))}</textarea></label>
            <label>Barcode<input data-code value="${esc(item.barcode||'')}"></label>
            <label>Listing<select data-active><option value="1">Active</option><option value="0" ${item.is_active===false?'selected':''}>Inactive</option></select></label>
            ${item.id?'':'<button type="button" data-action="dropVariant">Remove variant</button>'}
        </fieldset>`;
    }
    function productEditor(categories,brands,product={}) {
        return `<form class="shopping-panel grid gap-2" data-product="${product.id||''}">
            <label>Product name<input name="name" required maxlength="220" value="${esc(product.name||'')}"></label>
            <label>URL slug<input name="slug" required pattern="[a-zA-Z0-9_\\-]+" value="${esc(product.slug||'')}"></label>
            <label>Category<select name="category_id" required><option value="">Choose a category</option>${options(categories,product.category_id)}</select></label>
            <p data-attributes></p>
            <label>Brand<select name="brand_id"><option value="">Unbranded</option>${options(brands,product.brand_id)}</select></label>
            <label>Description<textarea name="description">${esc(product.description||'')}</textarea></label>
            <label>Tax classification code<input name="tax_classification_code" value="${esc(product.tax_classification_code||'')}"></label>
            <div data-variants>${(product.variants||[{}]).map(variantFields).join('')}</div>
            <button type="button" data-action="variant" class="text-button">Add variant</button>
            <button class="button">Save product</button>
        </form>`;
    }
    function offerEditor(variant,offer={}) {
        return `<form class="grid sm:grid-cols-2 gap-2" data-offer="${offer.id||''}" data-variant-id="${variant}">
            <label>Seller SKU<input required name="seller_sku" value="${esc(offer.seller_sku||'')}"></label>
            <label>Unit price (INR)<input required type="number" min="0.01" step=".01" name="price" value="${esc(offer.price||'')}"></label>
            <label>Condition<input required name="condition" value="${esc(offer.condition||'')}"></label>
            <label>Dispatch days<input type="number" min="0" name="dispatch_sla_days" value="${esc(offer.dispatch_sla_days??'')}"></label>
            <button class="button">Save offer</button></form>`;
    }
    async function catalogue() {
        const [items,categories,brands]=await Promise.all([api(endpoint()+'/products?page='+(query.get('page')||1)),api('/catalog/categories'),api('/catalog/brands')]);
        const create = canUseProductTool('create');
        const update = canUseProductTool('update');
        return `<h2>Catalogue</h2>${create ? `<details class="my-4"><summary>Create product</summary>${productEditor(categories,brands)}</details>
        <form data-lookup><label>Shared catalogue · product slug<input name="slug" required></label><button class="button">Find approved variants</button></form>
        <div data-lookup-result></div>` : ''}
        ${items.data.map(product=>`<article class="shopping-panel my-3 break-words"><h3>${esc(product.name)}</h3>
        <p><span class="order-badge">${esc(product.status)}</span> · ${esc(product.moderation_note||'')}</p>
        ${['draft','rejected'].includes(product.status)?`${update ? `<details><summary>Edit product and variants</summary>${productEditor(categories,brands,product)}</details>` : ''}
        ${create ? `<form class="my-4" data-remaining="${10-product.media.length}" data-photos="${product.id}"><label>Product photos · JPEG, PNG or WebP, 4096 px per side, 10 total · policy ${root.dataset.policy} MiB, effective ${Number(root.dataset.imageLimit)/1048576} MiB each<input type="file" name="file" accept="image/jpeg,image/png,image/webp" multiple required></label><button class="button">Upload photos</button></form>` : ''}
        ${update ? `<div class="flex flex-wrap gap-3" data-gallery="${product.id}">
        ${product.media.map((photo,index)=>`<div data-picture="${photo.id}"><img width="96" height="96" alt="${esc(product.name)}" data-preview-url="${endpoint()}/products/${product.id}/media/${photo.id}">
        ${index?button('Make primary','primary',photo.id):'<strong>Primary</strong>'}
        ${index?button('Move earlier','earlier',photo.id):''}
        ${button('Remove photo','deletePhoto',photo.id)}</div>`).join('')}</div>
        ${button('Submit for approval','submitProduct',product.id)}` : ''}`:''}
        ${create && product.status==='approved'?variantOffers(product):''}</article>`).join('') || '<p>No product submissions yet.</p>'}${pager(items)}`;
    }
    function variantOffers(product) {
        return product.variants.filter(v=>v.is_active!==false).map(v=>`<details class="mt-3"><summary>Add offer for ${esc(v.name||product.name)}</summary>${offerEditor(v.id)}</details>`).join('');
    }
    async function offers() {
        const page=await api(endpoint()+'/offers?'+query);
        return '<h2>Seller offers</h2>' + (page.data.map(o=>`<article class="shopping-panel my-3"><h3>${esc(o.seller_sku)} · ${esc(o.variant.product.name)}</h3>
            <p>${money(o.price)} <span class="order-badge">${esc(o.status)}</span></p>
            ${!canUseProductTool('update')?'':o.status==='active'?button('Deactivate','deactivate',o.id):offerEditor(o.product_variant_id,o)+button('Activate','activate',o.id)}</article>`).join('')||'<p>No offers. Add one in Catalogue.</p>')+pager(page);
    }
    async function reportPage() {
        const type=query.get('type')||'sales';
        if(!['payouts','settlement-batches','orders','refunds','returns'].includes(type))query.delete('status');
        const url=endpoint()+'/reports/'+type+'?'+query;
        const rows=await api(url);
        return `<h2>Reports</h2>
        <form data-filter class="grid sm:grid-cols-2 gap-2">
        <label>Report<select name="type">${['sales','products','catalogue','inventory','movements','orders','returns','refunds','commissions','settlements','settlement-batches','payouts','reconciliation','coupons'].map(k=>`<option ${k===type?'selected':''}>${k}</option>`).join('')}</select></label>
        <label>From<input type="date" name="from" value="${esc(query.get('from')||'')}"></label><label>Through<input type="date" name="to" value="${esc(query.get('to')||'')}"></label>
        <label>Status for payouts, batches, orders, refunds and returns<input name="status" maxlength="40" value="${esc(query.get('status')||'')}"></label>
        <button class="button">Run report</button></form>
        <p>Dates include both days in UTC for the selected seller. Inventory dates filter last stock updates. Amounts marked minor are in paise.</p>
        ${(rows.totals||[]).map(t=>`<h3>All filtered records - ${esc(t.currency)} / ${esc(t.group)} - ${t.included} included, ${t.excluded} excluded</h3>${cards(Object.fromEntries(Object.entries(t).filter(([k])=>k.endsWith('_minor')).map(([k,n])=>[k.slice(0,-6),t.included?money(n/100):'Review']))) }`).join('')}
        ${rows.data.length?`<button data-action="export" class="button">Export CSV</button> <button data-action="export" data-id="2" class="button">Export Excel</button>
        ${rows.totals?'<p>Downloads include filtered totals after the records.</p>':''}<div class="overflow-x-auto"><table class="text-left"><thead><tr>
        ${Object.keys(rows.data[0]).map(k=>`<th class="p-2">${esc(k.replaceAll('_',' '))}</th>`).join('')}</tr></thead><tbody>
        ${rows.data.map(row=>`<tr class="border-b">${Object.values(row).map(value=>`<td class="p-2">${esc(value??'Review')}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`:'<p>No matching records.</p>'}${pager(rows)}`;
    }
    function bulk() {
        return `<h2>Offer and inventory updates</h2><p>CSV or TSV with up to 2,000 existing SKUs per file. Use two decimal places for prices. Deactivate before repricing.</p>
        <p>For new products use one row per draft and a unique slug. Add category attributes in Catalogue before submission. Offers remain drafts until product approval and manual activation. Export from Reports → catalogue.</p>
        <a class="underline block" download="product-template.csv" href="data:text/csv,seller_sku,price,quantity_on_hand,reason,name,slug,category_id,brand_id,description,variant,condition%0A">Download product template</a>
        <a download="offer-template.csv"  href="data:text/csv,seller_sku%2Cprice%2Cquantity_on_hand%2Creason%0A">Download CSV template</a>
        <form data-bulk><input type="file" name="file" required accept=".csv,.tsv"><button class="button">Preview</button><div data-preview></div></form>`;
    }
    function signedOut() {
        ++current;
        accounts=[];
        select.replaceChildren();
        panel.replaceChildren();
        find('[data-invites]').replaceChildren();
        find('[data-sidebar]').hidden=true;
        find('[data-seller-logout]').hidden=true;
        panel.removeAttribute('aria-busy');
        status.innerHTML='<a href="/account/login">Sign in</a> · <a href="/account/register">Create an account</a> · <a href="/account/forgot-password">Reset password</a>';
    }
    window.addEventListener('marketplace:session-expired', signedOut);
    window.addEventListener('pageshow',event=>{if(event.persisted) location.reload();});
    function canUseProductTool(permission) {
        const account = accounts.find(entry => String(entry.id) === select.value);
        return account?.status === 'approved' && (account.pivot.membership_role === 'owner'
            || JSON.parse(account.pivot.permissions || '[]').includes('products.' + permission));
    }
    function updateNavigation(account) {
        const owner = account.pivot.membership_role === 'owner';
        const grants = JSON.parse(account.pivot.permissions || '[]');
        const has = permission => owner || grants.includes(permission);
        const orders = has('orders.view') || has('orders.manage');
        const access = {
            orders, inventory: has('inventory.view') || has('inventory.manage'),
            catalogue: has('products.view') || has('products.create') || has('products.update'), offers: has('products.view'),
            bulk: has('products.update') && has('inventory.manage'),
            finance: owner, staff: owner, email: owner, reports: owner, overview: true,
        };
        for (const link of root.querySelectorAll('[data-sidebar] a')) {
            const key = link.hash.slice(1);
            const setup = key === 'register' || key === 'business';
            const allowed = key ? access[key] : link.pathname.includes('cancellations') ? orders : owner;
            link.hidden = !setup && (account.status !== 'approved' || !allowed);
            if (key && link.hash === (location.hash || '#overview')) link.setAttribute('aria-current','page');
            else link.removeAttribute('aria-current');
        }
    }
    async function load() {
        if(!token()) return signedOut();
        panel.setAttribute('aria-busy','true');
        const serial = ++current;
        panel.replaceChildren();
        status.textContent = 'Loading…';
        try {
            const selected = accounts.find(account => String(account.id) === select.value);
            if (selected) updateNavigation(selected);
            if (selected?.status === 'suspended' && location.hash !== '#register') {
                panel.textContent = 'Business suspended. Contact support for assistance.';
            } else if (root.dataset.review==='2') {
                const data=await api('/admin/payouts?page='+page);
                if(serial!==current)return;
                panel.innerHTML=financeAdmin(data);
            } else if (review) {
                const results = await api('/admin/seller-profiles?page=' + page);
                if(serial!==current)return;
                panel.innerHTML = (results.data.map(profile).join('') || '<p>No pending profiles.</p>') + pager(results);
            } else if (selected?.status === 'approved' && ['#catalogue','#offers','#reports','#bulk'].includes(location.hash)) {
                const content=await ({'#catalogue':catalogue,'#offers':offers,'#reports':reportPage,'#bulk':bulk})[location.hash]();
                if(serial!==current)return;
                panel.innerHTML=content;
                for(const img of panel.querySelectorAll('[data-preview-url]')) {
                    fetch(API+img.dataset.previewUrl,{headers:{Authorization:'Bearer '+token(),Accept:'application/json'}})
                        .then(res=>{if(!res.ok)throw new Error();return res.blob();})
                        .then(blob=>{
                            if(!img.isConnected)return;
                            const url=URL.createObjectURL(blob);
                            img.onload=img.onerror=()=>URL.revokeObjectURL(url);
                            img.src=url;
                        }).catch(()=>{img.alt='Preview unavailable';});
                }
            } else if (location.hash==='#finance' && selected?.status === 'approved') {
                const data=await api(endpoint()+'/finance?'+query);
                if(serial!==current)return;
                panel.innerHTML=finances(data);
            } else if (location.hash==='#register' || !select.value) {
                panel.append(find('[data-registration]').content.cloneNode(true));
            } else {
                const data = await api(endpoint() + '/portal?' + query);
                if (serial !== current) return;
                if (location.hash==='#business' || data.status!=='approved') {
                    const state = data.profiles?.[0]?.status === 'pending' ? 'Verification pending approval'
                        : data.status === 'pending_review' ? 'Complete business verification' : data.status;
                    panel.innerHTML = '<h2>Account · ' + esc(state) + '</h2>' + (data.profiles || []).map(profile).join('');
                    if (data.owner && data.profiles[0]?.status!=='pending') {
                        panel.append(find('[data-profile]').content.cloneNode(true));
                        const info = accounts.find(account=>String(account.id)===select.value);
                        find('[data-submit-profile]').elements.show_store.checked=Boolean(Number(data.profiles[0]?.show_store));
                        for (const field of ['store_description','display_name','contact_email','contact_mobile','address','holder','ifsc']) {
                            find('[data-submit-profile]').elements[field].value = data.profiles[0]?.[field] || info[field] || '';
                        }
                    }
                } else if (location.hash==='#inventory') panel.innerHTML = data.offers ? inventory(data.offers,data.manage_inventory) : 'Inventory access required.';
                else if (location.hash==='#orders') panel.innerHTML = !data.orders ? 'Order access required.' : '<h2>Seller orders</h2>'+dateForm() + `<form data-search class="grid sm:grid-cols-3 gap-3"><label>Order number<input name="q" value="${esc(query.get('q')||'')}"></label>
                    <label>Status<input name="status" value="${esc(query.get('status')||'')}"></label><button class="button self-end">Search</button></form>` + orders(data.orders,data.manage_orders) + pager(data.orders);
                else if (location.hash==='#staff') panel.innerHTML = !data.owner ? 'Owner access required.' : `<h2>Staff</h2><form data-invite><label>Invite verified account by email<input name="email" type="email" required></label><button class="button">Invite</button></form><form data-staff><label>Existing user ID<input type="number" name="user_id" min="1" required></label><button class="button">Add member</button></form>
                    ${data.staff.map(person=>{
                    const granted=JSON.parse(person.pivot.permissions || '[]');
                    return `<article class="shopping-panel my-3"><strong>${esc(person.name)}</strong> · ${esc(person.pivot.status)}
                    ${person.pivot.status==='invited'?'':`<form data-grant="${person.id}">
                    <label>Access<select name="status"><option value="active">Active</option><option value="inactive" ${person.pivot.status==='inactive'?'selected':''}>Inactive</option></select></label>
                    <div class="grid sm:grid-cols-2 gap-2">${['orders.view','orders.manage','products.view','products.create','products.update','inventory.view','inventory.manage'].map(permission=>`<label class="flex gap-3 items-center"><input type="checkbox" style="width:auto;margin:0" name="permissions" value="${permission}" ${granted.includes(permission)?'checked':''}>${permission}</label>`).join('')}</div>
                    <button class="button">Save access</button></form>`}
                    ${button('Remove','remove',person.id)}</article>`;
                    }).join('') || '<p>No staff members.</p>'}`;
                else if(location.hash==='#email'){
                    const settings = data.email_style;
                    if (!settings) panel.textContent='Owner access required.';
                    else {
                        panel.innerHTML='<h2>Seller email templates</h2><p>Choose an approved heading for your new order and invoice emails. Recipients, order details and documents stay fixed.</p><form data-email-style><label>Template<select name="style"></select></label><input type="hidden" name="revision"><p>Sample preview</p><output class="block whitespace-pre-line"></output><button class="button">Save selection</button></form>';
                        const select=panel.querySelector('select');
                        panel.querySelector('[name=revision]').value=settings.revision;
                        for(const key of Object.keys(settings.choices)) select.add(new Option(key,key));
                        select.value=settings.style;
                        select.onchange=()=>panel.querySelector('output').textContent=[settings.choices[select.value],'New seller order SAMPLE-1','Sample item / 1 x INR 10.00'].filter(Boolean).join('\n');
                        select.onchange();
                    }
                }
                else panel.innerHTML = overview(data);
            }
            status.textContent = '';
        } catch(error) {
            if (serial===current) status.textContent=error.message;
        } finally {
            if(serial===current) panel.removeAttribute('aria-busy');
        }
    }
    async function start(id) {
        if (!token()) return signedOut();
        if (!review) {
            try {
                const all = await api('/seller/accounts');
                if(!token()) return signedOut();
                const invites = find('[data-invites]');
                invites.innerHTML = all.filter(a=>a.pivot.status==='invited').map(a=>button('Accept invitation · '+a.legal_business_name,'accept',a.id)).join('');
                invites.onclick = async event=>{
                    const id = event.target.closest('button')?.dataset.id;
                    if (!id) return;
                    try {await api('/seller/accounts/'+id+'/accept',{method:'POST'});await start(id);}
                    catch(error){if(!token())return signedOut();status.textContent=error.message;}
                };
                accounts = all.filter(a=>a.pivot.status==='active');
                select.innerHTML = accounts.map(a=>`<option value="${a.id}">${esc(a.display_name || a.legal_business_name)}</option>`).join('');
                if (id) select.value = String(id);
                find('[data-sidebar]').hidden = !accounts.length;
            } catch(error) {if(!token())return signedOut();status.textContent=error.message;return;}
        }
        await load();
    }
    select.onchange=()=>{query=new URLSearchParams();load();};
    window.addEventListener('hashchange',()=>{query=new URLSearchParams();load();});
    panel.onchange=async event=>{
        const input=event.target;
        if(input.closest('[data-bulk]')) find('[data-preview]').replaceChildren();
        if(input.name!=='category_id'||!input.value||!input.closest('[data-product]'))return;
        const box=input.form.querySelector('[data-attributes]');
        try {
            const attributes=await api('/catalog/categories/'+input.value+'/attributes');
            box.textContent=attributes.map(a=>a.slug+(a.pivot?.is_required?' (required)':'')).join(', ')||'No filter attributes';
        }catch(error){box.textContent=error.message;}
    };
    panel.onsubmit=async event=>{
        event.preventDefault();
        const form = event.target, d=form.dataset, body=new FormData(form);
        const submit = event.submitter;
        if (!submit || form.dataset.busy) return;
        form.dataset.busy='1';
        submit.disabled=true;
        if ('register' in d) {
            submit.textContent='Registering…';
            form.querySelector('[role=alert]').textContent='';
        }
        try {
            if ('filter' in d || 'search' in d) {
                if (body.get('from') && body.get('to') && body.get('from')>body.get('to')) {
                    status.textContent='Choose an end date on or after the start date.';
                    form.elements.namedItem('to').focus();
                    return;
                }
                for(const [key,value] of body.entries()) value ? query.set(key,value) : query.delete(key);
                query.delete('page');
                return await load();
            }
            status.textContent='Saving…';
            if ('bulk' in d) {
                if (submit.value==='apply') body.set('preview',submit.dataset.previewKey);
                const result=await api(endpoint()+'/bulk',{method:'POST',body});
                if (result.applied) {await load();status.textContent=result.applied+' rows applied.';return;}
                const preview=form.querySelector('[data-preview]');
                preview.innerHTML=`<p>${result.valid} valid rows. First 20 shown.</p>
                    ${result.rows.map(r=>`<p>${esc(r.sku)} ${esc(r.draft?.name||'')} · ${esc(r.before)} → ${esc(r.quantity)} · ${money(r.price)}</p>`).join('')}
                    ${result.errors.map(e=>`<p>${esc(e)}</p>`).join('')}
                    ${result.preview?`<button class="button" value="apply" data-preview-key="${esc(result.preview)}">Apply all validated rows</button>`:''}`;
                status.textContent='Review completed.';
                return;
            }
            if ('lookup' in d) {
                const product=await api('/catalog/products/'+encodeURIComponent(body.get('slug')));
                find('[data-lookup-result]').innerHTML='<h3>'+esc(product.name)+'</h3>'+variantOffers(product);
                status.textContent='';
                return;
            }
            if (d.photos) {
                const photos=body.getAll('file');
                if (photos.length>Number(d.remaining)) throw new Error('Keep up to ten photos.');
                for (const photo of photos) await validateCatalogueImage(photo, Number(root.dataset.imageLimit));
                for(const photo of photos) {
                    const upload=new FormData();
                    upload.set('file',photo);
                    await api(endpoint()+'/products/'+d.photos+'/media',{method:'POST',body:upload});
                }
                return await load();
            }
            if ('submitProfile' in d) await api(endpoint()+'/profile',{method:'POST',body});
            else {
                const data=Object.fromEntries(body);
                let url=endpoint(),method='POST';
                if ('register' in d) url='/seller/accounts';
                else if ('product' in d) {
                    url+='/products';
                    if (d.product){method='PUT';url+='/'+d.product;}
                    data.variants=Array.from(form.querySelectorAll('[data-variant]'),row=>{
                        const pairs=row.querySelector('[data-specs]').value.split('\n').map(s=>s.trim()).filter(Boolean).map(spec=>{
                            const index=spec.indexOf('=');
                            if(index<=0 || !spec.substring(index+1).trim())throw new Error('Enter attributes as key=value.');
                            return [spec.slice(0,index).trim(),spec.slice(index+1).trim()];
                        });
                        if(new Set(pairs.map(([key])=>key.toLowerCase())).size!==pairs.length)throw new Error('Use each attribute only once.');
                        return {...(row.dataset.variant?{id:Number(row.dataset.variant)}:{}),name:row.querySelector('[data-name]').value,
                            attribute_values:Object.fromEntries(pairs),barcode:row.querySelector('[data-code]').value,is_active:row.querySelector('[data-active]').value==='1'};
                    });
                }
                else if ('offer' in d) {
                    url+='/offers';
                    if(d.offer){method='PUT';url+='/'+d.offer;}
                    else data.product_variant_id=Number(d.variantId);
                }
                else if ('rule' in d) url='/admin/commissions';
                else if (d.decision) {url='/admin/payouts/'+d.decision;method='PATCH';data.status=submit.value;}
                else if (d.payout) {
                    const [whole,fraction='']=data.amount.split('.');
                    if (!/^\d+(\.\d{1,2})?$/.test(data.amount)) throw new Error('Enter an amount in rupees and paise.');
                    data.amount_minor=Number(whole)*100+Number(fraction.padEnd(2,'0'));
                    data.request_key=d.payout;
                    url+='/payouts';
                }
                else if (d.reviewId) {url='/admin/seller-profiles/'+d.reviewId;method='PATCH';data.status=submit.value;}
                else if (d.replacement) url+='/replacements/'+d.replacement;
                else if (d.order) {url+='/orders/'+d.order+'/status';method='PATCH';data.status=submit.value;}
                else if (d.tracking) {url+='/orders/'+d.tracking+'/shipments/'+d.parcel+'/tracking';method='PATCH';}
                else if (d.dispatch) {url+='/orders/'+d.dispatch+'/shipments/'+d.parcel+'/dispatch';method='PATCH';}
                else if (d.shipment) {
                    url+='/orders/'+d.shipment+'/shipments';
                    data.quantities=Object.fromEntries(Array.from(form.querySelectorAll('[data-pack]'),el=>[el.dataset.pack,Number(el.value)]));
                }
                else if (d.adjust) url+='/offers/'+d.adjust+'/inventory/adjust';
                else if (d.threshold) {url+='/offers/'+d.threshold+'/inventory/threshold';method='PUT';}
                else if ('emailStyle' in d) url+='/email-style';
                else if ('invite' in d) url+='/invite';
                else if (d.grant) {url+='/staff/'+d.grant;method='PATCH';data.permissions=body.getAll('permissions');}
                else if ('staff' in d) url+='/staff';
                else return;
                const result=await api(url,{method,body:JSON.stringify(data)});
                if ('register' in d) {
                    history.replaceState(null,'','#business');
                    await start(result.id);
                    if (!status.textContent) status.textContent='Business registered. Complete verification below.';
                    return;
                }
            }
            await load();
        } catch(error) {if(!token())return signedOut();status.textContent=Object.values(error.fields || {}).flat().join(' ')||error.message;status.scrollIntoView();}
        finally {
            if ('register' in d) {
                submit.textContent='Register and continue';
                if (form.isConnected) form.querySelector('[role=alert]').textContent=status.textContent;
            }
            submit.disabled=false;
            delete form.dataset.busy;
        }
    };
    panel.onclick=async event=>{
        const el=event.target.closest('[data-action]');
        if (!el) return;
        const {action,id}=el.dataset;
        try {
            if (action==='variant') {
                el.closest('form').querySelector('[data-variants]').insertAdjacentHTML('beforeend',variantFields());
                return;
            }
            if (action==='dropVariant') {el.closest('[data-variant]').remove();return;}
            if(action==='movements'){
                const target=el.closest('[data-history]');
                target.textContent='Checking stock…';
                try{
                    const row=await api(endpoint()+'/offers/'+target.dataset.history+'/inventory?page='+id);
                    target.innerHTML='<p>'+Number(row.quantity_on_hand)+' on hand · '+Number(row.active_holds)+' active holds · '+(row.review_required?'Review required':'Counts match')+'</p>'+
                        (row.movements.data.map(m=>'<p>'+esc(m.created_at)+' · '+esc(m.movement_type)+' · '+Number(m.quantity_before)+' → '+Number(m.quantity_after)+' · '+esc(m.reason)+'</p>').join('')||'<p>No stock movements.</p>')+pager(row.movements,'movements');
                }catch(error){target.innerHTML=button('Retry history','movements',id);throw error;}
                return;
            }
            if (action==='instructions') {
                const info=await api('/admin/payouts/'+id+'/instructions');
                el.nextElementSibling.textContent='Seller '+info.seller_id+' · Profile '+info.profile_id+' · Reference '+('****'+info.reference.slice(-6))+' · '+money(info.amount_minor/100);
                return;
            }
            if (action==='export' || action==='statement') {
                const type=query.get('type')||'sales';
                const format=Number(id)===2?'xlsx':'csv';
                const path=action==='statement'?'/finance?format='+format+'&':'/reports/'+type+'?format='+format+'&totals=1&';
                const result=await fetch(API+endpoint()+path+query,{headers:{Authorization:'Bearer '+token(),Accept:'application/json'}});
                if(!result.ok) throw new Error('Export unavailable.');
                const link=document.createElement('a');
                link.href=URL.createObjectURL(await result.blob());
                link.download=action==='statement'?'statement.'+format:type+'.'+format;
                link.click();
                setTimeout(()=>URL.revokeObjectURL(link.href),30000);
                return;
            }
            if(['primary','earlier','deletePhoto'].includes(action)) {
                const gallery=el.closest('[data-gallery]');
                const path=endpoint()+'/products/'+gallery.dataset.gallery+'/media';
                if(action==='deletePhoto') {
                    if(!confirm('Remove this photo?')) return;
                    await api(path+'/'+id,{method:'DELETE'});
                } else {
                    const ids=Array.from(gallery.children,child=>child.dataset.picture);
                    const pos=ids.indexOf(id);
                    ids.splice(pos,1);
                    ids.splice(action==='primary'?0:Math.max(0,pos-1),0,id);
                    await api(path,{method:'PUT',body:JSON.stringify({ids})});
                }
                return await load();
            }
            if (action==='submitProduct' || action==='activate' || action==='deactivate') {
                await api(endpoint()+(action==='submitProduct'?'/products/'+id+'/submit':'/offers/'+id+'/'+action),{method:'POST'});
                return await load();
            }
            if (['document','logo'].includes(action)) {
                const res=await fetch(API+'/seller/accounts/'+el.closest('[data-seller]').dataset.seller+'/profiles/'+id+'/'+action,{headers:{Authorization:'Bearer '+token(),Accept:'application/json'}});
                if (!res.ok) throw new Error('Download unavailable.');
                const link=document.createElement('a');
                link.href=URL.createObjectURL(await res.blob());
                link.download=action+'-'+id;
                link.click();
                setTimeout(()=>URL.revokeObjectURL(link.href),30000);
                return;
            }
            if (action==='remove') {
                if (!confirm('Remove this member?'))return;
                await api(endpoint()+'/staff/'+id,{method:'DELETE'});
            } else if(review) page=Number(id);
            else query.set(action,id);
            await load();
        } catch(error){if(!token())return signedOut();status.textContent=error.message;}
    };
    find('[data-seller-logout]').onclick=async()=>{
        try {await api('/auth/logout',{method:'POST'});sessionStorage.removeItem(tokenKey);location.href='/';}
        catch(error){if(!token())return signedOut();status.textContent=error.message;}
    };
    await start();
}
