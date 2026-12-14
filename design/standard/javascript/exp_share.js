/* exp_share pop-up (ES module, loaded on demand by exp_share_loader.js). Vanilla, no library.
   A modal <dialog> with a grid of share actions: recently used first, a search field when there are many,
   keyboard navigation, a bottom sheet on narrow screens. Sub-panels: Mastodon server, QR code (its encoder is
   loaded only then), GitHub Gist hint, pastebin confirmation. Nothing is sent to another site until the visitor
   picks it. GNU GPL v2.0 or later. */
import { ICONS } from './exp_share_icons.js';

const d = document, w = window;
const NS = 'http://www.w3.org/2000/svg';
const RECENT_KEY = 'exp-share-recent', MASTODON_KEY = 'exp-share-mastodon';
let C = null, S = {}, dlg = null, opener = null, view = null, toastEl = null, toastTimer = 0;

/* --- the page --------------------------------------------------------------------------------------------- */

function page() {
    const canon = d.querySelector('link[rel="canonical"]');
    let url = w.location.href.split('#')[0];
    if (canon && /^https?:/i.test(canon.href)) { url = canon.href; }
    const og = d.querySelector('meta[property="og:title"]');
    const h1 = d.querySelector('h1');
    const title = ((og && og.content) || (h1 && h1.textContent) || d.title || url).replace(/\s+/g, ' ').trim();
    let path = w.location.pathname;
    try { const u = new URL(url); if (u.origin === w.location.origin) { path = u.pathname; } } catch (e) { /* keep */ }
    return { url, title, path };
}

function today() {
    const t = new Date();
    return t.getFullYear() + '-' + String(t.getMonth() + 1).padStart(2, '0') + '-' + String(t.getDate()).padStart(2, '0');
}

function printURL(path) {
    const base = C.base || '';
    const rest = base && path.indexOf(base + '/') === 0 ? path.slice(base.length) : (path === base ? '/' : path);
    return C.print + (rest === '/' ? '' : rest);
}

