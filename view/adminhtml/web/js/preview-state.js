define([], function () {
    'use strict';

    function color(value) {
        return typeof value === 'string' && /^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(value.trim())
            ? value.trim() : '';
    }

    function title(value) {
        var text = typeof value === 'string' ? value.trim() : '';
        return [...text].length <= 120 && !/[\u0000-\u001f\u007f-\u009f]/.test(text) ? text : '';
    }

    function fieldId(path) {
        return path.replace(/\//g, '_');
    }

    function resolve(config, read) {
        var preset = read(config.presetPath, config.preset) || 'legacy',
            base = Object.prototype.hasOwnProperty.call(config.bases, preset) ? config.bases[preset] : {},
            admin = {}, login = {};

        function apply(paths, target, defaults) {
            Object.keys(paths).forEach(function (token) {
                var path = paths[token], value = color(read(path, config.saved[path])),
                    inherited = color(defaults[token]);
                if (value || inherited) {
                    target[token] = value || inherited;
                }
            });
        }

        apply(config.adminPaths, admin, base);
        apply(config.loginPaths, login, Object.prototype.hasOwnProperty.call(config.loginBases || {}, preset) ? config.loginBases[preset] : {});
        return {admin: admin, login: login};
    }

    function logoMode(file, deleted, config) {
        if (file) {
            return /^(image\/png|image\/jpeg)$/.test(file.type) && file.size > 0 && file.size <= config.maxBytes
                ? 'local' : 'invalid';
        }
        return deleted ? 'native' : 'saved';
    }

    // Only FileReader output for a bounded PNG/JPEG selection can become a preview URL.
    // Check the declared type, exact encoded length and raster magic before image decoding.
    function rasterDataUrl(file, url) {
        var prefix = 'data:' + file.type + ';base64,', payload, header;
        if (typeof url !== 'string' || url.indexOf(prefix) !== 0 ||
            url.length !== prefix.length + 4 * Math.ceil(file.size / 3)) { return false; }
        payload = url.slice(prefix.length);
        try { header = atob(payload.slice(0, 12)); } catch (error) { return false; }
        return file.type === 'image/png' ? header.slice(0, 8) === '\x89PNG\r\n\x1a\n' :
            file.type === 'image/jpeg' && header.slice(0, 3) === '\xff\xd8\xff';
    }

    function localLogoPreviews(config, changed) {
        var entries = Object.create(null);

        function release(entry) {
            clearTimeout(entry.timer);
            if (entry.reader) {
                entry.reader.onload = entry.reader.onerror = entry.reader.onabort = null;
                if (entry.reader.readyState === 1) { entry.reader.abort(); }
                entry.reader = null;
            }
            if (entry.image) {
                entry.image.onload = entry.image.onerror = null;
                entry.image.removeAttribute('src');
                entry.image = null;
            }
        }

        function discard(kind) {
            var entry = entries[kind];
            if (!entry) { return; }
            delete entries[kind];
            release(entry);
            entry.url = null;
        }

        function get(kind, file, deleted) {
            var mode = logoMode(file, deleted, config), entry = entries[kind];
            if (entry && entry.file === file && mode === 'local') { return entry; }
            discard(kind);
            if (mode !== 'local') { return {mode: mode, url: null}; }
            entry = {file: file, mode: 'pending', url: null};
            entries[kind] = entry;

            function finish(result, url) {
                if (entries[kind] !== entry || entry.mode !== 'pending') { return; }
                release(entry);
                entry.mode = result;
                entry.url = url || null;
                changed();
            }

            // A failed read/decode may be caused by browser policy, not by a bad file.
            // Do not block the native server validation in that case, or wait indefinitely.
            entry.timer = setTimeout(function () { finish('unavailable'); }, 8000);
            try {
                entry.reader = new FileReader();
                entry.reader.onerror = entry.reader.onabort = function () { finish('unavailable'); };
                entry.reader.onload = function () {
                    if (entries[kind] !== entry || entry.mode !== 'pending') { return; }
                    var url = entry.reader.result;
                    if (!rasterDataUrl(file, url)) { finish('invalid'); return; }
                    try {
                        entry.image = new Image();
                        entry.image.onload = function () {
                            if (entries[kind] !== entry || entry.mode !== 'pending') { return; }
                            var width = entry.image.naturalWidth, height = entry.image.naturalHeight;
                            if (!width || !height || width > config.maxDimension || height > config.maxDimension) {
                                finish('invalid');
                            } else { finish('local', url); }
                        };
                        entry.image.onerror = function () { finish('unavailable'); };
                        entry.image.src = url;
                    } catch (error) { finish('unavailable'); }
                };
                entry.reader.readAsDataURL(file);
            } catch (error) {
                // Defer notification: get() can be called while React is rendering a snapshot.
                clearTimeout(entry.timer);
                entry.timer = setTimeout(function () { finish('unavailable'); }, 0);
            }
            return entry;
        }

        return {get: get, clear: function () { Object.keys(entries).forEach(discard); }};
    }

    function nativeLogo(kind, config) {
        return kind === 'admin' && config.nativeAdminLogo ? config.nativeAdminLogo : config.nativeLogo;
    }

    function defaultLogo(kind, config, read) {
        var preset = read(config.presetPath, config.preset) || 'legacy',
            groups = config.presetGroups || {},
            asset = kind === 'admin' ? config.defaultAdminLogo : config.defaultLoginLogo;
        return preset !== 'native' && Object.prototype.hasOwnProperty.call(groups, preset)
            && !groups[preset].nativeBranding && asset ? asset : nativeLogo(kind, config);
    }

    // Studio chrome uses the persisted effective palette, or the selected draft preset's base.
    // Unsaved individual overrides belong only to the samples. Only validated, fixed-role colors
    // cross into the isolated Studio. Partial legacy/Native palettes get readable neutral defaults.
    function luminance(value) {
        var digits = value.slice(1);
        if (digits.length === 3) { digits = digits.replace(/./g, '$&$&'); }
        var rgb = digits.match(/../g).map(function (part) {
            var v = parseInt(part, 16) / 255;
            return v <= 0.04045 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
        });
        return rgb[0] * 0.2126 + rgb[1] * 0.7152 + rgb[2] * 0.0722;
    }
    function ratio(a, b) {
        a = luminance(a); b = luminance(b);
        return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
    }
    function readable(ink, background) {
        return ratio(ink, background) >= 4.5 ? ink :
            ratio('#000000', background) >= ratio('#ffffff', background) ? '#000000' : '#ffffff';
    }
    function studioChrome(config, read) {
        var preset = read(config.presetPath, config.preset) || 'legacy',
            bases = config.bases || {}, saved = config.saved || {},
            base = Object.prototype.hasOwnProperty.call(bases, preset) ? bases[preset] : {},
            tokens = preset === config.preset ? resolve(config, function (path, fallback) {
                return path === config.presetPath ? config.preset :
                    Object.prototype.hasOwnProperty.call(saved, path) ? saved[path] : fallback;
            }).admin : base,
            dark = color(tokens['page-background']) ? luminance(color(tokens['page-background'])) < 0.18 :
                ((config.presetGroups || {})[preset] || {}).mode === 'dark';
        function take(role, fallback) { return color(tokens[role]) || fallback; }
        var page = take('page-background', dark ? '#1b2027' : '#f4f5f7'),
            surface = take('surface-background', dark ? '#242a33' : '#ffffff'),
            alt = take('surface-alternate-background', dark ? '#303844' : '#eef1f4'),
            text = take('content-text', dark ? '#e2e6eb' : '#26313e'),
            muted = take('muted-text', dark ? '#adb7c3' : '#536173'),
            heading = take('heading-text', text),
            primary = take('button-background', dark ? '#477bb0' : '#a84300'),
            primaryHover = take('button-hover-background', primary),
            primaryText = take('button-text', '#ffffff'),
            input = take('input-background', surface),
            secondary = take('secondary-button-background', alt),
            selected = take('menu-active-background', primary),
            accent = take('accent', primary);
        return {mode: dark ? 'dark' : 'light', colors: {
            page: page, 'page-text': readable(text, page), surface: surface, alt: alt,
            text: readable(text, surface), 'alt-text': readable(text, alt), muted: readable(muted, surface),
            'page-muted': readable(muted, page), heading: readable(heading, surface),
            border: take('border', dark ? '#505b68' : '#cbd1d8'),
            accent: readable(accent, surface), primary: primary, 'primary-hover': primaryHover,
            'primary-text': readable(primaryText, primary), 'primary-hover-text': readable(primaryText, primaryHover),
            input: input, 'input-text': readable(take('input-text', text), input),
            'input-border': take('input-border', dark ? '#667482' : '#929ba7'),
            secondary: secondary, 'secondary-text': readable(take('secondary-button-text', text), secondary),
            selected: selected, 'selected-text': readable(take('menu-active-text', primaryText), selected)
        }};
    }

    return {color: color, title: title, fieldId: fieldId, resolve: resolve, logoMode: logoMode, localLogoPreviews: localLogoPreviews, defaultLogo: defaultLogo, nativeLogo: nativeLogo, studioChrome: studioChrome};
});
