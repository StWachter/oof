/**
 * SiteFeedback – Verwaltungsseite im Manager (ohne ExtJS)
 * Konfiguration und Texte kommen vom Controller als window.SiteFeedbackCmp, Daten von mgr.php.
 */
(function () {
    'use strict';

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }

    function start() {
    var cfg = window.SiteFeedbackCmp;
    var root = document.getElementById('sitefeedback-cmp');
    if (!cfg || !root || root.getAttribute('data-ready')) return;
    root.setAttribute('data-ready', '1');
    var lang = cfg.lang || {};
    // own: nur eigene Meldungen, team: alle außer Admin-Meldungen; beide nur lesen und kommentieren
    // (keine Auswahl, kein Erledigen, Löschen, Export)
    var manage = cfg.mode === 'manage';
    if (!manage) root.classList.add('sfb-cmp--own');

    var state = { status: 'all', source: '', type: '', items: [], current: null, busy: false, selected: [], listRequest: 0 };

    function t(key) { return lang[key] || key; }

    function el(tag, attrs, children) {
        var node = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (key) {
            if (key === 'text') node.textContent = attrs[key];
            else if (key === 'onclick') node.addEventListener('click', attrs[key]);
            else node.setAttribute(key, attrs[key]);
        });
        (children || []).forEach(function (child) {
            if (child === null || child === undefined) return;
            node.appendChild(typeof child === 'string' ? document.createTextNode(child) : child);
        });
        return node;
    }

    // Kopieren: Clipboard-API (nur https) oder Rückfall über ein unsichtbares Textfeld
    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text);
        return new Promise(function (resolve, reject) {
            var area = el('textarea', { readonly: '', class: 'sfb-cmp__copy' });
            area.value = text;
            document.body.appendChild(area);
            area.select();
            var ok = false;
            try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
            area.remove();
            ok ? resolve() : reject();
        });
    }
    function copy(text, message) {
        copyText(text).then(function () { showNotice(message || t('copied'), false); }, function () { showNotice(t('err_copy'), true); });
    }

    function date(value) {
        if (!value) return '';
        var d = new Date(value.replace(' ', 'T'));
        return isNaN(d) ? value : d.toLocaleString(undefined, { dateStyle: 'short', timeStyle: 'short' });
    }

    function request(params, body) {
        var url = cfg.connector + '?' + new URLSearchParams(params).toString();
        var options = { credentials: 'same-origin', headers: { 'X-SiteFeedback-Token': cfg.token } };
        if (body) {
            options.method = 'POST';
            options.body = new URLSearchParams(body);
        }
        return fetch(url, options).then(function (res) {
            return res.json().catch(function () { return { ok: false, message: t('err_request') }; });
        }).catch(function () {
            return { ok: false, message: t('err_request') };
        });
    }

    // ---------------------------------------------------------------- Aufbau

    var notice = el('div', { class: 'sfb-cmp__notice', role: 'status', 'aria-live': 'polite', hidden: '' });

    function select(label, options, value, onChange) {
        var node = el('select', { class: 'sfb-cmp__select', 'aria-label': label });
        options.forEach(function (o) {
            var option = el('option', { value: o[0], text: o[1] });
            if (o[0] === value) option.selected = true;
            node.appendChild(option);
        });
        node.addEventListener('change', function () { onChange(node.value); });
        return node;
    }

    // Kopf wie bei MODX-Seiten: Titel links, Aktionen rechts (Export, Systemeinstellungen des Namespace)
    var heading = root.querySelector('.sfb-cmp__heading');
    var header = el('div', { class: 'sfb-cmp__header' }, [
        heading,
        el('div', { class: 'sfb-cmp__headerActions' }, [
            manage ? el('button', { type: 'button', class: 'sfb-cmp__button', text: t('export'), onclick: function () {
                window.location.href = cfg.connector + '?' + new URLSearchParams({ action: 'export', status: state.status, token: cfg.token }).toString();
            } }) : null,
            cfg.canAccess ? el('button', { type: 'button', class: 'sfb-cmp__button', text: t('access'), onclick: function () { accessDialog(); } }) : null,
            manage ? el('a', { class: 'sfb-cmp__button', href: cfg.settingsUrl, text: t('settings') }) : null
        ])
    ]);
    var toolbar = el('div', { class: 'sfb-cmp__toolbar' }, [
        select(t('status'), [['all', t('status_all')], ['open', t('status_open')], ['done', t('status_done')]], state.status, function (v) { state.status = v; loadList(); }),
        select(t('source'), [['', t('source_all')], ['frontend', t('source_frontend')], ['manager', t('source_manager')]], state.source, function (v) { state.source = v; loadList(); }),
        (cfg.types || []).length ? select(t('type'), [['', t('type_all')]].concat(cfg.types.map(function (label) { return [label, label]; })), state.type, function (v) { state.type = v; loadList(); }) : null,
        el('button', { type: 'button', class: 'sfb-cmp__button', text: t('refresh'), onclick: function () { loadList(); if (state.current) loadItem(state.current); } })
    ]);

    function statusBadge(item) {
        return el('span', { class: 'sfb-cmp__status sfb-cmp__status--' + item.status, text: t('status_' + item.status) });
    }

    // Zähler der Kommentare neben dem Titel
    function commentCount(item) {
        if (!item.comments) return null;
        var label = item.comments + ' ' + t('comments');
        var icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        icon.setAttribute('viewBox', '0 0 16 16');
        icon.setAttribute('aria-hidden', 'true');
        var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        path.setAttribute('d', 'M2 3h12v8H6l-3 3v-3H2z');
        icon.appendChild(path);
        return el('span', { class: 'sfb-cmp__count', title: label, 'aria-label': label }, [icon, String(item.comments)]);
    }

    // Labels in eigener Zeile: dringend vor der Art, in der Liste dahinter die Kommentare
    function tags(item, extra) {
        var parts = [
            item.priority === 'high' ? el('span', { class: 'sfb-cmp__tag sfb-cmp__tag--error', text: t('priority_high') }) : null,
            item.type ? el('span', { class: 'sfb-cmp__tag', text: item.type }) : null,
            extra || null
        ].filter(Boolean);
        return parts.length ? el('div', { class: 'sfb-cmp__tags' }, parts) : null;
    }

    var list = el('div', { class: 'sfb-cmp__list' });
    var detail = el('div', { class: 'sfb-cmp__detail' }, [el('p', { class: 'sfb-cmp__muted', text: t('select_hint') })]);

    root.appendChild(header);
    root.appendChild(el('p', { class: 'sfb-cmp__intro', text: t(manage ? 'intro' : (cfg.mode === 'team' ? 'intro_team' : 'intro_own')) }));
    root.appendChild(toolbar);
    root.appendChild(notice);
    root.appendChild(el('div', { class: 'sfb-cmp__columns' }, [list, detail]));

    function showNotice(message, isError) {
        notice.textContent = message || '';
        notice.hidden = !message;
        notice.className = 'sfb-cmp__notice' + (isError ? ' sfb-cmp__notice--error' : '');
    }

    // ---------------------------------------------------------------- Liste

    function loadList() {
        list.innerHTML = '';
        list.appendChild(el('p', { class: 'sfb-cmp__muted', text: t('loading') }));
        var requestId = ++state.listRequest;
        request({ action: 'list', status: state.status, source: state.source, type: state.type }).then(function (res) {
            if (requestId !== state.listRequest) return; // inzwischen neuer Filter: ältere Antwort verwerfen
            if (!res.ok) { showNotice(res.message, true); return; }
            state.items = res.items || [];
            // Auswahl nur für Einträge behalten, die noch in der Liste stehen
            state.selected = state.selected.filter(function (id) { return state.items.some(function (item) { return item.id === id; }); });
            renderList();
        });
    }

    function renderList() {
        list.innerHTML = '';
        if (!state.items.length) {
            list.appendChild(el('p', { class: 'sfb-cmp__muted', text: t('empty') }));
            return;
        }
        var body = el('tbody');
        state.items.forEach(function (item) {
            var check = el('input', { type: 'checkbox', class: 'sfb-cmp__check', 'aria-label': t('select_item') + ': ' + item.title });
            check.checked = state.selected.indexOf(item.id) !== -1;
            check.addEventListener('change', function () { toggleSelected(item.id, check.checked); });
            var row = el('tr', { class: 'sfb-cmp__row' + (item.id === state.current ? ' sfb-cmp__row--active' : '') + (item.status === 'done' ? ' sfb-cmp__row--done' : '') }, [
                manage ? el('td', { class: 'sfb-cmp__checkCell' }, [check]) : null,
                el('td', { class: 'sfb-cmp__nowrap sfb-cmp__number', text: '#' + item.id }),
                el('td', {}, [
                    el('button', { type: 'button', class: 'sfb-cmp__link', text: item.title, onclick: function () { loadItem(item.id); } }),
                    tags(item, commentCount(item))
                ]),
                el('td', { text: t('source_' + item.source) }),
                el('td', {}, [statusBadge(item)]),
                el('td', { class: 'sfb-cmp__nowrap', text: date(item.createdon) })
            ]);
            body.appendChild(row);
        });
        allCheck = el('input', { type: 'checkbox', class: 'sfb-cmp__check', 'aria-label': t('select_all') });
        allCheck.addEventListener('change', function () {
            state.selected = allCheck.checked ? state.items.map(function (item) { return item.id; }) : [];
            body.querySelectorAll('.sfb-cmp__check').forEach(function (box) { box.checked = allCheck.checked; });
            updateSelection();
        });
        bulk = el('div', { class: 'sfb-cmp__bulk', role: 'region' });
        list.appendChild(bulk);
        updateSelection();
        list.appendChild(el('table', { class: 'sfb-cmp__table' }, [
            el('thead', {}, [el('tr', {}, [
                manage ? el('th', { class: 'sfb-cmp__checkCell' }, [allCheck]) : null,
                el('th', { text: t('number') }), el('th', { text: t('title') }), el('th', { text: t('source') }), el('th', { text: t('status') }), el('th', { text: t('date') })
            ])]),
            body
        ]));
    }

    // ---------------------------------------------------------------- Mehrfachauswahl

    var bulk = null;
    var allCheck = null;

    function toggleSelected(id, on) {
        state.selected = state.selected.filter(function (x) { return x !== id; });
        if (on) state.selected.push(id);
        updateSelection();
    }

    // Leiste und „Alle auswählen“ an die Auswahl anpassen, ohne die Tabelle neu aufzubauen
    function updateSelection() {
        var n = state.selected.length;
        if (allCheck) {
            allCheck.checked = n > 0 && n === state.items.length;
            allCheck.indeterminate = n > 0 && n < state.items.length;
        }
        if (!bulk) return;
        bulk.innerHTML = '';
        bulk.hidden = !n;
        if (!n) return;
        bulk.setAttribute('aria-label', t('selected').replace('[[+count]]', n));
        bulkActions(n).forEach(function (node) { bulk.appendChild(node); });
    }

    function bulkActions(n) {
        function run(op, after) {
            if (state.busy) return;
            state.busy = true;
            request({ action: 'bulk' }, { op: op, ids: state.selected.join(',') }).then(function (res) {
                state.busy = false;
                if (!res.ok) { showNotice(res.message, true); return; }
                if (after) { after(res); return; }
                if (op === 'delete' && state.selected.indexOf(state.current) !== -1) {
                    state.current = null;
                    detail.innerHTML = '';
                    detail.appendChild(el('p', { class: 'sfb-cmp__muted', text: t('select_hint') }));
                } else if (state.current && state.selected.indexOf(state.current) !== -1) {
                    loadItem(state.current);
                }
                state.selected = [];
                showNotice('', false);
                loadList();
            });
        }
        return [
            el('strong', { text: t('selected').replace('[[+count]]', n) }),
            el('button', { type: 'button', class: 'sfb-cmp__button', text: t('mark_done'), onclick: function () { run('done'); } }),
            el('button', { type: 'button', class: 'sfb-cmp__button', text: t('reopen'), onclick: function () { run('open'); } }),
            el('button', { type: 'button', class: 'sfb-cmp__button', text: t('copy_markdown'), onclick: function () {
                run('markdown', function (res) { copy(res.markdown); });
            } }),
            el('button', { type: 'button', class: 'sfb-cmp__button sfb-cmp__button--danger', text: t('delete'), onclick: function () {
                if (window.confirm(t('bulk_delete_confirm').replace('[[+count]]', n))) run('delete');
            } }),
            el('button', { type: 'button', class: 'sfb-cmp__link sfb-cmp__bulkClear', text: t('select_none'), onclick: function () { state.selected = []; renderList(); } })
        ];
    }

    // ---------------------------------------------------------------- Detail

    function loadItem(id) {
        state.current = id;
        renderList();
        detail.innerHTML = '';
        detail.appendChild(el('p', { class: 'sfb-cmp__muted', text: t('loading') }));
        request({ action: 'get', id: id }).then(function (res) {
            if (id !== state.current) return; // inzwischen anderer Eintrag gewählt
            if (!res.ok) { showNotice(res.message, true); return; }
            showNotice('', false);
            renderItem(res.item);
            // untereinander (schmale Ansicht): zu den Details springen
            if (window.matchMedia('(max-width: 1000px)').matches) detail.scrollIntoView({ block: 'start' });
        });
    }

    function act(item, action, body, after) {
        if (state.busy) return;
        state.busy = true;
        request({ action: action, id: item.id }, body).then(function (res) {
            state.busy = false;
            showNotice(res.ok ? '' : res.message, true);
            if (!res.ok) return;
            if (after) after(res); else renderItem(res.item);
            loadList();
        });
    }

    // Bilder groß ansehen, ohne die Seite zu verlassen
    function lightbox(sources, index) {
        var opener = document.activeElement;
        var img = el('img', { class: 'sfb-cmp__lightboxImage', alt: '' });
        var counter = el('span', { class: 'sfb-cmp__lightboxCount' });
        var prev = el('button', { type: 'button', class: 'sfb-cmp__lightboxNav sfb-cmp__lightboxNav--prev', 'aria-label': t('image_prev'), text: '‹' });
        var next = el('button', { type: 'button', class: 'sfb-cmp__lightboxNav sfb-cmp__lightboxNav--next', 'aria-label': t('image_next'), text: '›' });
        var close = el('button', { type: 'button', class: 'sfb-cmp__lightboxClose', 'aria-label': t('close'), text: '×' });
        var box = el('div', { class: 'sfb-cmp__lightbox', role: 'dialog', 'aria-modal': 'true', 'aria-label': t('images') }, [img, counter, prev, next, close]);
        function show(i) {
            index = (i + sources.length) % sources.length;
            img.src = sources[index];
            counter.textContent = sources.length > 1 ? (index + 1) + ' / ' + sources.length : '';
            prev.hidden = next.hidden = sources.length < 2;
        }
        function hide() {
            document.removeEventListener('keydown', onKey, true);
            box.remove();
            if (opener && opener.focus) opener.focus();
        }
        function onKey(e) {
            if (e.key === 'Escape') { e.stopPropagation(); hide(); }
            else if (e.key === 'ArrowLeft') show(index - 1);
            else if (e.key === 'ArrowRight') show(index + 1);
            else if (e.key === 'Tab') {
                // Fokus bleibt in der Lightbox
                var items = [close].concat(sources.length > 1 ? [prev, next] : []);
                var i = items.indexOf(document.activeElement);
                e.preventDefault();
                items[(i + (e.shiftKey ? -1 : 1) + items.length) % items.length].focus();
            }
        }
        prev.addEventListener('click', function () { show(index - 1); });
        next.addEventListener('click', function () { show(index + 1); });
        close.addEventListener('click', hide);
        box.addEventListener('click', function (e) { if (e.target === box) hide(); });
        document.addEventListener('keydown', onKey, true);
        document.body.appendChild(box);
        show(index);
        close.focus();
    }

    // Zugriff: Benutzergruppen, die Verwaltungsseite, Widget und Menü sehen (Richtlinie „SiteFeedback“ im Kontext mgr)
    function accessDialog() {
        var opener = document.activeElement;
        var listBox = el('ul', { class: 'sfb-cmp__accessList' }, [el('li', { class: 'sfb-cmp__muted', text: t('loading') })]);
        var close = el('button', { type: 'button', class: 'sfb-cmp__button sfb-cmp__button--primary', text: t('close') });
        var panel = el('div', { class: 'sfb-cmp__dialog', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'sfb-access-title' }, [
            el('h3', { class: 'sfb-cmp__dialogTitle', id: 'sfb-access-title', text: t('access_heading') }),
            el('p', { class: 'sfb-cmp__muted', text: t('access_hint') }),
            listBox,
            el('div', { class: 'sfb-cmp__dialogActions' }, [close])
        ]);
        var overlay = el('div', { class: 'sfb-cmp__overlay' }, [panel]);
        function render(groups) {
            listBox.innerHTML = '';
            groups.forEach(function (g) {
                var id = 'sfb-access-' + g.id;
                var level = el('select', { class: 'sfb-cmp__select', id: id });
                [['none', t('access_none')], ['view', t('access_view')], ['team', t('access_team')], ['manage', t('access_manage')]].forEach(function (o) {
                    var option = el('option', { value: o[0], text: o[1] });
                    if (o[0] === g.level) option.selected = true;
                    level.appendChild(option);
                });
                if (g.locked) level.disabled = true;
                level.addEventListener('change', function () {
                    level.disabled = true;
                    request({ action: 'access_set' }, { group: g.id, level: level.value }).then(function (res) {
                        if (!res.ok) { level.value = g.level; level.disabled = false; showNotice(res.message, true); return; }
                        render(res.groups);
                        showNotice(t('access_saved'), false);
                    });
                });
                listBox.appendChild(el('li', { class: 'sfb-cmp__accessItem' }, [
                    el('label', { for: id }, [g.name, g.locked ? el('span', { class: 'sfb-cmp__muted', text: ' – ' + t('access_locked') }) : null]),
                    level
                ]));
            });
        }
        function hide() {
            document.removeEventListener('keydown', onKey, true);
            overlay.remove();
            if (opener && opener.focus) opener.focus();
        }
        function onKey(e) {
            if (e.key === 'Escape') { e.stopPropagation(); hide(); return; }
            if (e.key !== 'Tab') return;
            // Fokus bleibt im Dialog
            var items = Array.prototype.filter.call(panel.querySelectorAll('select, button'), function (n) { return !n.disabled; });
            var i = items.indexOf(document.activeElement);
            e.preventDefault();
            items[(i + (e.shiftKey ? -1 : 1) + items.length) % items.length].focus();
        }
        close.addEventListener('click', hide);
        overlay.addEventListener('click', function (e) { if (e.target === overlay) hide(); });
        document.addEventListener('keydown', onKey, true);
        root.appendChild(overlay);
        close.focus();
        request({ action: 'access' }).then(function (res) {
            if (!res.ok) { hide(); showNotice(res.message, true); return; }
            render(res.groups);
        });
    }

    function imageUrl(item, name) {
        return cfg.connector + '?' + new URLSearchParams({ action: 'image', id: item.id, name: name, token: cfg.token }).toString();
    }

    function renderItem(item) {
        detail.innerHTML = '';
        var done = item.status === 'done';

        var actions = el('div', { class: 'sfb-cmp__actions' }, [
            el('button', { type: 'button', class: 'sfb-cmp__button sfb-cmp__button--primary', text: done ? t('reopen') : t('mark_done'), onclick: function () {
                act(item, 'status', { status: done ? 'open' : 'done' });
            } }),
            el('button', { type: 'button', class: 'sfb-cmp__button', text: t('copy_markdown'), onclick: function () {
                request({ action: 'markdown', id: item.id }).then(function (res) {
                    if (!res.ok) { showNotice(res.message, true); return; }
                    copy(res.markdown);
                });
            } }),
            el('button', { type: 'button', class: 'sfb-cmp__button sfb-cmp__button--danger', text: t('delete'), onclick: function () {
                if (!window.confirm(t('delete_confirm'))) return;
                act(item, 'delete', {}, function () {
                    state.current = null;
                    detail.innerHTML = '';
                    detail.appendChild(el('p', { class: 'sfb-cmp__muted', text: t('select_hint') }));
                });
            } })
        ]);

        detail.appendChild(el('div', { class: 'sfb-cmp__head' }, [
            el('h3', { class: 'sfb-cmp__title' }, [el('span', { class: 'sfb-cmp__number', text: '#' + item.id + ' ' }), item.title]),
            el('span', { class: 'sfb-cmp__status sfb-cmp__status--' + item.status, text: t('status_' + item.status) })
        ]));
        var detailTags = tags(item);
        if (detailTags) detail.appendChild(detailTags);
        detail.appendChild(el('p', { class: 'sfb-cmp__muted' }, [
            date(item.createdon),
            /^https?:\/\//i.test(item.url || '') ? ' · ' : null,
            /^https?:\/\//i.test(item.url || '') ? el('a', { href: item.url, target: '_blank', rel: 'noopener', text: t('open_page') }) : null
        ]));
        if (manage) detail.appendChild(actions);
        if (item.description) detail.appendChild(el('div', { class: 'sfb-cmp__description', text: item.description }));

        if (item.images.length) {
            detail.appendChild(el('h4', { class: 'sfb-cmp__subheading', text: t('images') + ' (' + item.images.length + ')' }));
            var sources = item.images.map(function (name) { return imageUrl(item, name); });
            var open = function (i) {
                return function (e) {
                    // Link bleibt als Rückfall (neuer Tab mit Cmd-/Strg-Klick), ein normaler Klick öffnet die Lightbox
                    if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
                    e.preventDefault();
                    lightbox(sources, i);
                };
            };
            // zwei Vorschaubilder, weitere als Kachel „+n“
            var teaser = item.images.slice(0, 2).map(function (name, i) {
                return el('a', { href: sources[i], class: 'sfb-cmp__image', onclick: open(i) }, [el('img', { src: sources[i], alt: name, loading: 'lazy' })]);
            });
            if (item.images.length > 2) {
                var more = item.images.length - 2;
                teaser.push(el('a', { href: sources[2], class: 'sfb-cmp__image sfb-cmp__image--more', 'aria-label': t('images_more').replace('[[+count]]', more), onclick: open(2) }, ['+' + more]));
            }
            detail.appendChild(el('div', { class: 'sfb-cmp__images' }, teaser));
        }

        detail.appendChild(el('h4', { class: 'sfb-cmp__subheading', text: t('context') }));
        detail.appendChild(el('table', { class: 'sfb-cmp__context' }, [el('tbody', {}, item.context.map(function (row) {
            return el('tr', {}, [el('th', { text: row[0] }), el('td', { text: row[1] })]);
        }))]));
        if (item.technical && item.technical.length) {
            // neue, eher technische Angaben: zugeklappt, damit die Ansicht übersichtlich bleibt
            detail.appendChild(el('details', { class: 'sfb-cmp__technical' }, [
                el('summary', { text: t('technical') + ' (' + item.technical.length + ')' }),
                el('table', { class: 'sfb-cmp__context' }, [el('tbody', {}, item.technical.map(function (row) {
                    return el('tr', {}, [el('th', { text: row[0] }), el('td', { class: 'sfb-cmp__pre', text: row[1] })]);
                }))])
            ]));
        }

        detail.appendChild(el('h4', { class: 'sfb-cmp__subheading', text: t('comments') }));
        var comments = el('ol', { class: 'sfb-cmp__comments' }, item.comments.map(function (c) {
            return el('li', { class: 'sfb-cmp__comment' + (c.origin === 'cli' ? ' sfb-cmp__comment--cli' : '') }, [
                el('div', { class: 'sfb-cmp__muted', text: c.author + ' · ' + date(c.createdon) }),
                el('div', { class: 'sfb-cmp__commentBody', text: c.body })
            ]);
        }));
        detail.appendChild(item.comments.length ? comments : el('p', { class: 'sfb-cmp__muted', text: t('no_comments') }));

        var textarea = el('textarea', { class: 'sfb-cmp__textarea', rows: '3', maxlength: '5000', placeholder: t('comment_placeholder'), 'aria-label': t('comment_placeholder') });
        var form = el('form', { class: 'sfb-cmp__commentForm' }, [
            textarea,
            el('button', { type: 'submit', class: 'sfb-cmp__button', text: t('comment_add') })
        ]);
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!textarea.value.trim()) { textarea.focus(); return; }
            act(item, 'comment', { body: textarea.value.trim() });
        });
        detail.appendChild(form);
    }

    loadList();
    if (cfg.openItem) loadItem(cfg.openItem);
    }
})();