/* The page's main text as Markdown (for the gist): headings, paragraphs, lists, code, quotes, links, tables. */
function markdown(root) {
    const skip = new Set(['SCRIPT', 'STYLE', 'NOSCRIPT', 'TEMPLATE', 'NAV', 'FORM', 'BUTTON', 'INPUT', 'SELECT',
        'TEXTAREA', 'SVG', 'IFRAME', 'OBJECT', 'EMBED', 'CANVAS', 'DIALOG', 'IMG', 'PICTURE', 'VIDEO', 'AUDIO']);
    const skipSel = C.skip || '';
    const ws = (s) => s.replace(/\s+/g, ' ');
    const inline = (el) => {
        let s = '';
        el.childNodes.forEach((n) => {
            if (n.nodeType === 3) { s += ws(n.nodeValue); return; }
            if (n.nodeType !== 1 || skip.has(n.nodeName) || n.hidden || n.getAttribute('aria-hidden') === 'true') { return; }
            if (skipSel && n.matches(skipSel)) { return; }
            const t = n.nodeName;
            if (t === 'BR') { s += '\n'; } else if (t === 'CODE' || t === 'KBD' || t === 'SAMP') { s += '`' + n.textContent.replace(/`/g, "'") + '`'; } else if (t === 'A' && n.href && !/^(javascript|data):/i.test(n.href)) {
                const x = inline(n).trim(); s += x ? '[' + x.replace(/[[\]]/g, '') + '](' + n.href + ')' : '';
            } else if ((t === 'STRONG' || t === 'B') && n.textContent.trim()) { s += '**' + inline(n).trim() + '** '; } else if ((t === 'EM' || t === 'I') && n.textContent.trim()) { s += '*' + inline(n).trim() + '* '; } else { s += inline(n); }
        });
        return s;
    };
    const block = (el, depth) => {
        let s = '';
        el.childNodes.forEach((n) => {
            if (n.nodeType === 3) { s += ws(n.nodeValue); return; }
            if (n.nodeType !== 1 || skip.has(n.nodeName) || n.hidden || n.getAttribute('aria-hidden') === 'true') { return; }
            if (skipSel && n.matches(skipSel)) { return; }
            const t = n.nodeName;
            if (/^H[1-6]$/.test(t)) { s += '\n\n' + '#'.repeat(+t[1]) + ' ' + inline(n).trim() + '\n\n'; } else if (t === 'PRE') { s += '\n\n```\n' + n.textContent.replace(/\s+$/, '') + '\n```\n\n'; } else if (t === 'BLOCKQUOTE') { s += '\n\n> ' + block(n, depth).trim().replace(/\n/g, '\n> ') + '\n\n'; } else if (t === 'UL' || t === 'OL') {
                let i = 1; s += '\n';
                Array.from(n.children).filter((li) => li.nodeName === 'LI').forEach((li) => {
                    const mark = t === 'OL' ? (i++) + '. ' : '- ';
                    s += '\n' + '  '.repeat(depth) + mark + block(li, depth + 1).trim().replace(/\n{2,}/g, '\n').replace(/\n/g, '\n' + '  '.repeat(depth + 1));
                });
                s += '\n\n';
            } else if (t === 'TABLE') {
                const rows = Array.from(n.querySelectorAll('tr')).map((tr) => '| ' + Array.from(tr.children).map((c) => ws(inline(c)).trim().replace(/\|/g, '/')).join(' | ') + ' |');
                if (rows.length > 1) { rows.splice(1, 0, rows[0].replace(/[^|]+/g, ' --- ')); }
                s += '\n\n' + rows.join('\n') + '\n\n';
            } else if (t === 'HR') { s += '\n\n---\n\n'; } else if (t === 'BR') { s += '\n'; } else if (/^(P|DIV|SECTION|ARTICLE|MAIN|HEADER|FOOTER|ASIDE|FIGURE|FIGCAPTION|DL|DT|DD|DETAILS|SUMMARY)$/.test(t)) { s += '\n\n' + block(n, depth).trim() + '\n\n'; } else { s += inline(n); }
        });
        return s;
    };
    return block(root, 0).replace(/[ \t]+\n/g, '\n').replace(/\n{3,}/g, '\n\n').trim();
}

/* --- small helpers --------------------------------------------------------------------------------------- */

function el(tag, attrs, kids) {
    const e = d.createElement(tag);
    Object.entries(attrs || {}).forEach(([k, v]) => {
        if (v === null || v === undefined || v === false) { return; }
        if (k === 'text') { e.textContent = v; } else if (k.startsWith('on')) { e.addEventListener(k.slice(2), v); } else { e.setAttribute(k, v === true ? '' : v); }
    });
    (kids || []).forEach((k) => { if (k) { e.append(k); } });
    return e;
}

function icon(name, cls) {
    const def = ICONS[name] || ICONS.share;
    const s = d.createElementNS(NS, 'svg');
    s.setAttribute('viewBox', def[0]);
    s.setAttribute('aria-hidden', 'true');
    s.setAttribute('focusable', 'false');
    s.setAttribute('class', cls || 'exp-share-icon');
    s.innerHTML = def[1];
    return s;
}

function t(key, service) { return (S[key] || key).replace('%service', service || ''); }

async function copy(text) {
    try {
        if (navigator.clipboard && w.isSecureContext) { await navigator.clipboard.writeText(text); return true; }
    } catch (e) { /* fall back */ }
    const a = el('textarea', { readonly: true, class: 'exp-share-sr' });
    a.value = text;
    (dlg && dlg.open ? dlg : d.body).append(a);
    a.select();
    let ok = false;
    try { ok = d.execCommand('copy'); } catch (e) { ok = false; }
    a.remove();
    return ok;
}

function store(key, value) {
    try { if (value === undefined) { return w.localStorage.getItem(key); } w.localStorage.setItem(key, value); } catch (e) { /* private mode */ }
    return null;
}

function recent() {
    try { const r = JSON.parse(store(RECENT_KEY) || '[]'); return Array.isArray(r) ? r : []; } catch (e) { return []; }
}
function remember(id) {
    const r = recent().filter((x) => x !== id);
    r.unshift(id);
    store(RECENT_KEY, JSON.stringify(r.slice(0, 8)));
}

/* --- toast ----------------------------------------------------------------------------------------------- */

export function toast(key, kind) {
    if (!toastEl) {
        toastEl = el('div', { class: 'exp-share-toast', role: 'status', 'aria-live': 'polite', popover: 'manual' });
        d.body.append(toastEl);
    }
    toastEl.replaceChildren(icon(kind === 'error' ? 'close' : 'check', 'exp-share-toast-icon'), el('span', { text: t(key) }));
    toastEl.classList.toggle('is-error', kind === 'error');
    try { if (toastEl.showPopover) { toastEl.hidePopover(); toastEl.showPopover(); } } catch (e) { /* not supported */ }
    toastEl.classList.add('is-on');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toastEl.classList.remove('is-on');
        setTimeout(() => { try { toastEl.hidePopover && toastEl.hidePopover(); } catch (e) { /* closed */ } }, 200);
    }, 2200);
}

