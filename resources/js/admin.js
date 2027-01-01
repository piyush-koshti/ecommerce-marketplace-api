import {validateCatalogueImage} from './catalogue-image';
import './dialogs';
for (const input of document.querySelectorAll('[data-file-limit]')) {
    input.addEventListener('change', async () => {
        const files = input.files;
        input.setCustomValidity(files.length ? 'Checking images…' : '');
        const total = Array.from(files).reduce((sum, file) => sum + file.size, 0);
        const requestLimit = Number(input.dataset.maxRequest);
        try {
            if (files.length > Number(input.dataset.maxFiles)) throw new Error('Select fewer files for this request.');
            if (requestLimit && total + 65536 > requestLimit) throw new Error('Selected images exceed the server request limit. Save smaller batches.');
            for (const file of files) await validateCatalogueImage(file, Number(input.dataset.fileLimit));
            if (files === input.files) input.setCustomValidity('');
        } catch (error) {
            if (files !== input.files) return;
            input.setCustomValidity(error.message);
            input.reportValidity();
        }
    });
}
for (const error of document.querySelectorAll('[data-error-field]')) {
    const name = error.dataset.errorField.replace(/\.([^.]+)/g, '[$1]');
    const inputs = document.querySelectorAll('#main form[method="post"] [name="' + CSS.escape(name) + '"]:not([type=hidden])');
    if (inputs.length !== 1) continue;
    const input = inputs[0];
    input.setAttribute('aria-invalid', 'true');
    input.setAttribute('aria-describedby', [input.getAttribute('aria-describedby'), error.id].filter(Boolean).join(' '));
    (input.closest('label') || input).after(error);
}

const confirmation = document.querySelector('#confirmation');
let confirmedForm;

