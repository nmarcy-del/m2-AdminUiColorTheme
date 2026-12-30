/* Early, non-AMD boot guard. Only pages with the server-rendered marker can be masked. */
(function () {
    'use strict';
    var html = document.documentElement, timer, phase = 'loading', touched = false,
        interactions = ['pointerdown', 'keydown', 'input', 'change'];
    if (window.del001StudioBoot || document.getElementById('del001-preview-host')) { return; }
    function marker() { return document.getElementById('del001-studio-boot'); }
    function updateInk() {
        var el = marker();
        if (!el) { return; }
        // The loader uses the saved theme, including partial legacy palettes. Choose a readable
        // ink when a missing or custom color would make its status text disappear.
        delete el.dataset.ink;
        var css = window.getComputedStyle(el);
        function lum(value) {
            var rgb = value.match(/^rgb\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*\)$/);
            if (!rgb) { return null; }
            var linear = rgb.slice(1).map(function (part) {
                var v = Number(part) / 255;
                return v <= 0.04045 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
            });
            return linear[0] * 0.2126 + linear[1] * 0.7152 + linear[2] * 0.0722;
        }
        var bg = lum(css.backgroundColor), ink = lum(css.color);
        if (bg !== null && ink !== null && (Math.max(bg, ink) + 0.05) / (Math.min(bg, ink) + 0.05) < 4.5) {
            el.dataset.ink = (bg + 0.05) / 0.05 >= 1.05 / (bg + 0.05) ? 'dark' : 'light';
        }
    }
    function inForm(target) {
        var form = document.getElementById('config-edit-form');
        return !!form && form.contains(target);
    }
    function watch(on) {
        interactions.forEach(function (type) {
            document[on ? 'addEventListener' : 'removeEventListener'](type, touch, true);
        });
    }
    function touch(event) {
        if (inForm(event.target)) { touched = true; watch(false); }
    }
    function set(next) {
        window.clearTimeout(timer);
        watch(next === 'late');
        phase = next;
        var el = marker();
        if (el) { el.dataset.phase = next; }
        html.classList.toggle('del001-studio-boot-enabled', next === 'loading' || next === 'saving');
        if (next === 'loading' || next === 'saving') { updateInk(); }
    }
    function expire() {
        // Slow is not broken: cold static files can take longer than this. Reveal the native form,
        // and let a late Studio take over unless the administrator has started using that form.
        set('late');
        document.dispatchEvent(new Event('del001:studio-timeout'));
    }
    window.del001StudioBoot = {
        late: function () { return phase === 'late'; },
        // Drops and assistive tools may edit a field without any pointer or key event; focus may
        // have entered the form from outside it.
        touched: function () { return touched || (phase === 'late' && inForm(document.activeElement)); },
        finish: function () { if (phase === 'loading' || phase === 'late') { set('idle'); } },
        fail: function () { set('failed'); },
        saving: function () {
            if (!marker() || phase === 'failed') { return; }
            set('saving');
            // A canceled or interrupted submission must never strand the native form.
            timer = window.setTimeout(function () { set('idle'); }, 20000);
        },
        restore: function () { if (phase === 'saving') { set('idle'); } }
    };
    set('loading');
    timer = window.setTimeout(expire, 12000);
    // The head script runs before the server-rendered marker. Correct contrast as soon as
    // it is parsed, then once more after the saved branding styles have been inserted.
    var observer = new MutationObserver(function () {
        if (marker()) { observer.disconnect(); if (phase === 'loading') { updateInk(); } }
    });
    observer.observe(html, {childList: true, subtree: true});
    function onDomReady() {
        observer.disconnect();
        if (!marker()) { set('idle'); }
        else if (phase === 'loading') { updateInk(); }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onDomReady, {once: true});
    } else { onDomReady(); }
    // Back/forward cache may restore the previous page including its loading state.
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) { window.del001StudioBoot.restore(); }
    });
}());
