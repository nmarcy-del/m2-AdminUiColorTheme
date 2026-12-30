define(['jquery', 'mage/translate', './preview-state', 'require'], function ($, $t, state, load) {
    'use strict';

    var groups = {
        theme: ['Theme palette', 'overview'],
        admin_branding: ['General appearance - branding', 'overview'],
        appearance: ['General appearance - surfaces', 'overview'],
        navigation: ['Navigation', 'navigation'],
        controls: ['Buttons and forms', 'controls'],
        grids: ['Data grids', 'grids'],
        dialogs: ['Dialogs and modals', 'dialogs'],
        login_branding: ['Sign-in page', 'login']
    };

    function node(tag, className, text, parent) {
        var el = document.createElement(tag);
        if (className) { el.className = className; }
        if (text !== undefined) { el.textContent = text; }
        if (parent) { parent.appendChild(el); }
        return el;
    }

    function button(parent, text, action, className) {
        var el = node('button', className || 'preview-button', $t(text), parent);
        el.type = 'button';
        el.addEventListener('click', action);
        return el;
    }

    function sample(parent, className, text) {
        return node('div', className, $t(text), parent);
    }

    function navigation(parent) {
        var menu = node('div', 'mock-menu', undefined, parent),
            logo = node('img', 'mock-admin-logo', undefined, menu),
            sub = node('div', 'mock-submenu', undefined, parent);
        logo.alt = $t('Admin logo');
        ['Dashboard', 'Sales', 'Catalog', 'Stores', 'System'].forEach(function (label, i) {
            sample(menu, i === 1 ? 'mock-menu-item active' : 'mock-menu-item', label);
        });
        sample(sub, 'mock-heading', 'Sales');
        ['Orders', 'Invoices', 'Shipments'].forEach(function (label) { sample(sub, 'mock-submenu-item', label); });
    }

    function controls(parent) {
        sample(parent, 'mock-label', 'Product name');
        sample(parent, 'mock-input', 'Sample product');
        sample(parent, 'mock-label', 'Status');
        sample(parent, 'mock-input', 'Enabled \u25be');
        sample(parent, 'mock-muted mock-alt', 'Optional field');
        var actions = node('div', 'mock-actions', undefined, parent);
        sample(actions, 'mock-primary', 'Save');
        sample(actions, 'mock-primary is-hover', 'Hover');
        sample(actions, 'mock-secondary', 'Cancel');
    }

    function grids(parent) {
        var filters = node('div', 'mock-filters', undefined, parent),
            table = node('table', 'mock-grid', undefined, parent),
            header = node('tr', '', undefined, node('thead', '', undefined, table)),
            body = node('tbody', '', undefined, table);
        sample(filters, 'mock-input', 'Search by keyword');
        sample(filters, 'mock-secondary', 'Filters');
        ['ID', 'Customer', 'Total', 'State'].forEach(function (label) {
            node('th', '', $t(label), header).scope = 'col';
        });
        ['Normal', 'Alternate', 'Hovered', 'Selected'].forEach(function (label, i) {
            var row = node('tr', ['','', 'is-hover', 'is-selected'][i], undefined, body);
            ['1000' + (i + 1), $t('Customer') + ' ' + (i + 1), '125.00', $t(label)].forEach(function (value) {
                node('td', '', value, row);
            });
        });
        sample(parent, 'mock-pagination', '1–4 of 4  |  ‹ 1 ›');
    }

    function overview(parent) {
        var frame = node('div', 'mock-overview', undefined, parent),
            nav = node('div', 'mock-navigation', undefined, frame),
            main = node('div', 'mock-main', undefined, frame), cards, card;
        navigation(nav);
        sample(main, 'mock-page-title', 'Dashboard');
        cards = node('div', 'mock-cards', undefined, main);
        card = node('div', 'mock-surface', undefined, cards);
        sample(card, 'mock-muted', 'Revenue');
        sample(card, 'mock-metric', '1,250.00');
        card = node('div', 'mock-surface', undefined, cards);
        sample(card, 'mock-muted', 'Orders');
        sample(card, 'mock-metric', '24');
        sample(main, 'mock-link', 'View report');
        var tabs = node('div', 'mock-tabs', undefined, main);
        ['Bestsellers', 'Most Viewed Products', 'New Customers'].forEach(function (label, i) {
            sample(tabs, i === 0 ? 'mock-tab active' : 'mock-tab', label);
        });
        grids(main);
        sample(main, 'mock-footer', 'Magento Administration');
    }

    function dialogSample(parent) {
        var overlay = node('div', 'mock-overlay', undefined, parent),
            modal = node('div', 'mock-dialog', undefined, overlay),
            actions;
        sample(modal, 'mock-heading', 'Confirmation');
        sample(modal, '', 'Are you sure you want to continue?');
        actions = node('div', 'mock-actions', undefined, modal);
        sample(actions, 'mock-secondary', 'Cancel');
        sample(actions, 'mock-primary', 'Confirm');
    }

    function login(parent) {
        var panel = node('div', 'mock-login-panel', undefined, parent),
            logo = node('img', 'mock-login-logo', undefined, panel);
        logo.alt = $t('Sign-in logo');
        node('div', 'mock-login-title', '', panel);
        sample(panel, 'mock-login-label', 'Username');
        sample(panel, 'mock-login-input', 'admin');
        sample(panel, 'mock-login-label', 'Password');
        sample(panel, 'mock-login-input', '\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022');
        sample(panel, 'mock-login-primary', 'Sign in');
        sample(panel, 'mock-login-link', 'Forgot your password?');
        sample(parent, 'mock-login-footer', 'Magento Administration');
    }

    var renderers = {overview: overview, navigation: navigation, controls: controls,
        grids: grids, dialogs: dialogSample, login: login};

    return function (config) {
        var form = document.getElementById('config-edit-form'), host, root, stylesheet,
            popup, popupHeading, popupBody, full, fullBody, fullButton, closeButton,
            current = null, pinned = false, timer, fullReturn, lastTrigger,
            triggers = [],
            studioFull, studioMount, studioTrigger, studioModule, studioStatus, studioLoading = false, studioListeners = new Set(),
            inlineHost, inlineReturn, inlineNotice, inlineReady = false, inlineAborted = false, inlineMount, nativeSave,
            boot = window.del001StudioBoot, saveArmed = false, saveTimer,
            logos = state.localLogoPreviews(config, refreshLogos),
            adminLogoLimits = config.adminLogoLimits || {};

        if (document.getElementById('del001-preview-host')) { return; }
        if (!form || !document.body.attachShadow) { if (boot) { boot.fail(); } return; }
        if (boot && config.inlineStudio) {
            document.addEventListener('del001:studio-timeout', noticeLate, {once: true});
        }
        // The samples live in a shadow tree: no styling, forms or credentials from the actual admin.
        host = node('div', '', undefined, document.body);
        host.id = 'del001-preview-host';
        root = host.attachShadow({mode: 'open'});
        stylesheet = node('link', '');
        stylesheet.rel = 'stylesheet';
        // Delay creation until styles are available, avoiding unstyled overlays on a static asset failure.
        stylesheet.addEventListener('load', initialize, {once: true});
        stylesheet.addEventListener('error', function () { host.remove(); if (boot && config.inlineStudio) { boot.fail(); } }, {once: true});
        stylesheet.href = config.stylesheet;
        root.appendChild(stylesheet);

        function read(path, fallback) {
            var el = document.getElementById(state.fieldId(path));
            return el && form.contains(el) ? el.value : fallback;
        }

        function logoFields(kind) {
            var group = kind === 'admin' ? 'admin_branding' : 'login_branding',
                path = 'ui_theme/' + group + '/logo', id = state.fieldId(path),
                input = document.getElementById(id),
                deleted = document.getElementById(id + '_delete') ||
                    form.querySelector('[name="groups[' + group + '][fields][logo][value][delete]"]');
            return {input: input && form.contains(input) ? input : null,
                deleted: deleted && form.contains(deleted) ? deleted : null};
        }

        function localLogo(kind) {
            var fields = logoFields(kind);
            return logos.get(kind, fields.input && fields.input.files && fields.input.files[0],
                fields.deleted && fields.deleted.checked);
        }

        function currentLogo(kind) {
            var preview = localLogo(kind), nativeLogo = state.nativeLogo(kind, config);
            if (preview.mode === 'local') { return preview.url; }
            if (['invalid', 'pending', 'unavailable'].indexOf(preview.mode) >= 0) { return nativeLogo; }
            if (preview.mode === 'saved' && config[kind + 'Logo'] && config[kind + 'Logo'] !== nativeLogo) {
                return config[kind + 'Logo'];
            }
            return state.defaultLogo(kind, config, read);
        }

        function refreshLogos() {
            update();
            studioListeners.forEach(function (listener) { listener(); });
        }

        function setImage(img, url) {
            var admin = img.classList.contains('mock-admin-logo'),
                nativeLogo = state.nativeLogo(admin ? 'admin' : 'login', config);
            if (admin) {
                img.classList.toggle('mock-native-admin-logo', url === nativeLogo);
            }
            if (img.getAttribute('src') === url) { return; }
            img.onerror = function () {
                if (img.getAttribute('src') === url && url !== nativeLogo) { setImage(img, nativeLogo); }
            };
            img.src = url;
        }

        function updateSample(sampleRoot, kind, resolved) {
            var tokens = kind === 'login' ? resolved.login : resolved.admin,
                paths = Object.assign({}, config.adminPaths, config.loginPaths);
            Object.keys(paths).forEach(function (token) {
                var property = '--del001-' + token, value = state.color(tokens[token]);
                if (value) { sampleRoot.style.setProperty(property, value); }
                else { sampleRoot.style.setProperty(property, 'initial'); }
            });
            sampleRoot.querySelectorAll('.mock-admin-logo, .mock-login-logo').forEach(function (img) {
                setImage(img, currentLogo(img.classList.contains('mock-login-logo') ? 'login' : 'admin'));
            });
            Object.keys(adminLogoLimits).forEach(function (axis) {
                var limit = adminLogoLimits[axis], raw = read(limit.path, String(config.adminLogoDefaultSize)),
                    pixels = Number(raw);
                if (String(pixels) !== raw || !Number.isInteger(pixels) || pixels < 1 || pixels > limit.max) {
                    pixels = config.adminLogoDefaultSize;
                }
                sampleRoot.style.setProperty('--del001-admin-logo-max-' + axis, pixels + 'px');
            });
            var title = sampleRoot.querySelector('.mock-login-title');
            if (title) {
                title.textContent = state.title(read('ui_theme/login_branding/title', config.title)) || $t('Sign in');
                var alignment = read('ui_theme/login_branding/title_alignment', config.titleAlignment);
                title.style.textAlign = ['left', 'center', 'right'].indexOf(alignment) >= 0 ? alignment : 'left';
            }
        }

        function update() {
            var resolved = state.resolve(config, read);
            if (current) { updateSample(popupBody, current.kind, resolved); }
            if (full.open) { updateSample(fullBody, 'login', resolved); }
        }

        function position() {
            if (!current || popup.hidden) { return; }
            var rect = current.trigger.getBoundingClientRect(), gap = 8,
                left = Math.max(12, Math.min(rect.right - popup.offsetWidth, window.innerWidth - popup.offsetWidth - 12)),
                top = rect.bottom + gap;
            if (top + popup.offsetHeight > window.innerHeight - 12) {
                top = Math.max(12, rect.top - popup.offsetHeight - gap);
            }
            popup.style.left = left + 'px';
            popup.style.top = Math.max(12, Math.min(top, window.innerHeight - popup.offsetHeight - 12)) + 'px';
        }

        function cancelClose() { window.clearTimeout(timer); }
        function scheduleClose() {
            cancelClose();
            if (!pinned) { timer = window.setTimeout(function () { close(false); }, 220); }
        }

        function close(restore) {
            cancelClose();
            var trigger = current && current.trigger;
            if (trigger) { trigger.setAttribute('aria-expanded', 'false'); }
            current = null;
            pinned = false;
            popup.hidden = true;
            if (restore && trigger) {
                // Do not immediately reopen the popup through the focus listener.
                trigger.dataset.del001Restore = '1';
                trigger.focus();
                delete trigger.dataset.del001Restore;
            }
        }

        function open(trigger, kind, label) {
            cancelClose();
            if (full.open || (studioFull && studioFull.open) || (pinned && current && current.trigger !== trigger)) { return; }
            if (!current || current.trigger !== trigger) {
                close(false);
                current = {trigger: trigger, kind: kind};
                popupHeading.textContent = $t(label);
                popupBody.replaceChildren();
                popupBody.className = 'mock ' + (kind === 'login' ? 'login-sample' : 'admin-sample');
                if (kind === 'navigation') { popupBody.classList.add('mock-navigation'); }
                renderers[kind](popupBody);
                fullButton.hidden = kind !== 'login';
                trigger.setAttribute('aria-expanded', 'true');
                popup.hidden = false;
            }
            update();
            position();
        }

        function openFull() {
            if (!current || current.kind !== 'login' || typeof full.showModal !== 'function') { return; }
            fullReturn = current.trigger;
            fullBody.replaceChildren();
            login(fullBody);
            close(false);
            full.showModal();
            update();
        }

        function nativeField(path) {
            var el = document.getElementById(state.fieldId(path));
            return el && form.contains(el) ? el : null;
        }

        function writable(path) {
            var el = nativeField(path);
            return !!el && !el.matches(':disabled') && !el.readOnly;
        }

        function studioPaths() {
            return Object.values(config.adminPaths).concat(Object.values(config.loginPaths),
                [config.presetPath, 'ui_theme/login_branding/title', 'ui_theme/login_branding/title_alignment'],
                Object.values(adminLogoLimits).map(function (limit) { return limit.path; }));
        }

        function studioSnapshot() {
            var resolved = state.resolve(config, read), presetField = nativeField(config.presetPath),
                preset = read(config.presetPath, config.preset) || 'legacy',
                base = Object.prototype.hasOwnProperty.call(config.bases, preset) ? config.bases[preset] : {},
                loginBase = Object.prototype.hasOwnProperty.call(config.loginBases || {}, preset) ? config.loginBases[preset] : {},
                fields = [];
            [config.adminPaths, config.loginPaths].forEach(function (paths) {
                Object.keys(paths).forEach(function (token) {
                    var path = paths[token], el = nativeField(path),
                        label = el && el.labels && el.labels[0];
                    fields.push({token: token, path: path, label: label ? label.textContent.trim() : token,
                        value: read(path, config.saved[path]), writable: writable(path), inherited: state.color((paths === config.loginPaths ? loginBase : base)[token])});
                });
            });
            var adminLogoSize = {};
            Object.keys(adminLogoLimits).forEach(function (axis) {
                var limit = adminLogoLimits[axis];
                adminLogoSize[axis] = {path: limit.path, max: limit.max, writable: writable(limit.path),
                    value: read(limit.path, String(config.adminLogoDefaultSize))};
            });
            return {preset: preset, presetWritable: writable(config.presetPath), adminLogoSize: adminLogoSize,
                bases: config.bases, presetGroups: config.presetGroups, maxBytes: config.maxBytes, maxDimension: config.maxDimension, logos: {admin: studioLogo('admin'), login: studioLogo('login')},
                presets: presetField ? Array.prototype.slice.call(presetField.options).map(function (o) {
                    return {value: o.value, label: o.textContent};
                }) : [], fields: fields, admin: resolved.admin, login: resolved.login,
                title: read('ui_theme/login_branding/title', config.title), titleWritable: writable('ui_theme/login_branding/title'),
                titleAlignment: read('ui_theme/login_branding/title_alignment', config.titleAlignment) || '',
                alignmentWritable: writable('ui_theme/login_branding/title_alignment')};
        }

        function studioWrite(path, value) {
            if (studioPaths().indexOf(path) === -1 || !writable(path) || typeof value !== 'string') { return; }
            if (path === config.presetPath && !Object.prototype.hasOwnProperty.call(config.bases, value)) { return; }
            if (path === 'ui_theme/login_branding/title_alignment' && ['', 'left', 'center', 'right'].indexOf(value) < 0) { return; }
            nativeField(path).value = value;
            $(nativeField(path)).trigger('change');
        }

        function studioLogo(kind) {
            var fields = logoFields(kind), file = fields.input && fields.input.files && fields.input.files[0],
                deleted = !!(fields.deleted && fields.deleted.checked),
                mode = localLogo(kind).mode, url = currentLogo(kind), nativeLogo = state.nativeLogo(kind, config);
            var saved = !!config[kind + 'Logo'] && config[kind + 'Logo'] !== nativeLogo;
            if (mode === 'native' || (mode === 'saved' && !saved)) {
                mode = url === nativeLogo ? 'native' : 'default';
            }
            return {name: file ? file.name : '', mode: mode,
                saved: saved,
                canChoose: !!fields.input && !fields.input.disabled,
                canDelete: !!fields.deleted && !fields.deleted.disabled,
                deleted: deleted};
        }

        function studioLogoAction(kind, action) {
            if (kind !== 'admin' && kind !== 'login') { return; }
            var fields = logoFields(kind), input = fields.input, deleted = fields.deleted;
            if (action === 'choose' && input && !input.disabled) {
                input.click();
            } else if (action === 'clear' && input && !input.disabled) {
                input.value = '';
                $(input).trigger('change');
            } else if ((action === 'delete' || action === 'restore') && deleted && !deleted.disabled) {
                if (action === 'delete' && input && !input.disabled) { input.value = ''; }
                deleted.checked = action === 'delete';
                $(deleted).trigger('change');
            }
        }

        function bridge() {
            return {
                snapshot: studioSnapshot,
                subscribe: function (listener) {
                    studioListeners.add(listener);
                    return function () { studioListeners.delete(listener); };
                },
                write: studioWrite,
                setPreset: function (value) { studioWrite(config.presetPath, value); },
                decorate: function (sampleRoot, view) { updateSample(sampleRoot, view, state.resolve(config, read)); },
                translate: $t
            };
        }

        function applyStudioChrome() {
            if (!inlineHost) { return; }
            var chrome = state.studioChrome(config, read);
            Object.keys(chrome.colors).forEach(function (role) {
                inlineHost.style.setProperty('--del001-studio-' + role, chrome.colors[role]);
            });
            inlineHost.dataset.scheme = chrome.mode;
        }

        function showNative() {
            if (boot) { boot.finish(); }
            form.classList.remove('del001-studio-native-hidden');
            if (nativeSave) { nativeSave.classList.remove('del001-studio-native-hidden'); }
            if (inlineHost) { inlineHost.hidden = true; }
            if (inlineReturn) { inlineReturn.hidden = !inlineReady; }
        }

        function showInline() {
            if (!inlineReady || inlineAborted) { return; }
            close(false);
            form.classList.add('del001-studio-native-hidden');
            nativeSave.classList.add('del001-studio-native-hidden');
            inlineHost.hidden = false;
            inlineReturn.hidden = true;
            if (inlineNotice) { inlineNotice.hidden = true; }
            if (boot) { boot.finish(); }
        }

        function noticeLate() {
            if (!inlineNotice || inlineAborted) { return; }
            inlineNotice.textContent = $t('Theme Studio is still loading. Classic settings are available meanwhile.');
            inlineNotice.hidden = false;
        }

        function failInline() {
            inlineAborted = true;
            inlineReady = false;
            if (boot) { boot.fail(); }
            showNative();
            if (inlineNotice) {
                inlineNotice.textContent = $t('Theme Studio could not load. Classic settings remain available.');
                inlineNotice.hidden = false;
            }
        }

        function startInline() {
            // Keep Magento fully usable if the bundle, stylesheet or React rendering fails.
            nativeSave = document.getElementById('save');
            if (!config.inlineStudio || !form.parentNode) { return; }
            inlineNotice = node('p', 'del001-studio-notice');
            inlineNotice.setAttribute('role', 'status');
            inlineNotice.hidden = true;
            form.before(inlineNotice);
            if (boot && boot.late()) { noticeLate(); }
            // Never conceal the native form if the expected configuration contract is incomplete.
            if (!nativeSave || typeof load !== 'function' || !adminLogoLimits.width || !adminLogoLimits.height ||
                !studioPaths().every(nativeField)) {
                failInline(); return;
            }
            inlineHost = node('div', 'del001-studio-inline');
            inlineHost.id = 'del001-studio-inline';
            inlineHost.hidden = true;
            form.before(inlineHost);
            applyStudioChrome();
            // The native submission owns validation, multipart data and form_key. The formdata
            // event also covers jQuery's native form.submit() path; observe only a Studio save.
            function disarmSave() { saveArmed = false; window.clearTimeout(saveTimer); }
            form.addEventListener('invalid', disarmSave, true);
            $(form).on('invalid-form.del001StudioSave', disarmSave);
            form.addEventListener('formdata', function () {
                if (saveArmed && boot) {
                    disarmSave();
                    boot.saving();
                }
            });
            inlineReturn = button(form.parentNode, 'Return to Theme Studio', function () {
                showInline();
                var target = inlineMount.querySelector('h1');
                if (target) { target.focus(); }
            }, 'action-secondary del001-studio-return');
            form.before(inlineReturn);
            inlineReturn.hidden = true;
            var inlineRoot = inlineHost.attachShadow({mode: 'open'}), css = node('link', '', undefined, inlineRoot);
            css.rel = 'stylesheet';
            css.addEventListener('error', failInline, {once: true});
            css.addEventListener('load', function () {
                if (inlineAborted) { return; }
                inlineMount = node('div', 'studio-inline-mount', undefined, inlineRoot);
                load(['Del001_AdminUiColorSwap/js/studio'], function (module) {
                    if (inlineAborted) { return; }
                    if (!module || typeof module.mount !== 'function' || typeof module.unmount !== 'function') { failInline(); return; }
                    try {
                        module.mount(inlineMount, Object.assign(bridge(), {
                            inline: true, ready: function () {
                                if (inlineAborted) { return; }
                                inlineReady = true;
                                // Never pull the native form away from someone already editing it.
                                if (boot && boot.touched()) { inlineNotice.hidden = true; showNative(); return; }
                                showInline();
                            },
                            failed: failInline,
                            native: function () { showNative(); nativeSave.focus(); },
                            save: function () {
                                // Reveal the original controls before Magento validates and submits the native form.
                                // If validation fails, the original error UI remains visible.
                                if (saveArmed) { return; }
                                showNative();
                                saveArmed = true;
                                saveTimer = window.setTimeout(function () { saveArmed = false; }, 5000);
                                try { nativeSave.click(); }
                                catch (error) {
                                    disarmSave();
                                    if (boot) { boot.restore(); }
                                    throw error;
                                }
                            },
                            logoAction: studioLogoAction
                        }));
                    } catch (error) { failInline(); }
                }, failInline);
            }, {once: true});
            css.href = config.stylesheet;
        }

        function openStudio() {
            if (studioLoading || !studioFull || studioFull.open) { return; }
            if (full.open) { return; }
            studioLoading = true;
            studioStatus.textContent = $t('Loading Theme Studio…');
            load(['Del001_AdminUiColorSwap/js/studio'], function (module) {
                studioLoading = false;
                studioStatus.textContent = '';
                if (!module || typeof module.mount !== 'function' || typeof module.unmount !== 'function') {
                    studioStatus.textContent = $t('Theme Studio unavailable. Use the contextual previews.');
                    return;
                }
                studioModule = module;
                close(false);
                studioFull.showModal();
                module.mount(studioMount, bridge());
            }, function () {
                studioLoading = false;
                studioStatus.textContent = $t('Theme Studio unavailable. Use the contextual previews.');
            });
        }

        function initialize() {
            var header, bar;
            popup = node('section', 'preview-popup', undefined, root);
            popup.hidden = true;
            popup.setAttribute('role', 'dialog');
            popup.setAttribute('aria-label', $t('Theme preview'));
            header = node('div', 'preview-header', undefined, popup);
            popupHeading = node('strong', '', '', header);
            bar = node('div', 'preview-actions', undefined, header);
            fullButton = button(bar, 'Full preview', openFull);
            closeButton = button(bar, 'Close', function () { close(true); });
            popupBody = node('div', 'mock', undefined, popup);
            node('div', 'preview-note', $t('Illustrative preview — unsaved settings, no real data.'), popup);
            full = node('dialog', 'preview-full', undefined, root);
            full.setAttribute('aria-label', $t('Full sign-in preview'));
            header = node('div', 'preview-header', undefined, full);
            node('strong', '', $t('Sign-in preview — no authentication'), header);
            button(header, 'Close preview', function () { full.close(); });
            fullBody = node('div', 'mock login-sample full-login', undefined, full);
            full.addEventListener('close', function () {
                close(false);
                if (fullReturn) {
                    fullReturn.dataset.del001Restore = '1';
                    fullReturn.focus();
                    delete fullReturn.dataset.del001Restore;
                }
            });
            studioFull = node('dialog', 'preview-full studio-full', undefined, root);
            studioFull.setAttribute('aria-label', $t('Theme Studio'));
            header = node('div', 'preview-header', undefined, studioFull);
            node('strong', '', $t('Theme Studio — unsaved settings'), header);
            button(header, 'Close Studio', function () { studioFull.close(); });
            studioMount = node('div', 'studio-mount', undefined, studioFull);
            studioFull.addEventListener('close', function () {
                if (studioModule) { studioModule.unmount(studioMount); }
                if (studioTrigger) { studioTrigger.focus(); }
            });
            popup.addEventListener('pointerenter', cancelClose);
            popup.addEventListener('pointerleave', scheduleClose);
            popup.addEventListener('focusin', cancelClose);
            popup.addEventListener('focusout', function (event) {
                if (!popup.contains(event.relatedTarget)) { scheduleClose(); }
            });

            Object.keys(groups).forEach(function (group) {
                var fieldset = document.getElementById('ui_theme_' + group),
                    anchor = document.getElementById('ui_theme_' + group + '-head'),
                    target = anchor && anchor.parentElement, trigger, kind = groups[group][1], label = groups[group][0];
                if (!fieldset || !form.contains(fieldset)) { return; }
                // Never put the button inside Magento's collapsible heading link.
                if (!target || target.tagName === 'A') { target = fieldset.parentElement; }
                trigger = node('button', 'action-secondary del001-preview-trigger', $t('Preview'));
                trigger.type = 'button';
                trigger.setAttribute('aria-haspopup', 'dialog');
                trigger.setAttribute('aria-expanded', 'false');
                trigger.setAttribute('aria-label', $t('Preview') + ': ' + $t(label));
                if (anchor && target === anchor.parentElement) { target.appendChild(trigger); }
                else { fieldset.before(trigger); }
                if (group === 'theme' && typeof load === 'function' && typeof studioFull.showModal === 'function') {
                    studioTrigger = button(target || fieldset.parentElement, 'Theme Studio', openStudio, 'action-secondary del001-studio-trigger');
                    studioStatus = node('span', 'del001-studio-status', '', studioTrigger.parentElement);
                    studioStatus.setAttribute('role', 'status');
                }
                triggers.push(trigger);
                trigger.addEventListener('pointerenter', function () { open(trigger, kind, label); });
                trigger.addEventListener('pointerleave', scheduleClose);
                trigger.addEventListener('focus', function () {
                    if (!trigger.dataset.del001Restore) { open(trigger, kind, label); }
                });
                trigger.addEventListener('blur', scheduleClose);
                trigger.addEventListener('click', function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    if (pinned && current && current.trigger === trigger) { close(true); return; }
                    if (current && current.trigger !== trigger) { close(false); }
                    open(trigger, kind, label);
                    pinned = true;
                    if (event.detail === 0) { closeButton.focus(); }
                });
            });
            // jQuery catches the synthetic change event emitted by the original color picker.
            $(form).on('input.del001Preview change.del001Preview', function (event) {
                ['admin', 'login'].forEach(function (kind) {
                    var fields = logoFields(kind);
                    if (event && event.target === fields.input && fields.input.files && fields.input.files.length
                        && fields.deleted && !fields.deleted.disabled) { fields.deleted.checked = false; }
                    localLogo(kind);
                });
                update();
                applyStudioChrome();
                studioListeners.forEach(function (listener) { listener(); });
            });
            document.addEventListener('pointerdown', function (event) {
                if (!full.open && current && !event.composedPath().includes(host) && !triggers.includes(event.target)
                    && !form.contains(event.target)) { close(false); }
            }, true);
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && current && !full.open && !studioFull.open) {
                    event.preventDefault();
                    close(true);
                }
            });
            window.addEventListener('resize', position);
            window.addEventListener('scroll', position, true);
            startInline();
            window.addEventListener('pagehide', logos.clear);
            window.addEventListener('pageshow', function (event) {
                if (event.persisted) { refreshLogos(); }
            });
        }
    };
});
