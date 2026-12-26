<?php
/**
 * altchaCaptcha – loaded by MODX on startup for the namespace.
 *
 * Registers the classes (own ones and the bundled ALTCHA library) and the service
 * `altchacaptcha`: $modx->services->get('altchacaptcha')
 *
 * @var \MODX\Revolution\modX $modx
 * @var array $namespace
 */

\MODX\Revolution\modX::getLoader()->addPsr4('AltchaCaptcha\\', $namespace['path'] . 'src/');
\MODX\Revolution\modX::getLoader()->addPsr4('AltchaOrg\\Altcha\\', $namespace['path'] . 'vendor/altcha-org/altcha/src/');

if (!$modx->services->has('altchacaptcha')) {
    $modx->services->add('altchacaptcha', function () use ($modx) {
        return new \AltchaCaptcha\Service($modx);
    });
}
