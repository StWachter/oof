/**
 * altchaCaptcha – frontend
 *
 * Connects the ALTCHA widget (<altcha-widget>, file altcha.min.js) with any form:
 * - loads altcha.min.js (and the translation for the widget language) on the first focus into a
 *   form with a widget, or right away for auto="onload", and starts the check in the background
 * - holds the submit while the check runs and sends the form afterwards
 *   (requestSubmit: own submit handlers, e.g. AJAX, run as usual)
 * - only shows a text when the visitor has to wait or the check fails
 *   (element [data-altcha-captcha-status], texts from data-msg-waiting/data-msg-error)
 * - also works for forms inserted later via AJAX
 *
 * The markup comes from the snippet altchaCaptchaWidget. The widget is set to auto="off"; this
 * script decides when to check, using data-altcha-auto (onfocus, onsubmit, onload, off).
 * For own code:
 * altchaCaptcha.verify(form) → Promise<boolean>, altchaCaptcha.reset(form), altchaCaptcha.state(form)
 */
(function () {
    "use strict";

    if (window.altchaCaptcha) return;

    // Translations shipped in js/i18n/ (English is built into altcha.min.js).
    // Keep this list in step with the files there: the build script checks it.
    var LANGUAGES = "af am ar az be bg bn bs ca cs da de el es-419 es-es et eu fa fi fr-ca fr-fr ga he hi hr hu hy id is it ja ka kk ko lb lt lv me mk mr mt nb nl pl pt-br pt-pt ro ru sk sl sq sr sv sw ta te th tk tr uk ur uz vi yo zh-cn zh-hk zh-tw".split(" ");

    // Base path and version parameter (?v=…) from the own URL
    var src = document.currentScript ? document.currentScript.src : "",
        query = src.indexOf("?") !== -1 ? src.slice(src.indexOf("?")) : "",
        base = src.split("?")[0].replace(/[^/]*$/, ""),
        loading = null,
        languages = {},
        states = new WeakMap(),
        pending = new WeakMap(),
        waiters = new WeakMap(),
        running = new WeakMap(),
        active = new WeakSet(),
        submitters = new WeakMap(),
        intents = new WeakMap();

    function loadModule(src) {
        return new Promise(function (resolve, reject) {
            var el = document.createElement("script");
            el.type = "module";
            el.src = base + src + query;
            el.onload = resolve;
            el.onerror = function () {
                reject(new Error("altchaCaptcha: could not load " + src));
            };
            document.head.appendChild(el);
        });
    }

    // Translation file for a language: exact (pt-br), base language (de-at → de),
    // main variant (fr → fr-fr) or the first variant (zh → zh-cn); null for English and unknown ones
    function languageFile(language) {
        var lang = String(language || "").toLowerCase().replace(/_/g, "-"),
            base = lang.split("-")[0],
            candidates = [lang, base, base + "-" + base],
            i;

        if (!lang || base === "en") return null;
        for (i = 0; i < candidates.length; i++) {
            if (LANGUAGES.indexOf(candidates[i]) !== -1) return candidates[i];
        }
        for (i = 0; i < LANGUAGES.length; i++) {
            if (LANGUAGES[i].split("-")[0] === base) return LANGUAGES[i];
        }
        return null;
    }

    // Load the translations of all widgets on the page, each file once (a missing one is skipped)
    function loadLanguages() {
        var files = [];

        document.querySelectorAll("[data-altcha-captcha] altcha-widget").forEach(function (widget) {
            var file = languageFile(widget.getAttribute("language") || document.documentElement.lang);

            if (file && !languages[file]) {
                languages[file] = loadModule("i18n/" + file + ".js").catch(function () {});
                files.push(languages[file]);
            }
        });
        return Promise.all(files);
    }

    // Load altcha.min.js once, then the translations (also for forms inserted later)
    function load() {
        if (!loading) {
            loading = (window.customElements && customElements.get("altcha-widget") ? Promise.resolve() : loadModule("altcha.min.js"))
                .catch(function (err) {
                    loading = null;
                    throw err;
                });
        }
        return loading.then(loadLanguages).then(function () {
            return customElements.whenDefined("altcha-widget");
        });
    }

    function boxOf(form) {
        return form ? form.querySelector("[data-altcha-captcha]") : null;
    }

    function widgetOf(form) {
        var box = boxOf(form);
        return box ? box.querySelector("altcha-widget") : null;
    }

    function autoOf(widget) {
        return widget.getAttribute("data-altcha-auto") || widget.getAttribute("auto") || "onfocus";
    }

    function stateOf(widget) {
        if (!widget) return null;
        if (typeof widget.getState === "function") {
            try {
                return widget.getState();
            } catch (e) { /* not ready yet */ }
        }
        return states.get(widget) || "unverified";
    }

    // Widget loaded and its methods available
    function ready(widget) {
        return load().then(function () {
            return new Promise(function (resolve) {
                var tries = 0;
                (function check() {
                    if (typeof widget.verify === "function" && typeof widget.getState === "function") {
                        // Only this script starts the check (otherwise two checks run against each other)
                        if (widget.getAttribute("auto") !== "off" && typeof widget.configure === "function") {
                            widget.configure({ auto: "off" });
                        }
                        resolve(widget);
                    } else if (++tries > 100) {
                        resolve(widget);
                    } else {
                        setTimeout(check, 50);
                    }
                })();
            });
        });
    }

    function status(form, type) {
        var box = boxOf(form),
            el = box ? box.querySelector("[data-altcha-captcha-status]") : null;

        if (!el) return;
        if (!type) {
            el.hidden = true;
            el.textContent = "";
            el.removeAttribute("data-state");
            el.removeAttribute("role");
            return;
        }
        el.textContent = box.getAttribute(type === "error" ? "data-msg-error" : "data-msg-waiting") || "";
        el.setAttribute("data-state", type);
        if (type === "error") {
            el.setAttribute("role", "alert");
        } else {
            el.removeAttribute("role");
        }
        el.hidden = false;
    }

    // Start the check if needed; a failed or expired challenge starts again.
    // Never two checks at once: start in progress (running) and check in progress (active).
    function start(widget) {
        if (running.has(widget)) return running.get(widget);
        var promise = ready(widget).then(function () {
            var state = stateOf(widget);

            running.delete(widget);
            if (state === "verified" || state === "verifying" || active.has(widget)) return;
            if ((state === "error" || state === "expired") && typeof widget.reset === "function") {
                widget.reset();
            }
            if (typeof widget.verify === "function") {
                active.add(widget);
                widget.verify();
            }
        }, function (err) {
            running.delete(widget);
            throw err;
        });

        running.set(widget, promise);
        return promise;
    }

    // Promise<boolean>: true once solved, false on error
    function verify(form) {
        var widget = widgetOf(form);

        if (!widget) return Promise.resolve(true);
        if (stateOf(widget) === "verified") return Promise.resolve(true);
        return new Promise(function (resolve) {
            var list = waiters.get(widget) || [];

            list.push(resolve);
            waiters.set(widget, list);
            start(widget).catch(function () {
                settle(widget, false);
            });
        });
    }

    function settle(widget, ok) {
        var list = waiters.get(widget) || [];

        waiters.delete(widget);
        list.forEach(function (resolve) {
            resolve(ok);
        });
    }

    function resubmit(form, submitter) {
        if (typeof form.requestSubmit === "function") {
            form.requestSubmit(submitter && submitter.form === form ? submitter : undefined);
        } else if (submitter) {
            submitter.click();
        } else {
            form.submit();
        }
    }

    // Widget states (statechange reaches document in the capture phase)
    document.addEventListener("statechange", function (ev) {
        var widget = ev.target,
            form,
            state;

        if (!widget || widget.tagName !== "ALTCHA-WIDGET") return;
        state = ev.detail && ev.detail.state;
        states.set(widget, state);
        if (state !== "verifying") active.delete(widget);
        form = widget.closest("form");

        if (state === "verified") {
            settle(widget, true);
            if (form) status(form, null);
            if (form && pending.has(form)) {
                var submitter = pending.get(form);

                pending.delete(form);
                resubmit(form, submitter);
            }
        } else if (state === "error") {
            settle(widget, false);
            if (form && pending.has(form)) {
                pending.delete(form);
                status(form, "error");
            }
        } else if (state === "expired") {
            // Fetch a new challenge in the background, without a text
            start(widget).catch(function () {});
        }
    }, true);

    // First focus into the form: load the script and check in the background
    document.addEventListener("focusin", function (ev) {
        var form = ev.target && ev.target.closest ? ev.target.closest("form") : null,
            widget = widgetOf(form),
            auto;

        if (!widget) return;
        auto = autoOf(widget);
        if (auto === "onfocus" || auto === "onload") {
            start(widget).catch(function () {});
        } else {
            load().catch(function () {});
        }
    }, true);

    // Submit: hold it without a solution, check, then send the form
    document.addEventListener("submit", function (ev) {
        var form = ev.target,
            widget = widgetOf(form);

        if (!widget || stateOf(widget) === "verified") return;

        ev.preventDefault();
        ev.stopImmediatePropagation();
        pending.set(form, ev.submitter || submitters.get(form) || null);
        status(form, "waiting");
        start(widget).catch(function () {
            pending.delete(form);
            status(form, "error");
        });
    }, true);

    // Intent to submit: click on a submit button (remembered for requestSubmit) or Enter in a field.
    // Only then an invalid event of the widget counts as a submit attempt.
    document.addEventListener("click", function (ev) {
        var btn = ev.target && ev.target.closest ? ev.target.closest('button, input[type="submit"], input[type="image"]') : null;

        if (btn && btn.form && (btn.type === "submit" || btn.type === "image")) {
            submitters.set(btn.form, btn);
            intents.set(btn.form, Date.now());
        }
    }, true);
    document.addEventListener("keydown", function (ev) {
        var el = ev.target;

        if (ev.key === "Enter" && el && el.form && el.tagName === "INPUT") intents.set(el.form, Date.now());
    }, true);

    // Submit while the check runs: the widget reports its hidden checkbox as invalid and the
    // browser stops the form without a submit event (forms without novalidate).
    // Then wait without a browser message and send the form afterwards – only after a real submit
    // attempt (not on checkValidity() from project code) and if all other fields are valid.
    document.addEventListener("invalid", function (ev) {
        var widget = ev.target && ev.target.closest ? ev.target.closest("altcha-widget") : null,
            form = widget ? widget.closest("form") || ev.target.form : null,
            intended,
            othersValid;

        if (!form) return;
        ev.preventDefault();
        intended = Date.now() - (intents.get(form) || 0) < 1000;
        othersValid = Array.prototype.every.call(form.elements, function (el) {
            return widget.contains(el) || !el.willValidate || el.validity.valid;
        });
        if (intended && othersValid && !pending.has(form)) {
            pending.set(form, submitters.get(form) || null);
            status(form, "waiting");
        }
        start(widget).catch(function () {
            if (pending.has(form)) {
                pending.delete(form);
                status(form, "error");
            }
        });
    }, true);

    // auto="onload": check right away
    function initOnload() {
        document.querySelectorAll("[data-altcha-captcha] altcha-widget").forEach(function (widget) {
            if (autoOf(widget) !== "onload") return;
            start(widget).catch(function () {});
        });
    }
    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initOnload);
    } else {
        initOnload();
    }

    window.altchaCaptcha = {
        load: load,
        verify: verify,
        reset: function (form) {
            var widget = widgetOf(form);

            if (form) {
                pending.delete(form);
                status(form, null);
            }
            if (widget && typeof widget.reset === "function") widget.reset();
        },
        state: function (form) {
            return stateOf(widgetOf(form));
        }
    };
})();