const navigation = document.querySelector('#administration');
if (navigation) {
    const toggle = document.querySelector('#toggle-navigation');
    const groups = new Map();
    const sections = {
        Catalogue: ['products', 'catalogue', 'inventory', 'content'],
        Operations: ['orders', 'order-statuses', 'customers', 'sellers', 'support', 'checkout'],
        Finance: ['finance', 'balances', 'settlements'],
    };
    const menuOrder = [
        'catalogue/categories', 'products', 'catalogue/brands', 'catalogue/attributes', 'inventory', 'content',
        'customers', 'orders', 'sellers', 'order-statuses', 'checkout/shipping', 'checkout/tax', 'support', 'checkout/coupon',
    ];
    const rank = link => {
        const index = menuOrder.indexOf(new URL(link.href).pathname.slice('/admin/'.length));
        return index < 0 ? menuOrder.length : index;
    };
    const links = [...navigation.querySelectorAll('a')].sort((a, b) => rank(a) - rank(b));
    const parent = {
        'customer-fields': 'customers', 'customer-groups': 'customers', locations: 'settings', campaigns: 'marketing',
        vouchers: 'finance/ledger', finance: 'finance/ledger', balances: 'finance/ledger',
        settlements: 'finance/ledger',
    }[location.pathname.split('/')[2]];
    const current = links.map(link => new URL(link.href).pathname)
        .filter(path => path === location.pathname || (path !== '/admin' && location.pathname.startsWith(path + '/')))
        .sort((a, b) => b.length - a.length)[0] ?? (parent && '/admin/' + parent);
    for (const link of links) {
        const path = new URL(link.href).pathname;
        if (path === current) {
            link.setAttribute('aria-current', 'page');
        }
        if (path === '/admin') continue;
        const key = path.split('/')[2];
        const label = Object.keys(sections).find(name => sections[name].includes(key)) ?? 'Administration';
        if (!groups.has(label)) {
            const group = document.createElement('details');
            const summary = document.createElement('summary');
            const paths = {
                Catalogue: 'M3 7l9-5 9 5v10l-9 5-9-5z M3 7l9 5 9-5 M12 12v10',
                Operations: 'M3 4h12v13H3z M15 9h4l3 4v4h-7 M8 19a2 2 0 1 1-4 0 2 2 0 1 1 4 0 M21 19a2 2 0 1 1-4 0 2 2 0 1 1 4 0',
                Finance: 'M2 6l10-4 10 4H2 M5 9v9 M12 9v9 M19 9v9 M2 21h20',
                Administration: 'M12 2l9 4v6q0 6-9 10-9-4-9-10V6z M8 12l3 3 5-6',
            };
            summary.innerHTML = `<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="${paths[label]}"/></svg>${label}`;
            group.name = 'admin-sections';
            group.append(summary);
            const sync = () => summary.setAttribute('aria-expanded', String(group.open));
            group.addEventListener('toggle', sync);
            sync();
            navigation.append(group);
            groups.set(label, group);
        }
        groups.get(label).append(link);
        if (path === current) groups.get(label).open = true;
    }
    for (const label of ['Catalogue','Operations','Administration','Finance']) {
        if (groups.has(label)) navigation.append(groups.get(label));
    }
    if (!navigation.querySelector('details[open]') && groups.has('Catalogue')) groups.get('Catalogue').open = true;
    const sidebar = toggle.closest('aside');
    const resize = document.querySelector('#sidebar-size');
    const icons = {
        Overview: 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        Categories: 'M3 5h7l2 3h9v12H3z',
        Products: 'M4 7h16l1 14H3zM8 10V6a4 4 0 0 1 8 0v4',
        Brands: 'M3 3h9l9 9-9 9-9-9zM7 7h2v2H7z',
        Attributes: 'M3 6h18M3 12h18M3 18h18M7 3v6M16 9v6M10 15v6',
        Inventory: 'M3 4h18v5H3zM5 9v12h14V9M9 13h6',
        'Storefront content': 'M3 4h18v16H3zM3 9h18M10 9v11',
        Customers: 'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21a8 7 0 0 1 16 0',
        Orders: 'M4 3h16v18l-4-2-4 2-4-2-4 2zM8 8h8M8 13h6',
        Sellers: 'M3 10l2-7h14l2 7H3M5 10v11h14V10M10 21v-6h4v6',
        'Order Statuses': 'M3 6l2 2 4-5M12 6h9M3 16l2 2 4-5M12 16h9',
        'Shipping rules': 'M3 5h12v12H3zM15 10h4l3 4v3h-7M5 20h4M16 20h4',
        'GST rules': 'M4 20L20 4M4 4h5v5H4zM15 15h5v5h-5z',
        Support: 'M3 15v-3a9 9 0 0 1 18 0v6q0 3-4 3h-4M3 12h4v6H3zM17 12h4v6h-4z',
        Coupons: 'M2 5h20v5a2 2 0 0 0 0 4v5H2v-5a2 2 0 0 0 0-4zM15 5v14',
        Marketing: 'M3 9l17-6v16L3 13zM6 14l2 7h4l-2-6',
        Notifications: 'M4 17h16l-2-4V9a6 6 0 0 0-12 0v4zM10 20q2 3 4 0',
        'Email Templates': 'M2 5h20v14H2zM2 5l10 8 10-8',
        Settings: 'M12 4a8 8 0 1 0 .1 0M12 9a3 3 0 1 0 .1 0M12 1v4M12 19v4M1 12h4M19 12h4',
        'System health': 'M2 12h5l3-8 4 16 3-8h5',
        'Sales reports': 'M3 3v18h18M8 17v-5M13 17V5M18 17V9',
        Activity: 'M12 2a10 10 0 1 0 .1 0M12 6v6l5 3',
        'Staff access': 'M3 4l9-2 9 2v8q0 6-9 10-9-4-9-10zM8 12l3 3 5-6',
        'Product Reviews': 'M12 2l3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z',
        Finance: 'M3 5h18v14H3zM3 9h18M14 14h5',
    };
    for (const link of links) {
        const path = icons[link.textContent.trim()] || icons.Overview;
        link.insertAdjacentHTML('afterbegin', `<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="${path}"/></svg>`);
    }
    const tooltip = document.createElement('div');
    tooltip.id = 'sidebar-tip';
    tooltip.hidden = true;
    tooltip.setAttribute('aria-hidden', 'true');
    document.body.append(tooltip);
    const hideTip = () => tooltip.hidden = true;
    for (const item of [...navigation.querySelectorAll('a,summary'), resize]) {
        const showTip = () => {
            if (!sidebar.classList.contains('compact') || mobile.matches) return;
            const rect = item.getBoundingClientRect();
            tooltip.textContent = item.textContent.trim();
            tooltip.hidden = false;
            tooltip.style.top = Math.max(4, Math.min(innerHeight - tooltip.offsetHeight - 4, rect.top)) + 'px';
        };
        item.addEventListener('mouseenter', showTip);
        item.addEventListener('focus', showTip);
        item.addEventListener('mouseleave', hideTip);
        item.addEventListener('blur', hideTip);
    }
    navigation.addEventListener('scroll', hideTip);
    document.addEventListener('keydown', event => { if (event.key === 'Escape') hideTip(); });
    const setCompact = compact => {
        hideTip();
        sidebar.classList.toggle('compact', compact);
        resize.setAttribute('aria-expanded', String(!compact));
        resize.querySelector('span').textContent = compact ? 'Expand sidebar' : 'Collapse sidebar';
    };
    try { setCompact(localStorage.getItem('admin.compact') === 'true'); } catch { setCompact(false); }
    resize.addEventListener('click', () => {
        setCompact(!sidebar.classList.contains('compact'));
        try { localStorage.setItem('admin.compact', String(sidebar.classList.contains('compact'))); } catch { /* Storage disabled */ }
    });
    const drawer = document.querySelector('#navigation-drawer');
    const mobile = matchMedia('(width < 64rem)');
    const syncMenu = () => {
        hideTip();
        if (drawer.open) drawer.close();
        navigation.hidden = false;
        if (mobile.matches) drawer.append(navigation);
        else toggle.after(navigation);
        toggle.setAttribute('aria-expanded', String(!mobile.matches));
    };
    mobile.addEventListener('change', syncMenu);
    syncMenu();
    drawer.addEventListener('close', () => toggle.setAttribute('aria-expanded', String(!mobile.matches)));
    toggle.addEventListener('click', () => {
        if (!mobile.matches) return;
        drawer.showModal();
        toggle.setAttribute('aria-expanded', 'true');
    });
}

