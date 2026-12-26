<?php
/**
 * altchaCaptcha – FormIt hook: verifies the ALTCHA solution of the form
 *
 * [[!FormIt? &hooks=`altchaCaptcha,email,redirect` …]]
 * In the form: [[altchaCaptchaWidget]], error message: [[!+fi.error.altcha]]
 *
 * Put the hook first in the hook list: FormIt validates the fields before (&validate),
 * so the solution is only used once the form is otherwise valid.
 *
 * Properties (optional):
 * - altchaCaptchaField: name of the field with the solution (default: setting altchacaptcha.field)
 * - altchaCaptchaErrorKey: key of the error message (default: altcha → fi.error.altcha)
 *
 * Own snippets without FormIt call the service directly:
 * $result = $modx->services->get('altchacaptcha')->verify($_POST['altcha'] ?? '');
 *
 * @var \MODX\Revolution\modX $modx
 * @var \Sterc\FormIt\Hook $hook
 * @var array $scriptProperties
 * @package altchacaptcha
 */

/** @var \AltchaCaptcha\Service $service */
$service = $modx->services->get('altchacaptcha');
$field = $modx->getOption('altchaCaptchaField', $scriptProperties, $service->getOption('field'), true);
$errorKey = $modx->getOption('altchaCaptchaErrorKey', $scriptProperties, 'altcha', true);

$value = $hook->getValue($field);
if ($value === null || $value === '') {
    $value = $_POST[$field] ?? '';
}
$source = 'FormIt' . ($modx->resource ? ' (resource ' . $modx->resource->get('id') . ')' : '');
$result = $service->verify(is_string($value) ? $value : '', $source);

if ($result->ok) {
    return true;
}
$hook->addError($errorKey, $result->message);

return false;