/* --- actions --------------------------------------------------------------------------------------------- */

const enc = encodeURIComponent;
const NETWORKS = {
    x: { label: 'X', href: (p) => 'https://x.com/intent/tweet?text=' + enc(p.title) + '&url=' + enc(p.url) },
    bluesky: { label: 'Bluesky', href: (p) => 'https://bsky.app/intent/compose?text=' + enc(p.title + ' ' + p.url) },
    linkedin: { label: 'LinkedIn', href: (p) => 'https://www.linkedin.com/sharing/share-offsite/?url=' + enc(p.url) },
    facebook: { label: 'Facebook', href: (p) => 'https://www.facebook.com/sharer/sharer.php?u=' + enc(p.url) },
    reddit: { label: 'Reddit', href: (p) => 'https://www.reddit.com/submit?url=' + enc(p.url) + '&title=' + enc(p.title) },
    hackernews: { label: 'Hacker News', href: (p) => 'https://news.ycombinator.com/submitlink?u=' + enc(p.url) + '&t=' + enc(p.title) },
    telegram: { label: 'Telegram', href: (p) => 'https://t.me/share/url?url=' + enc(p.url) + '&text=' + enc(p.title) },
    whatsapp: { label: 'WhatsApp', href: (p) => 'https://wa.me/?text=' + enc(p.title + ' ' + p.url) }
};

const COPIES = {
    copy_link: { icon: 'link', text: (p) => p.url },
    copy_title_link: { icon: 'copy', text: (p) => p.title + '\n' + p.url },
    copy_markdown: { icon: 'markdown', text: (p) => '[' + p.title.replace(/[[\]]/g, '') + '](' + p.url + ')' },
    copy_citation: { icon: 'quote', text: (p) => p.title + '. ' + (C.site ? C.site + '. ' : '') + p.url + ' (' + t('retrieved') + ' ' + today() + ').' },
    copy_slack: { icon: 'slack', text: (p) => '*' + p.title + '*\n' + p.url }
};

