import './dialogs';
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
    const links = [...navigation.querySelectorAll('a')];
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
    const drawer = document.querySelector('#navigation-drawer');
    const mobile = matchMedia('(width < 64rem)');
    const syncMenu = () => {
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
        if (mobile.matches) drawer.showModal();
        else navigation.hidden = !navigation.hidden;
        toggle.setAttribute('aria-expanded', String(!navigation.hidden));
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
        confirmation.querySelector('[data-summary]').textContent =
            [button.textContent.trim(), decision].filter(Boolean).join(' · ');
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
        const requestLimit = Number(input.dataset.maxRequest)
        const total = Array.from(input.files).reduce((sum, file) => sum + file.size, 0)
        input.setCustomValidity(requestLimit && total + 65536 > requestLimit ? 'Selected images exceed the server request limit. Save smaller batches.' : '')
        input.reportValidity()
        const count = form.elements.upload_count
        count.disabled = false
        count.value = event.target.files.length
        const saved = form.querySelectorAll('input[name="remove[]"]').length
        Array.from(event.target.files).forEach((file,i) => {
            const card = document.createElement('article')
            card.className = 'min-w-0 space-y-2 rounded-xl border border-slate-200 p-3'
            card.innerHTML = '<img class="h-40 w-full rounded-lg bg-slate-50 object-contain" alt="Selected image"><p class="break-all text-xs"></p><label>Alternative text<input name="alt[]"></label><label>Order<input type="number" name="pending_order[]" min="0" max="999"></label><label><input type="radio" name="primary"> Primary</label>'
            card.querySelector('img').src = URL.createObjectURL(file)
            card.querySelector('p').textContent = file.name + ' / ' + (file.size / 1048576).toFixed(2) + ' MiB'
            card.querySelector('[type=number]').value = saved + i
            const radio = card.querySelector('[type=radio]')
            radio.value = 'new' + i
            if (!saved && !i) radio.checked = true
            if (file.size > Number(input.dataset.fileLimit) || !['image/png','image/jpeg','image/webp'].includes(file.type)) {
                card.querySelector('p').textContent += ' / Select a JPEG, PNG or WebP up to ' + (Number(input.dataset.fileLimit)/1048576).toFixed(2) + ' MiB.'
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
