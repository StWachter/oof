<?php
/**
 * altchaCaptcha – returns a freshly signed challenge to the widget (JSON)
 *
 * Fetched by the widget via GET (attribute challenge). Nothing is stored, no session.
 * If the web root is not three levels above this file (custom assets path), create an own copy
 * and enter its URL in altchacaptcha.challenge_url.
 *
 * @package altchacaptcha
 */

use MODX\Revolution\modX;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Robots-Tag: noindex');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'method not allowed']);
    exit;
}

require_once dirname(__DIR__, 3) . '/config.core.php';
require_once MODX_CORE_PATH . 'vendor/autoload.php';

$modx = new modX();
// without a new session: the request sets no cookie
$modx->initialize('web', ['anonymous_sessions' => false]);

/** @var \AltchaCaptcha\Service|null $service */
$service = $modx->services->has('altchacaptcha') ? $modx->services->get('altchacaptcha') : null;
if (!$service || !$service->isEnabled()) {
    http_response_code(503);
    echo json_encode(['error' => 'not configured']);
    exit;
}

echo json_encode($service->getChallenge());
