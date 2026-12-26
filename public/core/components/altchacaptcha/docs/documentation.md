# altchaCaptcha

**Invisible spam protection for MODX 3 forms.** Uses [ALTCHA](https://altcha.org): instead of a puzzle, the visitor’s browser solves a small proof-of-work task in the background while the form is being filled in. Everything runs on your own server – no external service, no account, no cookies, no data sent to third parties.

## How it works

1. On the first click into a protected form, the browser loads the ALTCHA widget (about 40 kB gzipped, served from `assets/`) and fetches a signed challenge from `assets/components/altchacaptcha/challenge.php`.
2. The browser computes the solution in the background (usually under a second on a desktop, a few seconds on slow phones) while the visitor types.
3. On submit, the solution is sent in a hidden field (`altcha`). The server checks signature, solution and expiry, and accepts every challenge only once.

If the visitor submits before the check is done, the form waits and is sent automatically right after. A text only appears when the visitor has to wait or the check fails.

Bots that post forms without running JavaScript (the common case) are rejected. Bots driving a real browser can solve the task too, it only costs them computing time.

## Requirements

- MODX 3.0+, PHP 8.1+
- Visitors need JavaScript to submit a protected form.

Tested with MODX 3.1 and 3.2, PHP 8.3 and 8.5, FormIt 5.1 and 5.2, in Chrome, Firefox and Safari (WebKit).

## Quick start: FormIt

1. Install the package (*Extras → Installer → Upload a package*). The installer creates a random HMAC key (`altchacaptcha.hmac_key`); nothing else to set up.
2. Put the hook **first** in `&hooks` and the widget into the form:

```html
[[!FormIt? &hooks=`altchaCaptcha,email,redirect` &validate=`email:email:required` …]]

<form action="[[~[[*id]]]]" method="post">
    <input type="email" name="email" value="[[!+fi.email]]">
    [[altchaCaptchaWidget]]
    [[!+fi.error.altcha:notempty=`<p class="error">[[!+fi.error.altcha]]</p>`]]
    <button type="submit">Send</button>
</form>
```

FormIt validates the fields first, so the solution is only used once the form is otherwise valid.

## Own snippets (without FormIt)

The extra registers the service `altchacaptcha`:

```php
/** @var \AltchaCaptcha\Service $captcha */
$captcha = $modx->services->get('altchacaptcha');

// after checking your own fields, before saving or sending mails
$result = $captcha->verify($_POST['altcha'] ?? '', 'contact form');
if (!$result->ok) {
    $errors['altcha'] = $result->message; // reason: missing, invalid, expired, replay, too_fast
}
```

`$captcha->getWidget(['display' => 'standard'])` returns the widget markup, like the snippet. `$captcha->isEnabled()` is false while `altchacaptcha.hmac_key` is empty; then there is no widget and `verify()` accepts everything (with a warning in the error log).

## Forms loaded via AJAX

The widget is a web component: markup inserted later (dialogs, AJAX responses) works as soon as the script is on the page.

- Include the frontend script once on the page, e.g. in the template: `<script src="[[++assets_url]]components/altchacaptcha/js/altchacaptcha.js" defer></script>`, and use `[[altchaCaptchaWidget? &load=`none`]]` in the AJAX output (or leave the default `lazy` on pages where the snippet runs during the normal page render).
- The script catches the `submit` event (capture phase), waits for the check and then calls `form.requestSubmit()` – your own submit handler (jQuery, fetch …) runs as usual and finds the hidden field in `new FormData(form)`. Forms with browser validation (without `novalidate`) work too: while the check runs, the widget marks itself invalid; the script catches that on a real submit attempt (button or Enter) and sends the form afterwards. A `checkValidity()` call in your own code never sends the form.
- If your code sends the form without a `submit` event, wait for the check first: `if (await altchaCaptcha.verify(form)) { … }`.
- A solution is valid only once. If the server rejects the request and the form stays on the page, call `altchaCaptcha.reset(form)` (or replace the form markup).

JavaScript API: `altchaCaptcha.verify(form)` → `Promise<boolean>`, `altchaCaptcha.reset(form)`, `altchaCaptcha.state(form)` (`unverified`, `verifying`, `verified`, `expired`, `error`), `altchaCaptcha.load()`.

## Snippet altchaCaptchaWidget

| Property | Default | Description |
|---|---|---|
| `display` | setting | `invisible`, `standard`, `floating`, `bar`, `overlay` |
| `auto` | setting | `onfocus`, `onsubmit`, `onload`, `off` |
| `load` | setting | `lazy`, `eager`, `none` (see above) |
| `language` | `cultureKey` | widget language; the matching translation is loaded with the widget (about 70 languages included) |
| `workers`, `name`, `configuration` | setting | worker count, field name, widget options as JSON |
| `tpl` | `altchaCaptchaWidget` | chunk; copy it for own markup and classes |
| `msgWaiting`, `msgError` | lexicon | status texts for this form (e.g. other form of address or language) |
| any other | – | passed to the chunk as placeholder, unescaped (e.g. `&error` for a server error message in your own chunk) |

The chunk contains the widget and a status line (`[data-altcha-captcha-status]`, hidden unless needed). The extra ships no CSS: style the line in your project, e.g. `.altcha-captcha__status[data-state="error"]`.

For an own chunk keep the data attributes and `auto="off"` on `<altcha-widget>`: only the frontend script starts the check (setting in `data-altcha-auto`), otherwise two checks would run against each other.

## System settings

| Area | Key | Default | Description |
|---|---|---|---|
| 1 · Widget | `altchacaptcha.display` | `invisible` | display mode |
| | `altchacaptcha.auto` | `onfocus` | when the check starts |
| | `altchacaptcha.workers` | `2` | browser workers (2 was fastest in tests) |
| | `altchacaptcha.widget_config` | `{"hideLogo":true,"hideFooter":true}` | more [widget options](https://altcha.org/docs/integration/widget/) |
| | `altchacaptcha.load` | `lazy` | load the script on first focus, right away (`eager`) or not at all (`none`) |
| | `altchacaptcha.field` | `altcha` | name of the hidden field |
| 2 · Challenge | `altchacaptcha.hmac_key` | random | signs the challenges; empty = protection off |
| | `altchacaptcha.expires` | `1200` | validity in seconds (ALTCHA recommends 20–60 minutes) |
| | `altchacaptcha.cost` | `1000` | PBKDF2 iterations per attempt |
| | `altchacaptcha.counter` | `1000` | difficulty: max. attempts (each challenge between half and this value) |
| | `altchacaptcha.min_seconds` | `0` | reject forms sent faster after the first focus (0 = off; careful with autofill) |
| | `altchacaptcha.challenge_url` | empty | only if `assets/` is not inside the web root |

Texts (error messages, status line) are in the lexicon `altchacaptcha:default`, in English and German (without form of address). Change them per project under *Lexicon Management*.

The widget itself brings translations for about 70 languages (`assets/components/altchacaptcha/js/i18n/`). The script loads the one for the widget language: exact (`pt-br`), base language (`de-at` → `de`) or main variant (`fr` → `fr-fr`). In the default display `invisible` the widget shows no text; its translation only matters for the visible display modes.

## Privacy

The widget script, the challenges and the check all come from the own server. No requests to third parties; the extra sets no cookies (the challenge endpoint starts no session) and stores nothing in the browser. A consent entry in a cookie banner is therefore not needed for the extra.

## Build

```bash
cd core/components/altchacaptcha && composer install --no-dev   # ALTCHA PHP library (no further dependencies)
cd ../../.. && php _build/build.transport.php /path/to/a/local/modx3/public
```

The build checks that the version in `_build/config.json` matches `Service::VERSION` and that the language list in `altchacaptcha.js` matches the files in `js/i18n/`. It writes `core/components/altchacaptcha/docs/documentation.md` from this README (do not edit that file). The package readme `docs/readme.txt` is kept short and in plain text: the package manager shows it unescaped, HTML in it would be rendered (the build refuses tags).

Updating ALTCHA: `composer update` in `core/components/altchacaptcha`, and for the widget `npm pack altcha`, then copy `dist/main/altcha.min.js` to `assets/components/altchacaptcha/js/` and all files `dist/i18n/*.js` to `js/i18n/`, except `en.js` (English is built in) and the bundles `all.js`, `africa.js`, `americas.js`, `asia.js`, `europe.js`. Update the list `LANGUAGES` in `altchacaptcha.js`. Keep widget and PHP library in step (widget 3.x ↔ altcha-org/altcha 2.x).

## Tests

Both need a local MODX 3 installation with the package and FormIt installed.

```bash
php tests/cli.php /path/to/modx/public               # server: verification, replay, expiry, keys, widget, languages
php tests/pages.php /path/to/modx/public create      # test pages and AJAX endpoint (IDs in tests/.pages.json)
cd tests && npm install && npx playwright install chromium
node browser.js https://your-site.local [chromium|firefox|webkit]
cd .. && php tests/pages.php /path/to/modx/public remove
```

The browser tests cover FormIt, AJAX forms with an own submit handler, submitting during the check, field errors, bots without JavaScript, replayed solutions, an unreachable endpoint, language files and `load=eager`. Don't use them to measure times: under Playwright the widget starts much slower than in a normal browser.

## Third-party software

ALTCHA widget and PHP library © BAU Software s.r.o., MIT license (`assets/components/altchacaptcha/js/LICENSE-altcha.txt`, `core/components/altchacaptcha/vendor/altcha-org/altcha/LICENSE.txt`).

## License

altchaCaptcha is free software under the GNU General Public License, version 2 or later (`LICENSE`).