const template = document.querySelector('[data-template-body]');
if (template) {
    const samples = JSON.parse(template.dataset.templateBody);
    const sample = value => value.replace(/:[a-zA-Z_][a-zA-Z0-9_]*/g, key => samples[key] ?? key);
    const subject = template.form.elements.subject;
    if (subject) {
        const refreshSubject = () => {
            document.querySelector('[data-subject-preview]').textContent =
                sample(subject.value);
        };
        subject.addEventListener('input', refreshSubject);
        refreshSubject();
        const html = template.form.elements.html_body;
        const formatted = document.querySelector('[data-html-preview]');
        const refreshHtml = () => {
            formatted.replaceChildren();
            if (!html.value.trim()) {
                formatted.textContent = sample(template.value);
                return;
            }
            let parent = formatted;
            for (const part of html.value.split(/(<\/?(?:strong|em|p)>|<br>)/g)) {
                if (/^<(?:strong|em|p|br)>$/.test(part)) {
                    const child = document.createElement(part.slice(1, -1));
                    parent.append(child);
                    if (part !== '<br>') parent = child;
                } else if (parent !== formatted && part === '</' + parent.localName + '>') {
                    parent = parent.parentElement;
                } else {
                    parent.append(document.createTextNode(sample(part)));
                }
            }
        };
        html.addEventListener('input', refreshHtml);
        template.addEventListener('input', refreshHtml);
        refreshHtml();
    }
    const preview = () => {
        document.querySelector('[data-template-preview]').textContent =
            template.value.replace(/:[a-zA-Z_][a-zA-Z0-9_]*/g, key => samples[key] ?? key);
    };
    template.addEventListener('input', preview);
    preview();
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    const button = event.submitter;
    if (!button || form.method === 'dialog' || form.action.endsWith('/document')) return;

    if (form.hasAttribute('aria-busy')) {
        event.preventDefault();
        return;
    }

    if (form.method === 'post' && !/\/(login|logout)$/.test(form.action) && confirmedForm !== form) {
        event.preventDefault();
        confirmation.returnValue = '';
        const decision = form.elements.namedItem('decision')?.value;
        const removals = form.matches('[data-catalogue]') ? form.querySelectorAll('[name="remove[]"]:checked').length : 0;
        confirmation.querySelector('h2').textContent = removals ? 'Confirm image removal' : 'Confirm this change';
        confirmation.querySelector('[value=confirm]').textContent = removals ? 'Save changes' : 'Confirm';
        confirmation.querySelector('[data-summary]').textContent = removals
            ? 'The selected images will be removed when you save this product.' + (removals > 1 ? ' Selected: ' + removals + '.' : '')
            : [button.textContent.trim(), decision].filter(Boolean).join(' · ');
        confirmation.addEventListener('close', () => {
            if (confirmation.returnValue !== 'confirm') return;
            confirmedForm = form;
            form.requestSubmit(button);
            confirmedForm = undefined;
        }, { once: true });
        confirmation.showModal();
        return;
    }

    if (form.method === 'get' && button.name === 'format' && ['csv', 'xlsx'].includes(button.value)) return;

    form.setAttribute('aria-busy', 'true');
    button.dataset.originalLabel = button.textContent;
    button.textContent = 'Loading…';
});

