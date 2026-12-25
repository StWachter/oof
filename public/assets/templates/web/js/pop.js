/*
 * Oh Ofi – Design „Pop“ (2026-12), ohne jQuery.
 * Menü mobil, Kopfzeile beim Scrollen, Scroll-Einblendungen (Rückfall ohne CSS-Scroll-Timeline),
 * Shop-Filter + Suche (Filter im #hash wie bisher, Scrollposition beim Zurückkommen),
 * Produktgalerie + Lightbox, Mengenauswahl, Zurück-Link.
 */
(function () {
    'use strict';

    var doc = document,
        root = doc.documentElement,
        reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function $(sel, ctx) { return (ctx || doc).querySelector(sel); }
    function $$(sel, ctx) { return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel)); }

    // ---------- Menü mobil ----------
    var menu = $('.js-menu'),
        menuOpeners = $$('.js-menu-open'),
        lastFocus = null;

    function setMenu(open) {
        if (!menu) return;
        menu.hidden = !open;
        root.classList.toggle('menu-open', open);
        menuOpeners.forEach(function (b) { b.setAttribute('aria-expanded', open ? 'true' : 'false'); });
        if (open) {
            lastFocus = doc.activeElement;
            var first = $('.js-menu-close', menu);
            if (first) first.focus();
        } else if (lastFocus) {
            lastFocus.focus();
        }
    }
    menuOpeners.forEach(function (b) { b.addEventListener('click', function () { setMenu(true); }); });
    $$('.js-menu-close').forEach(function (b) { b.addEventListener('click', function () { setMenu(false); }); });
    doc.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && menu && !menu.hidden) setMenu(false);
    });
    if (menu) {
        // Fokus im offenen Menü halten
        menu.addEventListener('keydown', function (e) {
            if (e.key !== 'Tab') return;
            var f = $$('a[href], button', menu);
            if (!f.length) return;
            if (e.shiftKey && doc.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
            else if (!e.shiftKey && doc.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
        });
    }

    // ---------- Kopfzeile: Linie nach dem ersten Scrollen ----------
    var head = $('.js-head');
    if (head) {
        var onScroll = function () { head.classList.toggle('is-scrolled', window.pageYOffset > 10); };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    // ---------- Scroll-Einblendungen ohne CSS-Scroll-Timeline ----------
    var hasTimeline = window.CSS && CSS.supports && CSS.supports('animation-timeline: view()');
    if (!hasTimeline) {
        var reveal = $$('.rv, .rv-pop, .rv-l, .rv-tilt, .rv-fly1, .rv-fly2, .rv-fly3, .rv-fly4');
        if (reduced || !('IntersectionObserver' in window)) {
            reveal.forEach(function (el) { el.classList.add('is-in'); });
        } else {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (en.isIntersecting) {
                        en.target.classList.add('is-in');
                        io.unobserve(en.target);
                    }
                });
            }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
            reveal.forEach(function (el) { io.observe(el); });
        }
    }

    // ---------- Shop: Filter + Suche ----------
    var shop = $('.js-shop');
    if (shop) {
        var items = $$('.js-shop-item', shop),
            chips = $$('.js-filter', shop),
            search = $('.js-search', shop),
            status = $('.js-shop-status', shop),
            empty = $('.js-shop-empty', shop),
            current = 'all',
            texts = {
                one: shop.getAttribute('data-text-one') || '1 Produkt',
                many: shop.getAttribute('data-text-many') || '%n Produkte'
            };

        var norm = function (s) {
            return (s || '').toLowerCase()
                .replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/ß/g, 'ss')
                .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                .replace(/[„“”"'’‚‘]/g, '');
        };
        items.forEach(function (li) { li._t = norm(li.getAttribute('data-title') + ' ' + li.getAttribute('data-cats')); });

        var apply = function (updateHash) {
            var q = norm(search ? search.value.trim() : ''),
                words = q ? q.split(/\s+/) : [],
                n = 0;
            items.forEach(function (li) {
                var cats = ' ' + li.getAttribute('data-cats') + ' ',
                    ok = (current === 'all' || cats.indexOf(' ' + current + ' ') >= 0) &&
                        words.every(function (w) { return li._t.indexOf(w) >= 0; });
                li.hidden = !ok;
                if (ok) n++;
            });
            chips.forEach(function (c) { c.setAttribute('aria-pressed', c.getAttribute('data-filter') === current ? 'true' : 'false'); });
            if (status) status.textContent = (n === 1 ? texts.one : texts.many.replace('%n', n));
            if (empty) empty.hidden = n > 0;
            if (updateHash) {
                // Filter im #hash merken (ohne neuen Verlaufseintrag), volle URL wegen <base href>
                var url = location.pathname + location.search;
                history.replaceState(null, '', current === 'all' ? url : url + '#' + current);
            }
        };

        chips.forEach(function (c) {
            c.addEventListener('click', function () { current = c.getAttribute('data-filter'); apply(true); });
        });
        if (search) {
            search.addEventListener('input', function () { apply(false); });
            search.addEventListener('search', function () { apply(false); });
        }
        $$('.js-shop-reset', shop).forEach(function (b) {
            b.addEventListener('click', function () {
                current = 'all';
                if (search) search.value = '';
                apply(true);
                if (search) search.focus();
            });
        });

        var fromHash = function () {
            var hash = location.hash.replace(/^#/, '');
            if (hash && chips.some(function (c) { return c.getAttribute('data-filter') === hash; })) { current = hash; return true; }
            return false;
        };
        fromHash();
        apply(false);
        // Links mit #Kategorie auf derselben Seite (z. B. aus dem Menü)
        window.addEventListener('hashchange', function () { if (fromHash()) apply(false); });

        // Scrollposition beim Zurückkommen von einem Produkt wiederherstellen
        var scrollKey = 'shopScroll:' + location.pathname,
            nav = window.performance && performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
        if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
        try {
            var saved = sessionStorage.getItem(scrollKey);
            if (saved && nav && nav.type === 'back_forward') window.scrollTo(0, parseInt(saved, 10));
        } catch (e) {}
        window.addEventListener('pagehide', function () {
            try { sessionStorage.setItem(scrollKey, window.pageYOffset); } catch (e) {}
        });
    }

    // ---------- Zurück-Link: im Verlauf zurück, wenn man von dort kam (Filter + Position bleiben) ----------
    $$('.js-back').forEach(function (a) {
        a.addEventListener('click', function (e) {
            try {
                var ref = new URL(doc.referrer), target = new URL(a.href);
                if (ref.origin === target.origin && ref.pathname === target.pathname && history.length > 1) {
                    e.preventDefault();
                    history.back();
                }
            } catch (err) {}
        });
    });

    // ---------- Lightbox (Produktbilder, Projektgalerien) ----------
    var box = $('.js-lightbox'),
        boxImg = box ? $('img', box) : null,
        boxList = [],
        boxIdx = 0,
        boxOnStep = null;

    var boxShow = function (i) {
        if (!boxList.length) return;
        boxIdx = (i + boxList.length) % boxList.length;
        boxImg.src = boxList[boxIdx].src;
        boxImg.alt = boxList[boxIdx].alt || '';
        if (boxOnStep) boxOnStep(boxIdx);
    };
    var boxOpen = function (list, i, onStep) {
        if (!box || typeof box.showModal !== 'function') return false;
        boxList = list;
        boxOnStep = onStep || null;
        $$('.js-lightbox-prev, .js-lightbox-next', box).forEach(function (b) { b.hidden = list.length < 2; });
        boxShow(i);
        box.showModal();
        return true;
    };
    if (box) {
        $$('.js-lightbox-close', box).forEach(function (b) { b.addEventListener('click', function () { box.close(); }); });
        box.addEventListener('click', function (e) { if (e.target === box) box.close(); });
        $$('.js-lightbox-prev', box).forEach(function (b) { b.addEventListener('click', function () { boxShow(boxIdx - 1); }); });
        $$('.js-lightbox-next', box).forEach(function (b) { b.addEventListener('click', function () { boxShow(boxIdx + 1); }); });
        box.addEventListener('keydown', function (e) {
            if (boxList.length < 2) return;
            if (e.key === 'ArrowLeft') boxShow(boxIdx - 1);
            if (e.key === 'ArrowRight') boxShow(boxIdx + 1);
        });
    }

    // Produktgalerie: Vorschaubilder wechseln das Hauptbild, Klick aufs Hauptbild öffnet die Lightbox
    var gallery = $('.js-gallery');
    if (gallery) {
        var mainImg = $('.js-gallery-main img', gallery),
            mainBtn = $('.js-gallery-main', gallery),
            mainSource = $('.js-gallery-main source', gallery),
            thumbs = $$('.js-thumb', gallery),
            idx = 0;

        var show = function (i) {
            var t = thumbs[i];
            if (!t) return;
            idx = i;
            if (mainSource) mainSource.removeAttribute('srcset');
            mainImg.src = t.getAttribute('data-src');
            mainImg.alt = t.getAttribute('data-alt') || mainImg.alt;
            thumbs.forEach(function (x, j) { x.setAttribute('aria-pressed', j === i ? 'true' : 'false'); });
        };
        thumbs.forEach(function (t, i) { t.addEventListener('click', function () { show(i); }); });

        if (mainBtn) {
            mainBtn.addEventListener('click', function () {
                var list = thumbs.length
                    ? thumbs.map(function (t) { return { src: t.getAttribute('data-large'), alt: t.getAttribute('data-alt') }; })
                    : [{ src: mainBtn.getAttribute('data-large'), alt: mainImg.alt }];
                boxOpen(list, thumbs.length ? idx : 0, thumbs.length ? show : null);
            });
        }
    }

    // Projektgalerien aus ContentBlocks (Links mit data-fancybox, gruppiert nach dessen Wert)
    $$('.js-cb a[data-fancybox]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            var group = a.getAttribute('data-fancybox'),
                links = $$('.js-cb a[data-fancybox]').filter(function (x) { return x.getAttribute('data-fancybox') === group; }),
                list = links.map(function (x) {
                    var img = $('img', x);
                    return { src: x.getAttribute('href'), alt: x.getAttribute('data-caption') || (img ? img.alt : '') };
                });
            if (boxOpen(list, links.indexOf(a))) e.preventDefault();
        });
    });

    // ---------- Menge ----------
    $$('.js-qty').forEach(function (wrap) {
        var input = $('input', wrap);
        $$('[data-step]', wrap).forEach(function (b) {
            b.addEventListener('click', function () {
                var v = parseInt(input.value, 10) || 1;
                input.value = Math.max(1, Math.min(99, v + parseInt(b.getAttribute('data-step'), 10)));
            });
        });
    });

    // ---------- Cookie-Einstellungen (ConsentFriend/Klaro) ----------
    $$('.js-cookies').forEach(function (b) {
        b.addEventListener('click', function () {
            if (window.klaro && typeof window.klaro.show === 'function') window.klaro.show();
        });
    });
})();
