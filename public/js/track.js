/* Visitor statistics, no cookie and no IP: (1) robot check, (2) which links get clicked. */
(function () {
    var meta = document.querySelector('meta[name="csrf-token"]');
    if (!meta || !window.FormData) return;

    function post(url, fields) {
        try {
            var fd = new FormData();
            fd.append('_token', meta.content);
            for (var k in fields) { fd.append(k, String(fields[k]).slice(0, 400)); }
            if (navigator.sendBeacon) { navigator.sendBeacon(url, fd); }
            else { fetch(url, { method: 'POST', body: fd, keepalive: true }); }
        } catch (e) {}
    }

    // robot check: a real browser runs this script, and a person touches, scrolls or moves on the page
    setTimeout(function () { post('/track/alive', { path: location.pathname, type: 'js' }); }, 1200);
    var touched = false;
    ['scroll', 'mousemove', 'touchstart', 'keydown', 'pointerdown'].forEach(function (ev) {
        window.addEventListener(ev, function () {
            if (touched) return;
            touched = true;
            post('/track/alive', { path: location.pathname, type: 'human' });
        }, { passive: true });
    });

    // link clicks: outgoing links, contact links (mail, phone, WhatsApp), downloads and share buttons
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a');
        if (!a) return;
        var href = a.getAttribute('href') || '';
        var label = (a.getAttribute('aria-label') || a.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 80);
        if (/^mailto:|^tel:|wa\.me|whatsapp\.com/i.test(href)) { post('/track/click', { kind: 'contact', label: label || href, target: href, path: location.pathname }); return; }
        if (/\.(pdf|docx?|xlsx?|pptx?|zip)(\?|$)/i.test(href)) { post('/track/click', { kind: 'download', label: label || href, target: href, path: location.pathname }); return; }
        if (/^https?:\/\//i.test(href) && a.hostname !== location.hostname) {
            post('/track/click', { kind: 'outbound', label: label || a.hostname, target: href, path: location.pathname });
        }
    }, true);
})();
