<?php
/**
 * altchaCaptchaWidget – outputs the ALTCHA widget for a form (put it inside the <form>)
 *
 * [[altchaCaptchaWidget]]
 * [[altchaCaptchaWidget? &display=`standard` &tpl=`myAltchaChunk`]]
 *
 * Properties (empty = system setting altchacaptcha.*):
 * - display: invisible | standard | floating | bar | overlay
 * - auto: onfocus | onsubmit | onload | off
 * - workers, language (default: cultureKey), name (field name), configuration (JSON for the widget)
 * - load: lazy (script on the first focus into the form), eager (right away), none (the project includes
 *   assets/components/altchacaptcha/js/altchacaptcha.js itself, e.g. for forms loaded via AJAX)
 * - tpl: chunk (default altchaCaptchaWidget)
 * - msgWaiting, msgError: status texts instead of the lexicon (e.g. other form of address or language)
 * - all other properties are available in the chunk as placeholders (e.g. &error, &id for own markup)
 *
 * The output contains no challenge and may be cached. Without an HMAC key it outputs nothing.
 *
 * @var \MODX\Revolution\modX $modx
 * @var array $scriptProperties
 * @package altchacaptcha
 */

/** @var \AltchaCaptcha\Service $service */
$service = $modx->services->get('altchacaptcha');

return $service->getWidget($scriptProperties);