window.addEventListener('pageshow', () => {
    for (const button of document.querySelectorAll('[data-original-label]')) {
        button.form.removeAttribute('aria-busy');
        button.textContent = button.dataset.originalLabel;
        delete button.dataset.originalLabel;
    }
});

for (const button of document.querySelectorAll('[data-panel]')) {
    const panel = document.getElementById(button.dataset.panel);
    panel.querySelector('form')?.addEventListener('keydown', event => {
        if (event.key === 'Enter' && event.target.matches('input:not([type=submit])')) {
            event.preventDefault();
            event.currentTarget.requestSubmit(event.currentTarget.querySelector('button:not([type=button])'));
        }
    });
    const sync = () => button.setAttribute('aria-expanded', String(!panel.hidden));
    button.onclick = () => { panel.hidden = !panel.hidden; sync(); };
    sync();
}
document.querySelector('dialog[data-auto-open]')?.showModal()
document.querySelectorAll('[data-catalogue]').forEach(form => {
    const tabs = [...form.querySelectorAll('[data-tab]')]
    const sections = [...form.querySelectorAll('section')]
    const show = index => sections.forEach((section, i) => {
        section.hidden = i !== index
        tabs[i].setAttribute('aria-pressed', String(i === index))
    })
    tabs.forEach((tab,i) => tab.onclick = () => show(i))
    show(form.querySelector("[data-photo-error]") ? 5 : Math.max(0, sections.findIndex(section => section.querySelector('[aria-invalid="true"]'))))
    form.addEventListener('invalid', event => {
        const index = sections.indexOf(event.target.closest('section'));
        if (index >= 0 && event.target === form.querySelector(':invalid')) {
            show(index);
            tabs[index].scrollIntoView({ block: 'nearest', inline: 'nearest' });
        }
    }, true)
    const previews = form.querySelector('[data-previews]')
    form.querySelector('[type=file]').onchange = event => {
        previews.querySelectorAll('img').forEach(img => URL.revokeObjectURL(img.src))
        previews.replaceChildren()
        const input = event.target
        const count = form.elements.upload_count
        count.disabled = false
        count.value = event.target.files.length
        const saved = form.querySelectorAll('input[name="remove[]"]').length
        Array.from(event.target.files).forEach((file,i) => {
            const card = form.querySelector('[data-image-card]').content.firstElementChild.cloneNode(true)
            const image = card.querySelector('img')
            image.onerror = () => { image.replaceWith('Preview unavailable') }
            const supported = ['image/png','image/jpeg','image/webp'].includes(file.type)
            if (supported) image.src = URL.createObjectURL(file)
            else image.replaceWith('Unsupported format')
            card.querySelector('p').textContent = 'Pending / ' + file.name + ' / ' + (file.size / 1048576).toFixed(2) + ' MiB'
            card.querySelector('[type=number]').value = saved + i
            const radio = card.querySelector('[type=radio]')
            radio.value = 'new' + i
            if (!saved && !i) radio.checked = true
            if (file.size > Number(input.dataset.fileLimit) || !supported) {
                const excess = file.size - Number(input.dataset.fileLimit)
                card.querySelector('p').textContent += !supported
                    ? ' / Select a JPEG, PNG or WebP.'
                    : ' / Too large by ' + excess.toLocaleString() + (excess === 1 ? ' byte.' : ' bytes.')
                card.querySelector('p').classList.add('text-red-800')
            }
            previews.append(card)
        })
    }
})

