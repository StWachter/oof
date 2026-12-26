<?php
/**
 * altchaCaptcha – system settings (English)
 *
 * @package altchacaptcha
 */

$_lang['area_altchacaptcha_1_widget'] = '1 · Widget';
$_lang['area_altchacaptcha_2_challenge'] = '2 · Challenge and verification';

$_lang['setting_altchacaptcha.display'] = 'Display';
$_lang['setting_altchacaptcha.display_desc'] = 'invisible = nothing visible (default), standard = “I’m not a robot” box that checks itself, floating = briefly at the submit button, bar or overlay. Per form via &display in the snippet altchaCaptchaWidget.';
$_lang['setting_altchacaptcha.auto'] = 'Start of the check';
$_lang['setting_altchacaptcha.auto_desc'] = 'onfocus = on the first click into the form (default, runs while the form is filled in), onsubmit = only on submit (waiting time), onload = right when the page loads, off = only on submit.';
$_lang['setting_altchacaptcha.workers'] = 'Workers';
$_lang['setting_altchacaptcha.workers_desc'] = 'Number of parallel background workers in the browser. 2 was fastest in tests, more slow down the start.';
$_lang['setting_altchacaptcha.widget_config'] = 'Widget configuration (JSON)';
$_lang['setting_altchacaptcha.widget_config_desc'] = 'More options of the ALTCHA widget as JSON, e.g. {"hideLogo":true,"hideFooter":true}. See altcha.org/docs/integration/widget/.';
$_lang['setting_altchacaptcha.load'] = 'Load script';
$_lang['setting_altchacaptcha.load_desc'] = 'lazy = load ALTCHA on the first focus into the form (default), eager = right away in the page head, none = the project includes assets/components/altchacaptcha/js/altchacaptcha.js itself (e.g. for forms loaded via AJAX).';
$_lang['setting_altchacaptcha.field'] = 'Field name';
$_lang['setting_altchacaptcha.field_desc'] = 'Name of the hidden field with the solution (default altcha).';

$_lang['setting_altchacaptcha.hmac_key'] = 'HMAC key';
$_lang['setting_altchacaptcha.hmac_key_desc'] = 'Secret key to sign the challenges. Created randomly on install; do not share it or put it into Git. Empty = protection off (no widget, forms without check). A new key only invalidates challenges currently open.';
$_lang['setting_altchacaptcha.expires'] = 'Validity (seconds)';
$_lang['setting_altchacaptcha.expires_desc'] = 'How long a challenge is valid after the first focus into the form. ALTCHA recommends 20 to 60 minutes (default 1200).';
$_lang['setting_altchacaptcha.cost'] = 'Cost per attempt';
$_lang['setting_altchacaptcha.cost_desc'] = 'PBKDF2 iterations per attempt (default 1000). Hardly affects the time in tests.';
$_lang['setting_altchacaptcha.counter'] = 'Difficulty';
$_lang['setting_altchacaptcha.counter_desc'] = 'Maximum number of attempts the browser has to compute; each challenge lies randomly between half of it and this value (default 1000 = usually under a second on desktop).';
$_lang['setting_altchacaptcha.min_seconds'] = 'Minimum time (seconds)';
$_lang['setting_altchacaptcha.min_seconds_desc'] = 'Rejects forms sent faster after the first focus. 0 = off (default). Careful: with autofill, humans are fast too.';
$_lang['setting_altchacaptcha.challenge_url'] = 'Challenge URL';
$_lang['setting_altchacaptcha.challenge_url_desc'] = 'Empty = assets/components/altchacaptcha/challenge.php. Only needed if the assets folder is not inside the web root.';