/* every action: { id, label, icon, href? , run? } */
function actions(p) {
    const list = [];
    C.actions.forEach((id) => {
        if (COPIES[id]) {
            list.push({ id, label: t(id), icon: COPIES[id].icon, run: (tile) => copyTile(tile, COPIES[id].text(p)) });
        } else if (NETWORKS[id]) {
            list.push({ id, label: NETWORKS[id].label, icon: id, href: NETWORKS[id].href(p), external: true });
        } else if (id === 'native') {
            if (navigator.share) { list.push({ id, label: t('native'), icon: 'native', run: () => navigator.share({ title: p.title, url: p.url }).catch(() => {}) }); }
        } else if (id === 'email') {
            list.push({ id, label: t('email'), icon: 'email', href: 'mailto:?subject=' + enc(p.title) + '&body=' + enc(p.title + '\n\n' + p.url) });
        } else if (id === 'mastodon') {
            list.push({ id, label: 'Mastodon', icon: 'mastodon', run: () => panelMastodon(p) });
        } else if (id === 'qr') {
            list.push({ id, label: t('qr'), icon: 'qr', run: () => panelQR(p) });
        } else if (id === 'print') {
            list.push({ id, label: t('print'), icon: 'print', href: printURL(p.path) });
        } else if (id === 'book' && C.book) {
            list.push({ id, label: t('book'), icon: 'book', href: C.book });
        } else if (id === 'gist') {
            list.push({ id, label: t('gist'), icon: 'github', run: () => gist(p) });
        } else if (id === 'pastebin' && C.pastebins && C.pastebins.length) {
            list.push({ id, label: t('pastebin'), icon: 'paste', run: () => panelPaste(p) });
        }
    });
    const r = recent().filter((id) => list.some((a) => a.id === id)).slice(0, Math.max(0, C.recent | 0));
    return r.map((id) => list.find((a) => a.id === id)).concat(list.filter((a) => !r.includes(a.id)));
}

async function copyTile(tile, text) {
    const ok = await copy(text);
    if (ok) {
        tile.classList.add('is-done');
        setTimeout(() => tile.classList.remove('is-done'), 1400);
        toast('copied');
    } else {
        toast('copyfail', 'error');
    }
}

async function gist(p) {
    const root = d.querySelector(C.content || 'main') || d.body;
    const text = '# ' + p.title + '\n\n<' + p.url + '>\n\n' + markdown(root) + '\n';
    const ok = await copy(text);
    panel(t('gist'), [
        el('p', { class: 'exp-share-note', text: ok ? t('gist_hint') : t('copyfail') }),
        ok ? null : el('textarea', { class: 'exp-share-text', readonly: true, rows: 6 }, [d.createTextNode(text)]),
        el('a', { class: 'exp-share-primary', href: 'https://gist.github.com/', target: '_blank', rel: 'noopener noreferrer' },
            [icon('github'), el('span', { text: t('open', 'GitHub Gist') })])
    ]);
}

/* --- the dialog ------------------------------------------------------------------------------------------ */

function build() {
    dlg = el('dialog', { class: 'exp-share-dialog', 'aria-labelledby': 'exp-share-title' });
    dlg.addEventListener('click', (e) => { if (e.target === dlg) { close(); } });
    dlg.addEventListener('close', () => {
        d.documentElement.classList.remove('exp-share-open');
        if (opener && opener.isConnected) { opener.focus(); }
    });
    dlg.addEventListener('keydown', onKey);
    dlg.addEventListener('cancel', (e) => { if (view === 'panel') { e.preventDefault(); grid(); } });
    d.body.append(dlg);
}

function close() {
    if (!dlg || !dlg.open) { return; }
    dlg.classList.add('is-closing');
    const done = () => { dlg.classList.remove('is-closing'); if (dlg.open) { dlg.close(); } };
    if (w.matchMedia('(prefers-reduced-motion: reduce)').matches) { done(); } else { setTimeout(done, 120); }
}

function head(title, back) {
    return el('div', { class: 'exp-share-head' }, [
        back ? el('button', { type: 'button', class: 'exp-share-iconbtn exp-share-back', 'aria-label': t('back'), title: t('back'), onclick: () => grid() }, [icon('back', 'exp-share-icon exp-share-flip')]) : null,
        el('h2', { id: 'exp-share-title', class: 'exp-share-title', text: title }),
        el('button', { type: 'button', class: 'exp-share-iconbtn', 'aria-label': t('close'), title: t('close'), onclick: close }, [icon('close')])
    ]);
}

