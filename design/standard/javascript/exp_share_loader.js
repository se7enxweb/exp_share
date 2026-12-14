/* exp_share loader (~1 KB): the only script of exp_share on a page. It waits for the visitor: on the first hover,
   focus or touch of a Share button it hints the browser to fetch the pop-up (modulepreload, preload, config); on
   the click it loads the pop-up's module and styles and opens it. window.expShare.copyLink() copies the page's
   address (for keyboard shortcuts). No request to any other site, ever, until the visitor picks one. */
(function (w, d) {
    'use strict';
    var conf = null, ready = null, hinted = false;
    function pick(e) { return e.target && e.target.closest ? e.target.closest('[data-exp-share]') : null; }
    function first() { return d.querySelector('[data-exp-share]'); }
    function config(b) {
        return conf || (conf = fetch(b.getAttribute('data-exp-share'), { credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); }));
    }
    function link(rel, href, as) {
        var l = d.createElement('link'); l.rel = rel; l.href = href; if (as) { l.as = as; }
        d.head.appendChild(l); return l;
    }
    function hint(b) {
        if (hinted || !b) { return; }
        hinted = true;
        link('modulepreload', b.getAttribute('data-exp-share-js'));
        link('preload', b.getAttribute('data-exp-share-css'), 'style');
        config(b).catch(function () { conf = null; });
    }
    function load(b) {
        if (!ready) {
            hint(b);
            var css = new Promise(function (ok) { var l = link('stylesheet', b.getAttribute('data-exp-share-css')); l.onload = l.onerror = ok; });
            var mod = new Promise(function (ok, no) {
                w.expShareReady = ok;
                var s = d.createElement('script'); s.type = 'module'; s.src = b.getAttribute('data-exp-share-js');
                s.onerror = no; d.head.appendChild(s);
            });
            ready = Promise.all([mod, config(b), css]).then(function (r) { r[0].init(r[1]); return r[0]; });
            ready.catch(function () { ready = null; conf = null; });
        }
        return ready;
    }
    function open(b) {
        b.setAttribute('aria-busy', 'true');
        return load(b).then(function (m) { b.removeAttribute('aria-busy'); m.open(b); },
            function () { b.removeAttribute('aria-busy'); });
    }
    d.addEventListener('click', function (e) { var b = pick(e); if (b) { e.preventDefault(); open(b); } });
    ['pointerover', 'focusin', 'touchstart'].forEach(function (t) {
        d.addEventListener(t, function (e) { if (!hinted) { hint(pick(e)); } }, { passive: true });
    });
    w.expShare = {
        open: function () { var b = first(); return b ? open(b) : Promise.resolve(); },
        copyLink: function () {
            var b = first(); if (!b) { return Promise.resolve(false); }
            var c = d.querySelector('link[rel="canonical"]'), u = (c && c.href) || w.location.href.split('#')[0];
            var t = navigator.clipboard && w.isSecureContext ? navigator.clipboard.writeText(u) : Promise.reject();
            return t.catch(function () {
                var a = d.createElement('textarea'); a.value = u; a.setAttribute('readonly', ''); a.className = 'exp-share-sr';
                d.body.appendChild(a); a.select(); d.execCommand('copy'); a.remove();
            }).then(function () { return load(b).then(function (m) { m.toast('copied', 'link'); return true; }); });
        }
    };
})(window, document);
