/*
 * Kronos Obra — static preview (GitHub Pages).
 *
 * The real app is Laravel + Livewire. In the static copy made by export.mjs the
 * server calls are rewritten to these functions, which fake them in the browser:
 * sign-in, filters, search, sort, adding/editing/removing materials and toasts.
 * Changes live in sessionStorage only; nothing is saved anywhere.
 */
window.kStatic = (() => {
    const store = {
        get: (key, fallback) => JSON.parse(sessionStorage.getItem('kronos.' + key) ?? 'null') ?? fallback,
        set: (key, value) => sessionStorage.setItem('kronos.' + key, JSON.stringify(value)),
        forget: key => sessionStorage.removeItem('kronos.' + key),
    };

    const toast = message => window.dispatchEvent(new CustomEvent('toast', { detail: { message } }));
    const go = (page, message) => { location.href = page + (message ? '?toast=' + encodeURIComponent(message) : ''); };
    const fold = text => (text ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    const modal = name => window.Flux?.modal(name);

    // "?toast=…" shows a toast once Alpine (and the toast stack) is ready.
    document.addEventListener('alpine:initialized', () => {
        const message = new URLSearchParams(location.search).get('toast');
        if (message) {
            setTimeout(() => toast(message), 60);
            history.replaceState(null, '', location.pathname);
        }
        if (document.querySelector('[data-k-materials]')) restoreMaterials();
        if (document.querySelector('[data-k-count]')) restoreFilters();
    });

    // After "load", so the browser's own form restore can't blank the prefilled fields again.
    window.addEventListener('load', () => restoreSite());

    /* Sign-in ------------------------------------------------------------ */

    function signIn(phone) {
        let digits = (phone ?? '').replace(/\D+/g, '');
        digits = digits.replace(/^(00)?351(?=\d{9}$)/, '');

        if (digits === '') return Promise.resolve({ error: 'Insira o seu número de telemóvel.' });
        if (digits.length < 9 || digits.length > 15) return Promise.resolve({ error: 'O número tem de ter pelo menos 9 algarismos.' });

        store.set('signed_in', true);
        store.set('intro', true);
        return Promise.resolve({ url: 'inicio.html' });
    }

    function signOut() {
        sessionStorage.clear();
        location.href = 'index.html';
    }

    /* Novo pedido: site ------------------------------------------------- */

    // Choosing a site prefills its address (still editable), like the app does.
    function pickSite(select) {
        const address = document.getElementById('address');
        if (address) address.value = select.selectedOptions[0]?.dataset.address ?? '';
    }

    function saveSite(form) {
        const site = form.querySelector('#site');
        const address = form.querySelector('#address')?.value.trim() ?? '';
        if (!address) {
            toast('Indique a morada da obra.');
            form.querySelector('#address')?.focus();
            return;
        }
        store.set('site', { id: site.value, name: site.selectedOptions[0]?.text.trim() ?? '', address });
        location.href = 'materiais.html';
    }

    function restoreSite() {
        const site = store.get('site', null);
        const select = document.getElementById('site');
        const address = document.getElementById('address');
        if (!site) {
            // The exported HTML has no field values (Livewire fills them), so prefill from the shown site.
            if (select && address && !address.value) pickSite(select);
            return;
        }
        if (select && address) {
            select.value = site.id;
            address.value = site.address;
        }
        const name = document.querySelector('[data-k-site-name]');
        const line = document.querySelector('[data-k-site-address]');
        if (name) name.textContent = site.name;
        if (line) line.textContent = site.address;
    }

    /* Pedidos: search, Filtros, Ordenar ----------------------------------- */

    let term = '';

    function refilter() {
        const statuses = [...document.querySelectorAll('input[type=checkbox][value]:checked')].map(box => box.value);
        const applied = store.get('statuses', []);
        let visible = 0;

        document.querySelectorAll('a[data-status]').forEach(card => {
            const show = (applied.length === 0 || applied.includes(card.dataset.status))
                && (term === '' || fold(card.textContent).includes(fold(term)));
            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        document.querySelectorAll('section').forEach(section => {
            const cards = section.querySelectorAll('a[data-status]');
            if (cards.length) section.style.display = [...cards].some(card => card.style.display !== 'none') ? '' : 'none';
        });

        const count = document.querySelector('[data-k-count]');
        if (count) count.innerHTML = `<strong class="text-k-text">${visible}</strong> ${visible === 1 ? 'pedido' : 'pedidos'}`;

        return statuses;
    }

    function search(value) {
        term = value.trim();
        refilter();
    }

    function applyFilters() {
        store.set('statuses', [...document.querySelectorAll('input[type=checkbox][value]:checked')].map(box => box.value));
        refilter();
        modal('filters')?.close();
    }

    function clearFilters() {
        document.querySelectorAll('input[type=checkbox][value]').forEach(box => { box.checked = false; });
        document.querySelectorAll('[data-k-period]').forEach((pill, i) => setPeriod(pill, i === 0));
        applyFilters();
    }

    const SELECTED = ['border-k-text', 'bg-k-text', 'text-k-bg'];
    const UNSELECTED = ['border-k-border-strong', 'text-k-text-2', 'hover:border-k-text-4'];

    function setPeriod(pill, selected = true) {
        if (selected) pill.parentElement.querySelectorAll('[data-k-period]').forEach(other => other !== pill && setPeriod(other, false));
        pill.classList.remove(...(selected ? UNSELECTED : SELECTED));
        pill.classList.add(...(selected ? SELECTED : UNSELECTED));
        pill.setAttribute('aria-pressed', selected ? 'true' : 'false');
    }

    function restoreFilters() {
        const applied = store.get('statuses', []);
        document.querySelectorAll('input[type=checkbox][value]').forEach(box => { box.checked = applied.includes(box.value); });
        refilter();
    }

    /* Novo pedido: materials --------------------------------------------- */

    let removing = null;

    const materialsCount = () => document.querySelectorAll('[data-k-materials] article').length;

    function updateCounts() {
        const n = materialsCount();
        const label = n === 1 ? '1 material' : `${n} materiais`;
        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
        while (walker.nextNode()) {
            const node = walker.currentNode;
            if (/\b\d+ (material|materiais)\b/.test(node.nodeValue) && !node.parentElement.closest('article, [data-flux-modal]')) {
                node.nodeValue = node.nodeValue.replace(/\b\d+ (material|materiais)\b/, label);
            }
        }
        document.querySelectorAll('[data-k-send]').forEach(button => { button.disabled = n === 0; });
    }

    function confirmRemove(button) {
        removing = button.closest('article');
        const name = removing.querySelector('p')?.textContent.trim() ?? '';
        const dialog = document.querySelector('[data-k-remove-text]');
        if (dialog) dialog.textContent = `«${name.length > 80 ? name.slice(0, 79) + '…' : name}» sai deste pedido.`;
        modal('confirm-remove')?.show();
    }

    function remove() {
        if (removing) {
            const key = removing.dataset.kKey;
            const added = store.get('added', []);
            if (key?.startsWith('added-')) {
                store.set('added', added.filter(item => item.key !== key));
            } else if (key) {
                store.set('removed', [...store.get('removed', []), key]);
            }
            removing.remove();
            removing = null;
            updateCounts();
        }
        modal('confirm-remove')?.close();
        toast('Material removido');
    }

    function restoreMaterials() {
        const list = document.querySelector('[data-k-materials]');
        if (!list) return;

        const template = list.querySelector('article')?.cloneNode(true);
        store.get('removed', []).forEach(key => list.querySelector(`article[data-k-key="${key}"]`)?.remove());

        store.get('added', []).forEach(item => {
            if (!template) return;
            const card = template.cloneNode(true);
            card.dataset.kKey = item.key;
            card.querySelector('p').textContent = item.description;
            const meta = card.querySelectorAll(':scope > div span');
            if (meta[0]) meta[0].textContent = item.quantity;
            if (meta[1]) meta[1].textContent = 'Sem foto';
            const notes = card.querySelectorAll('p')[1];
            if (notes) notes.textContent = item.notes; else if (item.notes) {
                const p = document.createElement('p');
                p.className = 'mt-2 text-[13px] text-k-text-3 break-words';
                p.textContent = item.notes;
                card.querySelector('div').appendChild(p);
            }
            const last = [...list.querySelectorAll('article')].pop();
            if (last) last.after(card); else list.querySelector('a')?.after(card);
        });

        list.querySelectorAll('article').forEach((card, i) => {
            const badge = card.querySelector('span');
            if (badge && /^\d+$/.test(badge.textContent.trim())) badge.textContent = i + 1;
        });

        updateCounts();
    }

    function saveItem(form, editing) {
        const value = id => form.querySelector('#' + id)?.value.trim() ?? '';
        const missing = [['quantity', 'Indique a quantidade.'], ['unit', 'Escolha a unidade.'], ['description', 'Descreva o material.']]
            .find(([id]) => value(id) === '');
        if (missing) {
            toast(missing[1]);
            form.querySelector('#' + missing[0])?.focus();
            return;
        }

        if (!editing) {
            const unit = form.querySelector('#unit');
            store.set('added', [...store.get('added', []), {
                key: 'added-' + Date.now(),
                description: value('description'),
                quantity: `${value('quantity').replace('.', ',')} ${unit.options[unit.selectedIndex].text.trim()}`,
                notes: value('notes'),
            }]);
        }

        go('materiais.html', editing ? 'Alterações guardadas' : 'Material adicionado');
    }

    function send() {
        store.forget('added');
        store.forget('removed');
        store.forget('site');
        go('pedidos.html', 'Pedido enviado');
    }

    return {
        toast, go, signIn, pickSite, saveSite, signOut, search, applyFilters, clearFilters, setPeriod, restoreFilters,
        confirmRemove, remove, saveItem, send,
        unavailable: () => toast('Indisponível nesta pré-visualização'),
        photo: () => toast('As fotos não são guardadas nesta pré-visualização'),
        consumeIntro: () => { const show = store.get('intro', false); store.forget('intro'); return show; },
    };
})();