document.querySelectorAll('[data-insert-token], [data-format-tag]').forEach(button => {
    button.onclick = () => {
        const tag = button.dataset.formatTag
        const input = button.form.elements[tag ? 'html_body' : 'body']
        const selection = input.value.slice(input.selectionStart,input.selectionEnd)
        input.setRangeText(tag ? '<'+tag+'>'+selection+'</'+tag+'>' : button.dataset.insertToken,input.selectionStart,input.selectionEnd,'end')
        input.dispatchEvent(new Event('input',{bubbles:true}))
        input.focus()
    }
})

for (const reviewPage of document.querySelectorAll('[data-review-page], [data-sections]')) {
    const buttons = [...reviewPage.querySelectorAll('button[aria-controls]')];
    const activate = id => buttons.forEach(button => {
        const section = document.getElementById(button.getAttribute('aria-controls'));
        section.hidden = section.id !== id;
        button.setAttribute('aria-pressed', String(!section.hidden));
    });
    buttons.forEach(button => button.onclick = () => activate(button.getAttribute('aria-controls')));
    const form = reviewPage.closest('form');
    const invalid = form?.querySelector('[aria-invalid=true]')?.closest('section');
    activate(invalid?.id || (location.hash.startsWith('#variant-') && !form ? 'offers' : reviewPage.dataset.initial || 'general'));
    form?.addEventListener('invalid', event => {
        const section = event.target.closest('section');
        if (section && event.target === form.querySelector(':invalid')) activate(section.id);
    }, true);
}

const management = document.querySelector('#management-form');
if (management) {
    let dirty = false;
    management.addEventListener('input', () => dirty = true);
    management.addEventListener('change', () => dirty = true);
    management.addEventListener('submit', () => {
        if (confirmedForm === management) dirty = false;
    });
    window.addEventListener('beforeunload', event => {
        if (dirty) { event.preventDefault(); event.returnValue = true; }
    });
}

for (const tool of document.querySelectorAll('.admin-tools > :is(button,a)')) {
    if (!tool.title) tool.title = tool.textContent.trim();
}

for (const badge of document.querySelectorAll('.admin-badge:not([data-state])')) {
    badge.dataset.state = badge.textContent.trim().toLowerCase();
}

const actionIcons = {
    add: 'plus', create: 'plus', edit: 'edit', view: 'view', delete: 'delete',
    review: 'review', approve: 'approve', reject: 'reject', history: 'history',
    import: 'upload', export: 'download', csv: 'download', xlsx: 'download',
    filter: 'filter', filters: 'filter', reset: 'reset', clear: 'reset',
    save: 'save', print: 'print', more: 'more',
};

for (const action of document.querySelectorAll('#main :is(a,button,summary)')) {
    if (action.querySelector('svg') || action.closest('nav') || action.matches('[aria-controls]')) continue;
    const label = action.textContent.trim().toLowerCase();
    const icon = label.endsWith('history') ? 'history' : actionIcons[label.split(/\s+/)[0]];
    const template = document.getElementById('action-' + icon);
    if (!template) continue;
    action.prepend(template.content.cloneNode(true));
    action.dataset.actionIcon = icon;
}

for (const table of document.querySelectorAll('#main table')) {
    const container = table.closest('.overflow-x-auto');
    if (container && !container.hasAttribute('tabindex')) {
        container.tabIndex = 0;
        container.setAttribute('role', 'region');
        container.setAttribute('aria-label', table.caption?.innerText || table.querySelector('th')?.innerText || 'Records');
    }
}

const account = document.querySelector('#account-menu');
if (account) {
    const trigger = account.querySelector('summary');
    const items = [...account.querySelectorAll('a,button')];
    account.addEventListener('toggle', () => trigger.setAttribute('aria-expanded', String(account.open)));
    for (const type of ['click', 'focusin']) {
        document.addEventListener(type, event => {
            if (!account.contains(event.target)) account.open = false;
        });
    }
    account.addEventListener('keydown', event => {
        if (event.key === 'Escape' && account.open) {
            event.preventDefault();
            account.open = false;
            trigger.focus();
        }
        if (!['ArrowDown','ArrowUp'].includes(event.key)) return;
        event.preventDefault();
        account.open = true;
        const index = items.indexOf(document.activeElement);
        const down = event.key === 'ArrowDown';
        const next = index < 0 ? (down ? 0 : items.length - 1) : (index + (down ? 1 : -1) + items.length) % items.length;
        items[next].focus();
    });
}
