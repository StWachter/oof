/**
 * SiteFeedback – Button und Formular (Frontend und Manager)
 * Konfiguration und Texte kommen vom Plugin als window.SiteFeedback.
 */
(function () {
    'use strict';

    // Fehler der Seite mitschreiben (ab dem Laden dieses Skripts), höchstens 20, gekürzt
    var errors = [];
    function logError(text) {
        text = String(text || '').replace(/\s+/g, ' ').trim().slice(0, 300);
        if (text && errors.length < 20 && errors.indexOf(text) === -1) errors.push(text);
    }
    window.addEventListener('error', function (e) {
        var t = e.target;
        if (t && t !== window && (t.src || t.href)) {
            logError('Load failed: ' + (t.src || t.href)); // Bild, Skript oder Stylesheet
        } else {
            logError((e.message || 'Error') + (e.filename ? ' (' + e.filename.split('/').pop() + ':' + e.lineno + ')' : ''));
        }
    }, true);
    window.addEventListener('unhandledrejection', function (e) {
        var r = e.reason;
        logError('Promise: ' + (r && r.message ? r.message : r));
    });
    if (window.console && typeof console.error === 'function') {
        var consoleError = console.error;
        console.error = function () {
            logError(Array.prototype.map.call(arguments, function (a) { return a && a.message ? a.message : String(a); }).join(' '));
            return consoleError.apply(console, arguments);
        };
    }

    // Im Manager steht das Skript im <head>: erst starten, wenn es <body> gibt.
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }

    function start() {
    var cfg = window.SiteFeedback;
    if (!cfg || !cfg.connector || document.querySelector('.sfb')) return;

    var MAX_IMAGES = 3; // plus automatischer bzw. markierter Screenshot
    var IGNORE = /^(js-|sfb)/;
    var ignoreCustom = null;
    try { ignoreCustom = cfg.ignoreClasses ? new RegExp(cfg.ignoreClasses) : null; } catch (e) { ignoreCustom = null; }
    var lang = cfg.lang || {};
    // Touch-Geräte: beim Öffnen nicht sofort die Bildschirmtastatur hochholen
    var coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;

    var state = { images: [], imageUrls: [], selection: null, selectionNode: null, selecting: false, shot: '' };

    // Name des aktiven Breakpoints aus sitefeedback.breakpoints (größte Mindestbreite, die passt)
    function breakpoint() {
        var name = '';
        (cfg.breakpoints || []).forEach(function (bp) { if (window.innerWidth >= bp.min) name = bp.name; });
        return name;
    }

    function t(key, params) {
        var text = lang[key] || key;
        Object.keys(params || {}).forEach(function (name) {
            text = text.split('[[+' + name + ']]').join(params[name]);
        });
        return text;
    }

    function el(tag, attrs, children) {
        var node = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (key) {
            if (key === 'text') node.textContent = attrs[key];
            else node.setAttribute(key, attrs[key]);
        });
        (children || []).forEach(function (child) { if (child) node.appendChild(child); });
        return node;
    }

    // kleine Symbole für die Werkzeugleiste des Editors (Strich in currentColor)
    var ICONS = {
        rect: '<rect x="4" y="6" width="16" height="12" rx="1"/>',
        arrow: '<path d="M5 19 19 5M10 5h9v9"/>',
        redact: '<rect x="4" y="8" width="16" height="8" rx="1" fill="currentColor"/>',
        undo: '<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>',
        camera: '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
        target: '<circle cx="12" cy="12" r="7"/><path d="M12 2v4M12 18v4M2 12h4M18 12h4"/>'
    };
    function icon(name) {
        var span = el('span', { class: 'sfb-icon', 'aria-hidden': 'true' });
        span.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + ICONS[name] + '</svg>';
        return span;
    }

    // Fokus innerhalb eines Dialogs halten (Editor)
    function trapFocus(container, e) {
        if (e.key !== 'Tab') return;
        var items = container.querySelectorAll('button:not([disabled]), [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
        if (!items.length) return;
        var first = items[0], last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }

    // ---------------------------------------------------------------- Aufbau

    var root = el('div', { class: 'sfb', 'data-sfb': '' });
    var toggle = el('button', { type: 'button', class: 'sfb__toggle', 'aria-haspopup': 'dialog', 'aria-expanded': 'false', text: t('toggle') });

    // ohne Login: optionaler Name; dazu ein unsichtbares Feld gegen Spam-Bots
    var name = cfg.anonymous ? el('input', { type: 'text', id: 'sfb-name', class: 'sfb__input', maxlength: '100', autocomplete: 'name' }) : null;
    var honeypot = el('input', { type: 'text', name: 'website', class: 'sfb__hp', tabindex: '-1', autocomplete: 'off', 'aria-hidden': 'true' });
    var title = el('input', { type: 'text', id: 'sfb-title', class: 'sfb__input', maxlength: '120', required: '', placeholder: t('title_placeholder') });
    var description = el('textarea', { id: 'sfb-description', class: 'sfb__input sfb__input--area', rows: '4', maxlength: '5000', placeholder: t('description_placeholder') });
    var selectButton = el('button', { type: 'button', class: 'sfb__tool' }, [icon('target'), el('span', { text: t('select_area') })]);
    var selectionInfo = el('p', { class: 'sfb__hint', 'aria-live': 'polite' });
    var type = el('select', { id: 'sfb-type', class: 'sfb__input' });
    (cfg.types || []).forEach(function (label) { type.appendChild(el('option', { value: label, text: label })); });
    var urgent = el('input', { type: 'checkbox', id: 'sfb-urgent' });
    var screenshot = el('input', { type: 'checkbox', id: 'sfb-screenshot', checked: '' });
    var screenshotRow = el('label', { class: 'sfb__check', for: 'sfb-screenshot' }, [screenshot, el('span', { text: t('screenshot') })]);
    var annotateButton = el('button', { type: 'button', class: 'sfb__tool' }, [icon('camera'), el('span', { text: t('annotate') })]);
    var shotPreview = el('div', { class: 'sfb__thumbs' });
    var files = el('input', { type: 'file', id: 'sfb-files', class: 'sfb__file', accept: 'image/png,image/jpeg,image/webp,image/gif', multiple: '' });
    var thumbs = el('div', { class: 'sfb__thumbs' });

    var status = el('div', { class: 'sfb__status', role: 'alert' });
    var submit = el('button', { type: 'submit', class: 'sfb__primary', text: t('submit') });
    var close = el('button', { type: 'button', class: 'sfb__close', 'aria-label': t('close'), text: '×' });
    // Ansage nach dem Senden: Live-Region gibt es von Anfang an, nur der Text wechselt
    var toast = el('div', { class: 'sfb__toast', role: 'status', 'aria-live': 'polite', hidden: '' });

    var form = el('form', { class: 'sfb__form', novalidate: '' }, [
        name ? el('label', { class: 'sfb__label', for: 'sfb-name', text: t('name') }) : null, name,
        name ? el('p', { class: 'sfb__hint', text: t('name_hint') }) : null,
        honeypot,
        el('label', { class: 'sfb__label', for: 'sfb-title', text: t('title') }), title,
        el('div', { class: 'sfb__row sfb__row--split' }, [
            // ohne eingestellte Arten keine Auswahl
            type.options.length ? el('div', {}, [el('label', { class: 'sfb__label', for: 'sfb-type', text: t('type') }), type]) : null,
            el('label', { class: 'sfb__check', for: 'sfb-urgent' }, [urgent, el('span', { text: t('urgent') })])
        ]),
        el('label', { class: 'sfb__label', for: 'sfb-description', text: t('description') }), description,
        // die beiden wichtigsten Werkzeuge nebeneinander, gleich breit: Screenshot zuerst
        el('div', { class: 'sfb__tools' }, [annotateButton, selectButton]), shotPreview, selectionInfo,
        screenshotRow,
        el('label', { class: 'sfb__label', for: 'sfb-files', text: t('images') }), files, thumbs,
        el('p', { class: 'sfb__hint', text: t('privacy') }),
        status,
        el('div', { class: 'sfb__actions' }, [submit])
    ]);

    var panel = el('div', { class: 'sfb__panel', role: 'dialog', 'aria-modal': 'false', 'aria-labelledby': 'sfb-heading', tabindex: '-1', hidden: '' }, [
        el('div', { class: 'sfb__head' }, [el('h2', { id: 'sfb-heading', class: 'sfb__heading', text: t('heading') }), close]),
        form
    ]);
    var outline = el('div', { class: 'sfb__outline', hidden: '' });

    // Farbe des Reiters aus sitefeedback.button_color; Schrift aus button_text_color, sonst hell oder dunkel.
    // Die Buttons im Formular behalten ihre feste Farbe, damit sie auf weißem Grund immer erkennbar sind.
    var hex = /^#[0-9a-f]{6}$/i;
    if (hex.test(cfg.color || '')) {
        var rgb = [1, 3, 5].map(function (i) { return parseInt(cfg.color.substr(i, 2), 16) / 255; }).map(function (c) {
            return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
        });
        var luminance = 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
        root.style.setProperty('--sfb-tab', cfg.color);
        root.style.setProperty('--sfb-tab-text', luminance > 0.4 ? '#1a1a1a' : '#fff');
    }
    if (hex.test(cfg.textColor || '')) root.style.setProperty('--sfb-tab-text', cfg.textColor);

    root.appendChild(toggle);
    root.appendChild(panel);
    root.appendChild(toast);
    document.body.appendChild(outline);
    document.body.appendChild(root);

    // ---------------------------------------------------------------- Öffnen/Schließen

    function open() {
        panel.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        if (state.selectionNode) place(state.selectionNode); // ausgewählter Bereich gehört zur offenen Meldung
        if (coarse) panel.focus(); else title.focus();
    }
    function hide() {
        panel.hidden = true;
        outline.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
    }
    toggle.addEventListener('click', function () {
        if (state.selecting) { stopSelecting(false); return; }
        panel.hidden ? open() : hide();
    });

    // Beim Scrollen (auch in Bereichen wie dem Manager) zur Seite, kurz nach dem Scrollen zurück
    var scrollTimer = null;
    document.addEventListener('scroll', function () {
        if (!panel.hidden || state.selecting || document.activeElement === toggle) return;
        toggle.classList.add('sfb__toggle--away');
        clearTimeout(scrollTimer);
        scrollTimer = setTimeout(function () { toggle.classList.remove('sfb__toggle--away'); }, 700);
    }, { passive: true, capture: true });
    toggle.addEventListener('focus', function () { toggle.classList.remove('sfb__toggle--away'); });
    close.addEventListener('click', hide);
    // Esc nur, wenn das Feedback gerade offen ist (sonst gehört Esc der Seite bzw. dem Manager)
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape' || editor) return;
        if (state.selecting) { stopSelecting(false); e.stopPropagation(); }
        else if (!panel.hidden && panel.contains(document.activeElement)) hide();
    });

    var toastTimer = null;
    function showToast(message) {
        toast.textContent = message;
        toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toast.hidden = true; toast.textContent = ''; }, 4000);
    }

    // ---------------------------------------------------------------- Bereich auswählen

    function ignored(c) {
        return c.indexOf('__') !== -1 || c.indexOf('--') !== -1 || IGNORE.test(c) || (ignoreCustom && ignoreCustom.test(c));
    }
    function moduleOf(node) {
        for (var n = node; n && n !== document.body; n = n.parentElement) {
            var classes = Array.prototype.filter.call(n.classList || [], function (c) { return !ignored(c); });
            if (classes.length) return { node: n, name: classes[0] };
        }
        return null;
    }
    function selectorOf(node) {
        var parts = [];
        for (var n = node, i = 0; n && n !== document.body && i < 4; n = n.parentElement, i++) {
            var part = n.tagName.toLowerCase();
            if (n.id) { parts.unshift(part + '#' + n.id); break; }
            var cls = Array.prototype.slice.call(n.classList || [], 0, 2).filter(function (c) { return c.indexOf('sfb') !== 0; });
            if (cls.length) part += '.' + cls.join('.');
            parts.unshift(part);
        }
        return parts.join(' > ');
    }
    function place(target) {
        var r = target.getBoundingClientRect();
        outline.style.top = (r.top + window.scrollY) + 'px';
        outline.style.left = (r.left + window.scrollX) + 'px';
        outline.style.width = r.width + 'px';
        outline.style.height = r.height + 'px';
        outline.hidden = false;
    }
    function onHover(e) {
        if (root.contains(e.target)) return;
        place(e.target);
    }
    function onPick(e) {
        if (root.contains(e.target)) return;
        e.preventDefault();
        e.stopPropagation();
        var mod = moduleOf(e.target);
        var heading = (mod ? mod.node : e.target).querySelector('h1,h2,h3,h4,h5,h6,.h1,.h2,.h3');
        state.selection = {
            module: mod ? mod.name : '',
            selector: selectorOf(e.target),
            text: ((heading || e.target).textContent || '').replace(/\s+/g, ' ').trim().slice(0, 120)
        };
        state.selectionNode = e.target;
        stopSelecting(true);
    }
    function startSelecting() {
        state.selecting = true;
        panel.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        document.documentElement.classList.add('sfb-selecting');
        document.addEventListener('mouseover', onHover, true);
        document.addEventListener('click', onPick, true);
    }
    function stopSelecting() {
        state.selecting = false;
        document.documentElement.classList.remove('sfb-selecting');
        document.removeEventListener('mouseover', onHover, true);
        document.removeEventListener('click', onPick, true);
        // Rahmen zeigt immer die ausgewählte Stelle, beim Abbrechen ohne Auswahl keinen
        if (state.selectionNode) place(state.selectionNode); else outline.hidden = true;
        selectionInfo.textContent = state.selection
            ? t('selected') + ' ' + (state.selection.module || t('element')) + (state.selection.text ? ' – „' + state.selection.text + '“' : '')
            : '';
        open();
    }
    selectButton.addEventListener('click', startSelecting);

    // ---------------------------------------------------------------- Bilder

    function addImage(file) {
        if (!file || !/^image\//.test(file.type)) return;
        if (state.images.length >= MAX_IMAGES) { status.textContent = t('err_max_images', { max: MAX_IMAGES }); return; }
        var maxBytes = cfg.maxImageBytes || 5 * 1024 * 1024;
        if (file.size > maxBytes) { status.textContent = t('err_image_size', { max: Math.floor(maxBytes / 1048576 * 10) / 10 }); return; }
        state.images.push(file);
        renderThumbs();
    }
    function renderThumbs() {
        state.imageUrls.forEach(function (url) { URL.revokeObjectURL(url); });
        state.imageUrls = [];
        thumbs.innerHTML = '';
        state.images.forEach(function (file, i) {
            var label = t('image') + ' ' + (i + 1);
            var url = URL.createObjectURL(file);
            state.imageUrls.push(url);
            var remove = el('button', { type: 'button', class: 'sfb__remove', 'aria-label': label + ' ' + t('image_remove'), text: '×' });
            remove.addEventListener('click', function () { state.images.splice(i, 1); renderThumbs(); });
            thumbs.appendChild(el('div', { class: 'sfb__thumb' }, [el('img', { alt: label, src: url }), remove]));
        });
    }
    files.addEventListener('change', function () {
        Array.prototype.forEach.call(files.files, addImage);
        files.value = '';
    });
    description.addEventListener('paste', function (e) {
        var items = (e.clipboardData && e.clipboardData.items) || [];
        Array.prototype.forEach.call(items, function (item) {
            if (item.kind === 'file') addImage(item.getAsFile());
        });
    });

    // html2canvas erst beim ersten Screenshot laden (rund 200 KB)
    var html2canvasLoading = null;
    function loadHtml2canvas() {
        if (typeof window.html2canvas === 'function') return Promise.resolve();
        if (!html2canvasLoading) {
            html2canvasLoading = new Promise(function (resolve, reject) {
                var script = document.createElement('script');
                script.src = cfg.html2canvas;
                script.onload = resolve;
                script.onerror = function () { html2canvasLoading = null; reject(); };
                document.head.appendChild(script);
            });
        }
        return html2canvasLoading;
    }

    // Kopie für html2canvas vorbereiten: Dinge, die html2canvas nicht zeichnen kann, ersetzen
    function prepareClone(doc) {
        // SVG-Sprite: <use href="#id"> durch den Inhalt des Symbols ersetzen, sonst fehlen Logo und Icons
        Array.prototype.forEach.call(doc.querySelectorAll('svg use'), function (use) {
            var ref = use.getAttribute('href') || use.getAttribute('xlink:href') || '';
            if (ref.charAt(0) !== '#') return;
            var symbol = doc.getElementById(ref.slice(1));
            var svg = use.closest('svg');
            if (!symbol || !svg) return;
            if (!svg.getAttribute('viewBox') && symbol.getAttribute('viewBox')) svg.setAttribute('viewBox', symbol.getAttribute('viewBox'));
            var group = doc.createElementNS('http://www.w3.org/2000/svg', 'g');
            Array.prototype.forEach.call(symbol.childNodes, function (child) { group.appendChild(child.cloneNode(true)); });
            use.parentNode.replaceChild(group, use);
        });
        // Verlaufsschrift (background-clip: text) zeichnet html2canvas als Kasten: erste Verlaufsfarbe deckend als Schriftfarbe
        var view = doc.defaultView;
        Array.prototype.forEach.call(doc.body.querySelectorAll('*'), function (node) {
            var cs = view.getComputedStyle(node);
            if (!/\btext\b/.test(cs.backgroundClip + ' ' + cs.webkitBackgroundClip)) return;
            var color = cs.backgroundImage.match(/rgba?\([^)]*\)/);
            node.style.background = 'none';
            node.style.color = color ? color[0].replace(/rgba\(([^,]+),([^,]+),([^,]+),[^)]+\)/, 'rgb($1,$2,$3)') : '';
            node.style.webkitTextFillColor = '';
        });
    }

    function captureViewport(force) {
        if (!force && !screenshot.checked) return Promise.resolve('');
        root.style.visibility = 'hidden';
        // html2canvas scrollt seine Kopie vor onclone an die Scrollposition; mit scroll-behavior: smooth kommt sie
        // dort nicht an und der Screenshot zeigt den Seitenanfang. Inline-Stil wird mitkopiert.
        var html = document.documentElement;
        var scrollBehavior = html.style.scrollBehavior;
        html.style.scrollBehavior = 'auto';
        return loadHtml2canvas().then(function () {
            return window.html2canvas(document.body, {
                x: window.scrollX, y: window.scrollY,
                width: window.innerWidth, height: window.innerHeight,
                scale: Math.min(window.devicePixelRatio || 1, 1.5),
                useCORS: true, logging: false,
                ignoreElements: function (node) { return node === root || node === outline; },
                onclone: function (doc) { try { prepareClone(doc); } catch (e) { /* Screenshot trotzdem erstellen */ } }
            });
        }).then(function (canvas) {
            return canvas.toDataURL('image/jpeg', 0.85);
        }).catch(function () {
            return '';
        }).finally(function () {
            root.style.visibility = '';
            html.style.scrollBehavior = scrollBehavior;
        });
    }

    // ---------------------------------------------------------------- Screenshot markieren

    var editor = null;

    // Ein markierter Screenshot ersetzt den automatischen: Checkbox nur ohne markierten Screenshot
    function renderShot() {
        screenshotRow.hidden = !!state.shot;
        screenshot.checked = !state.shot;
        shotPreview.innerHTML = '';
        if (!state.shot) return;
        var remove = el('button', { type: 'button', class: 'sfb__remove', 'aria-label': t('screenshot_remove'), text: '×' });
        remove.addEventListener('click', function () { state.shot = ''; renderShot(); annotateButton.focus(); });
        shotPreview.appendChild(el('div', { class: 'sfb__thumb' }, [el('img', { alt: t('screenshot_taken'), src: state.shot }), remove]));
    }

    function openEditor(dataUrl) {
        var image = new Image();
        image.onload = function () {
            var canvas = el('canvas', { class: 'sfb-editor__canvas', 'aria-label': t('annotate_hint') });
            canvas.width = image.naturalWidth;
            canvas.height = image.naturalHeight;
            var ctx = canvas.getContext('2d');
            var shapes = [];
            var tool = 'rect';
            var draft = null;
            var line = Math.max(3, Math.round(canvas.width / 400));

            function draw() {
                ctx.drawImage(image, 0, 0);
                shapes.concat(draft ? [draft] : []).forEach(function (s) {
                    var x = Math.min(s.x1, s.x2), y = Math.min(s.y1, s.y2), w = Math.abs(s.x2 - s.x1), h = Math.abs(s.y2 - s.y1);
                    if (s.tool === 'redact') {
                        ctx.fillStyle = '#000';
                        ctx.fillRect(x, y, w, h);
                        return;
                    }
                    ctx.strokeStyle = '#e5251a';
                    ctx.fillStyle = '#e5251a';
                    ctx.lineWidth = line;
                    if (s.tool === 'rect') {
                        ctx.strokeRect(x, y, w, h);
                        return;
                    }
                    var angle = Math.atan2(s.y2 - s.y1, s.x2 - s.x1), head = line * 5;
                    ctx.beginPath();
                    ctx.moveTo(s.x1, s.y1);
                    ctx.lineTo(s.x2, s.y2);
                    ctx.stroke();
                    ctx.beginPath();
                    ctx.moveTo(s.x2, s.y2);
                    ctx.lineTo(s.x2 - head * Math.cos(angle - 0.45), s.y2 - head * Math.sin(angle - 0.45));
                    ctx.lineTo(s.x2 - head * Math.cos(angle + 0.45), s.y2 - head * Math.sin(angle + 0.45));
                    ctx.closePath();
                    ctx.fill();
                });
            }
            function point(e) {
                var r = canvas.getBoundingClientRect();
                return { x: (e.clientX - r.left) * canvas.width / r.width, y: (e.clientY - r.top) * canvas.height / r.height };
            }
            canvas.addEventListener('pointerdown', function (e) {
                var p = point(e);
                draft = { tool: tool, x1: p.x, y1: p.y, x2: p.x, y2: p.y };
                canvas.setPointerCapture(e.pointerId);
            });
            canvas.addEventListener('pointermove', function (e) {
                if (!draft) return;
                var p = point(e);
                draft.x2 = p.x; draft.y2 = p.y;
                draw();
            });
            function finish() {
                if (draft && (Math.abs(draft.x2 - draft.x1) > 4 || Math.abs(draft.y2 - draft.y1) > 4)) shapes.push(draft);
                draft = null;
                draw();
            }
            canvas.addEventListener('pointerup', finish);
            canvas.addEventListener('pointercancel', function () { draft = null; draw(); });

            var tools = {};
            function toolButton(key) {
                var b = el('button', { type: 'button', class: 'sfb-editor__tool', 'aria-pressed': String(key === tool), title: t('tool_' + key) },
                    [icon(key), el('span', { class: 'sfb-editor__label', text: t('tool_' + key) })]);
                b.addEventListener('click', function () {
                    tool = key;
                    Object.keys(tools).forEach(function (k) { tools[k].setAttribute('aria-pressed', String(k === key)); });
                });
                tools[key] = b;
                return b;
            }
            var undo = el('button', { type: 'button', class: 'sfb-editor__tool', title: t('undo') }, [icon('undo'), el('span', { class: 'sfb-editor__label', text: t('undo') })]);
            undo.addEventListener('click', function () { shapes.pop(); draw(); });
            var cancel = el('button', { type: 'button', class: 'sfb__secondary', text: t('cancel') });
            var apply = el('button', { type: 'button', class: 'sfb__primary', text: t('apply') });

            editor = el('div', { class: 'sfb sfb-editor', role: 'dialog', 'aria-modal': 'true', 'aria-label': t('editor') }, [
                el('div', { class: 'sfb-editor__bar' }, [
                    el('div', { class: 'sfb-editor__tools', role: 'group', 'aria-label': t('annotate_hint') }, [toolButton('rect'), toolButton('arrow'), toolButton('redact'), undo]),
                    el('span', { class: 'sfb-editor__hint', text: t('annotate_hint') }),
                    el('div', { class: 'sfb-editor__actions' }, [cancel, apply])
                ]),
                el('div', { class: 'sfb-editor__stage' }, [canvas])
            ]);
            function closeEditor() {
                document.removeEventListener('keydown', onKey, true);
                editor.remove();
                editor = null;
                open();
            }
            function onKey(e) {
                if (e.key === 'Escape') { e.stopPropagation(); closeEditor(); return; }
                trapFocus(editor, e);
            }
            cancel.addEventListener('click', closeEditor);
            apply.addEventListener('click', function () {
                state.shot = canvas.toDataURL('image/jpeg', 0.85);
                renderShot();
                closeEditor();
            });
            document.addEventListener('keydown', onKey, true);
            document.body.appendChild(editor);
            draw();
            tools.rect.focus();
        };
        image.src = dataUrl;
    }

    annotateButton.addEventListener('click', function () {
        panel.hidden = true;
        captureViewport(true).then(function (shot) {
            if (!shot) { open(); status.textContent = t('err_capture'); return; }
            openEditor(shot);
        });
    });

    // ---------------------------------------------------------------- Senden

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!title.value.trim()) { status.textContent = t('err_title'); title.focus(); return; }

        submit.disabled = true;
        status.textContent = '';
        panel.hidden = true;

        (state.shot ? Promise.resolve(state.shot) : captureViewport(false)).then(function (shot) {
            panel.hidden = false;
            status.textContent = t('sending');
            var data = new FormData();
            data.append('language', cfg.language || '');
            data.append('title', title.value.trim());
            data.append('description', description.value);
            if (name) data.append('name', name.value.trim());
            data.append('website', honeypot.value);
            data.append('type', type.value);
            data.append('priority', urgent.checked ? 'high' : 'normal');
            data.append('source', cfg.source || 'frontend');
            data.append('context', JSON.stringify({
                url: window.location.href,
                resourceId: cfg.page && cfg.page.resourceId,
                pagetitle: (cfg.page && cfg.page.pagetitle) || document.title,
                template: cfg.page && cfg.page.template,
                contextKey: cfg.page && cfg.page.contextKey,
                viewport: window.innerWidth + ' × ' + window.innerHeight,
                userAgent: navigator.userAgent,
                selection: state.selection,
                breakpoint: breakpoint(),
                scroll: Math.round(window.scrollY),
                pixelRatio: window.devicePixelRatio || 1,
                orientation: window.innerWidth >= window.innerHeight ? 'landscape' : 'portrait',
                language: document.documentElement.lang || '',
                errors: errors.slice()
            }));
            if (shot) data.append('screenshot', shot);
            state.images.forEach(function (file) { data.append('images[]', file); });

            return fetch(cfg.connector, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { 'X-Feedback-Token': cfg.token }
            }).then(function (res) { return res.json(); });
        }).then(function (res) {
            if (!res.ok) {
                status.textContent = res.message || t('err_send');
                return;
            }
            status.textContent = '';
            form.reset();
            state.images = []; state.selection = null; state.selectionNode = null; state.shot = '';
            renderThumbs(); renderShot(); selectionInfo.textContent = ''; outline.hidden = true;
            panel.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
            toggle.focus();
            showToast(res.message || t('sent'));
        }).catch(function () {
            panel.hidden = false;
            status.textContent = t('err_network');
        }).finally(function () {
            submit.disabled = false;
        });
    });
    }
})();