function grid() {
    const p = page();
    const list = actions(p);
    const ul = el('ul', { class: 'exp-share-grid', role: 'list' });
    list.forEach((a) => {
        const body = [el('span', { class: 'exp-share-tile-icon' }, [icon(a.icon), icon('check', 'exp-share-icon exp-share-tile-check')]), el('span', { class: 'exp-share-tile-label', text: a.label })];
        const attrs = { class: 'exp-share-tile exp-share-a-' + a.id, 'data-action': a.id, 'data-search': (a.label + ' ' + a.id).toLowerCase() };
        let tile;
        if (a.href) {
            tile = el('a', Object.assign(attrs, { href: a.href }, a.external ? { target: '_blank', rel: 'noopener noreferrer' } : {}), body);
            tile.addEventListener('click', () => { remember(a.id); if (a.external) { setTimeout(close, 50); } });
        } else {
            tile = el('button', Object.assign(attrs, { type: 'button' }), body);
            tile.addEventListener('click', () => { remember(a.id); a.run(tile); });
        }
        ul.append(el('li', {}, [tile]));
    });
    const kids = [head(t('title'), false)];
    if (C.searchFrom > 0 && list.length >= C.searchFrom) {
        const empty = el('p', { class: 'exp-share-empty', hidden: true, text: t('nomatch') });
        const input = el('input', { type: 'search', class: 'exp-share-search', placeholder: t('search'), 'aria-label': t('search'), autocomplete: 'off', enterkeyhint: 'go' });
        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            let shown = 0;
            ul.querySelectorAll('.exp-share-tile').forEach((x) => { const on = !q || x.dataset.search.includes(q); x.parentNode.hidden = !on; shown += on ? 1 : 0; });
            empty.hidden = shown > 0;
        });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { const f = ul.querySelector('li:not([hidden]) .exp-share-tile'); if (f) { e.preventDefault(); f.click(); } }
            if (e.key === 'ArrowDown') { const f = ul.querySelector('li:not([hidden]) .exp-share-tile'); if (f) { e.preventDefault(); f.focus(); } }
        });
        kids.push(el('div', { class: 'exp-share-searchrow' }, [icon('search', 'exp-share-icon exp-share-search-icon'), input]), empty);
    }
    kids.push(el('div', { class: 'exp-share-body' }, [ul]));
    show(kids, 'grid');
}

function panel(title, kids) {
    show([head(title, true), el('div', { class: 'exp-share-body exp-share-panel' }, kids)], 'panel');
}

function show(kids, name) {
    view = name;
    const inner = el('div', { class: 'exp-share-inner' }, kids);
    dlg.replaceChildren(inner);
    const f = dlg.querySelector('.exp-share-search, .exp-share-panel input, .exp-share-panel .exp-share-primary, .exp-share-tile, .exp-share-panel button')
        || dlg.querySelector('.exp-share-back, .exp-share-iconbtn');
    if (f) { f.focus(); }
}

