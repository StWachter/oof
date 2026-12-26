altchaCaptcha – invisible spam protection for MODX 3 forms

Uses ALTCHA (altcha.org): instead of a puzzle, the visitor's browser solves a small proof-of-work task in the background while the form is filled in. Everything runs on your own server: no external service, no account, no cookies, no data sent to third parties.

Requirements: MODX 3.0+, PHP 8.1+. Visitors need JavaScript to submit a protected form.

Quick start with FormIt: the installer creates a random HMAC key (system setting altchacaptcha.hmac_key), nothing else to set up. Put the hook first in &hooks, the widget inside the form and the error placeholder next to it:

    [[!FormIt? &hooks=`altchaCaptcha,email,redirect` ...]]
    [[altchaCaptchaWidget]]
    [[!+fi.error.altcha]]

Own snippets (service altchacaptcha), forms loaded via AJAX, all properties and system settings: see core/components/altchacaptcha/docs/documentation.md.

License: GPL v2 or later. ALTCHA widget and PHP library: BAU Software s.r.o., MIT license.
