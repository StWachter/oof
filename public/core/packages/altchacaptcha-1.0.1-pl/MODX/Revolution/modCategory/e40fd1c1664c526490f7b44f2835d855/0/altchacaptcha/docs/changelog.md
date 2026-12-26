Changelog for altchaCaptcha

altchaCaptcha 1.0.1
---------------------------------
+ Widget translations for about 70 languages; the script loads the one for the widget language (before: German only), load=eager registers it in the head
+ English code comments, element descriptions and log messages
+ Tests in the repository (tests/cli.php, tests/browser.js)
+ Short plain-text package readme (docs/readme.txt): the package manager showed the README unescaped, with the HTML examples rendered as form fields
+ Full documentation in docs/documentation.md, written by the build from README.md
+ Build checks the language list and the package readme
+ Fixed: composer.json named the license "proprietary" instead of GPL
+ Fixed documentation: the check usually takes under a second on a desktop (not 1.5 s)

altchaCaptcha 1.0.0
---------------------------------
+ First release: invisible spam protection for MODX 3 forms with ALTCHA (widget 3.9.1, altcha-org/altcha 2.5.0), self-hosted
+ Service `altchacaptcha` for own snippets (verify, getWidget, getChallenge), FormIt hook `altchaCaptcha`, snippet and chunk `altchaCaptchaWidget`
+ Frontend script: loads ALTCHA on the first focus into a form, holds the submit until the check is done and sends the form afterwards, works with forms inserted via AJAX
+ Each challenge is accepted only once (signature cached until expiry), optional minimum time
+ HMAC key created on install
+ Widget: status texts per form (msgWaiting, msgError), further properties are passed to the chunk as placeholders