function onKey(e) {
    /* Esc belongs to the dialog (close, or back from a panel): the page's own Esc handlers (menus) never see it */
    if (e.key === 'Escape') { e.stopPropagation(); return; }
    if (e.key === 'Tab') {
        const f = Array.from(dlg.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), textarea, [tabindex]:not([tabindex="-1"])'))
            .filter((x) => x.offsetParent !== null);
        if (!f.length) { return; }
        const i = f.indexOf(d.activeElement);
        if (e.shiftKey && i <= 0) { e.preventDefault(); f[f.length - 1].focus(); } else if (!e.shiftKey && i === f.length - 1) { e.preventDefault(); f[0].focus(); }
        return;
    }
    if (!['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(e.key) || !d.activeElement.classList.contains('exp-share-tile')) { return; }
    const tiles = Array.from(dlg.querySelectorAll('li:not([hidden]) > .exp-share-tile'));
    const i = tiles.indexOf(d.activeElement);
    const top = tiles[0].getBoundingClientRect().top;
    const cols = Math.max(1, tiles.filter((x) => Math.abs(x.getBoundingClientRect().top - top) < 2).length);
    const rtl = getComputedStyle(dlg).direction === 'rtl';
    let n = i;
    if (e.key === 'ArrowRight') { n = i + (rtl ? -1 : 1); } else if (e.key === 'ArrowLeft') { n = i + (rtl ? 1 : -1); } else if (e.key === 'ArrowDown') { n = i + cols; } else if (e.key === 'ArrowUp') { n = i - cols; } else if (e.key === 'Home') { n = 0; } else if (e.key === 'End') { n = tiles.length - 1; }
    if (n < 0 && e.key === 'ArrowUp') { const s = dlg.querySelector('.exp-share-search'); if (s) { e.preventDefault(); s.focus(); return; } }
    n = Math.min(tiles.length - 1, Math.max(0, n));
    e.preventDefault();
    tiles[n].focus();
}

/* --- panels ---------------------------------------------------------------------------------------------- */

function panelMastodon(p) {
    const input = el('input', { type: 'text', class: 'exp-share-input', id: 'exp-share-mastodon', inputmode: 'url', autocomplete: 'off', spellcheck: 'false', placeholder: C.mastodon || 'mastodon.social' });
    input.value = store(MASTODON_KEY) || C.mastodon || '';
    const form = el('form', { class: 'exp-share-form' }, [
        el('label', { for: 'exp-share-mastodon', class: 'exp-share-label', text: t('mastodon_server') }),
        input,
        el('button', { type: 'submit', class: 'exp-share-primary' }, [icon('mastodon'), el('span', { text: t('mastodon_go') })])
    ]);
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const host = input.value.trim().replace(/^https?:\/\//i, '').replace(/\/.*$/, '').toLowerCase();
        if (!/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+(:\d+)?$/.test(host)) { input.setAttribute('aria-invalid', 'true'); input.focus(); return; }
        store(MASTODON_KEY, host);
        w.open('https://' + host + '/share?text=' + enc(p.title + ' ' + p.url), '_blank', 'noopener,noreferrer');
        close();
    });
    panel('Mastodon', [form]);
}

async function panelQR(p) {
    const box = el('div', { class: 'exp-share-qr', role: 'img', 'aria-label': t('qr') + ': ' + p.url });
    panel(t('qr'), [box, el('p', { class: 'exp-share-note', text: t('qr_hint') }), el('p', { class: 'exp-share-url', text: p.url })]);
    try {
        const { qrSvgPath } = await import('./exp_share_qr.js');
        const q = qrSvgPath(p.url);
        const s = d.createElementNS(NS, 'svg');
        s.setAttribute('viewBox', '0 0 ' + q.size + ' ' + q.size);
        s.setAttribute('shape-rendering', 'crispEdges');
        s.setAttribute('aria-hidden', 'true');
        s.innerHTML = '<rect class="exp-share-qr-bg" width="' + q.size + '" height="' + q.size + '"/><path class="exp-share-qr-fg" d="' + q.path + '"/>';
        box.append(s);
    } catch (e) {
        box.append(el('p', { class: 'exp-share-note', text: t('copyfail') }));
    }
}

function panelPaste(p) {
    let service = C.pastebins[0].id;
    const name = () => C.pastebins.find((x) => x.id === service).name;
    const warn = el('p', { class: 'exp-share-warn', id: 'exp-share-warn', text: t('paste_warn', name()) });
    const choices = el('div', { class: 'exp-share-choices', role: 'radiogroup', 'aria-label': t('pastebin') });
    C.pastebins.forEach((s, i) => {
        const r = el('input', { type: 'radio', name: 'exp-share-service', value: s.id, id: 'exp-share-svc-' + s.id, checked: i === 0 });
        r.addEventListener('change', () => { service = s.id; warn.textContent = t('paste_warn', name()); });
        choices.append(el('label', { class: 'exp-share-choice', for: 'exp-share-svc-' + s.id }, [r, el('span', { text: s.name })]));
    });
    const status = el('div', { class: 'exp-share-status', role: 'status', 'aria-live': 'polite' });
    const go = el('button', { type: 'button', class: 'exp-share-primary exp-share-danger', 'aria-describedby': 'exp-share-warn' }, [icon('paste'), el('span', { text: t('paste_go') })]);
    const cancel = el('button', { type: 'button', class: 'exp-share-secondary', text: t('cancel'), onclick: () => grid() });
    go.addEventListener('click', async () => {
        go.disabled = true; cancel.disabled = true;
        choices.querySelectorAll('input').forEach((x) => { x.disabled = true; });
        status.textContent = t('paste_busy');
        const hdr = { 'X-Exp-Share': '1' };
        try {
            const tk = await fetch(C.token, { credentials: 'same-origin', headers: hdr, cache: 'no-store' }).then((r) => r.json());
            const body = new URLSearchParams({ token: tk.token || '', path: p.path, service, confirm: '1' });
            const r = await fetch(C.paste, { method: 'POST', credentials: 'same-origin', headers: hdr, body });
            const j = await r.json().catch(() => ({}));
            if (!r.ok || !j.ok) { throw new Error(r.status === 429 ? 'paste_limit' : 'paste_fail'); }
            const copied = await copy(j.url);
            const kids = [el('a', { class: 'exp-share-url exp-share-link', href: j.url, target: '_blank', rel: 'noopener noreferrer', text: j.url })];
            if (j.removal) { kids.push(el('a', { class: 'exp-share-remove', href: j.removal, target: '_blank', rel: 'noopener noreferrer', text: t('paste_remove') })); }
            status.replaceChildren(el('p', { class: 'exp-share-ok', text: copied ? t('paste_done') : j.service }), ...kids);
            go.hidden = true; cancel.disabled = false; cancel.textContent = t('back');
            status.querySelector('.exp-share-link').focus();
            if (copied) { toast('copied'); }
        } catch (e) {
            status.replaceChildren(el('p', { class: 'exp-share-error', text: t(/^paste_/.test(e.message) ? e.message : 'paste_fail') }));
            go.disabled = false; cancel.disabled = false;
            choices.querySelectorAll('input').forEach((x) => { x.disabled = false; });
        }
    });
    panel(t('pastebin'), [choices, warn, el('div', { class: 'exp-share-row' }, [go, cancel]), status]);
}

/* --- the API the loader uses ----------------------------------------------------------------------------- */

export function init(config) {
    if (C) { return; }
    C = config;
    S = config.strings || {};
}

/* The visible part of the page (the visual viewport) for the bottom sheet: on a phone a page wider than the screen
   widens the layout viewport, and 100% would follow it off screen. Kept in an adopted stylesheet, no style attribute. */
let vvSheet = null;
function fitViewport() {
    const vv = w.visualViewport;
    if (!vv || !d.adoptedStyleSheets || typeof CSSStyleSheet !== 'function') { return; }
    try {
        if (!vvSheet) { vvSheet = new CSSStyleSheet(); d.adoptedStyleSheets = d.adoptedStyleSheets.concat(vvSheet); }
        vvSheet.replaceSync(':root{--exp-share-vw:' + Math.round(vv.width) + 'px;--exp-share-vx:' + Math.round(vv.offsetLeft) + 'px;--exp-share-vb:' + Math.round(vv.offsetTop + vv.height) + 'px;--exp-share-vh:' + Math.round(vv.height) + 'px}');
    } catch (e) { /* older browser: the sheet uses 100% */ }
}

export function open(button) {
    opener = button;
    if (!dlg) {
        build();
        if (w.visualViewport) { w.visualViewport.addEventListener('resize', fitViewport); w.visualViewport.addEventListener('scroll', fitViewport); }
    }
    fitViewport();
    grid();
    d.documentElement.classList.add('exp-share-open');
    dlg.showModal();
    const f = dlg.querySelector('.exp-share-search, .exp-share-tile');
    if (f) { f.focus(); }
}

if (w.expShareReady) { w.expShareReady({ init, open, toast }); }
