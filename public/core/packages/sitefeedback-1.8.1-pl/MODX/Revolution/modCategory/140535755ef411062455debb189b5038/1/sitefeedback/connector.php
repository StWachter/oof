<?php
/**
 * SiteFeedback – Connector für den Feedback-Button
 *
 * POST multipart/form-data:
 *   title, description, type, priority (normal|high), source (frontend|manager), context (JSON),
 *   name (nur ohne Login), website (Honeypot, leer lassen), language (Sprache der Seite),
 *   images[] (Dateien), screenshot (data-URL, optional)
 * Header: X-Feedback-Token = CSRF-Token des Extras aus der Session.
 * Antwort: JSON {ok, id, message}
 *
 * @package sitefeedback
 * @subpackage connector
 */

const SFB_MAX_IMAGES = 4;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function sfb_respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Textfeld aus $_POST; Arrays und andere Typen gelten als leer. */
function sfb_post(string $key): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    sfb_respond(405, ['ok' => false, 'message' => 'POST only.']);
}

require_once dirname(__DIR__, 3) . '/config.core.php';
require_once MODX_CORE_PATH . 'vendor/autoload.php';

$modx = new \MODX\Revolution\modX();
$modx->initialize('web');
$service = new \SiteFeedback\Service($modx);
$service->setLanguage(sfb_post('language'));

// zu große Anfrage: PHP verwirft dann $_POST komplett
$postMax = strtolower(trim((string) ini_get('post_max_size')));
$units = ['k' => 1024, 'm' => 1048576, 'g' => 1073741824];
$postMaxBytes = isset($units[substr($postMax, -1)]) ? (int) $postMax * $units[substr($postMax, -1)] : (int) $postMax;
if ($postMaxBytes > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $postMaxBytes) {
    sfb_respond(413, ['ok' => false, 'message' => $service->lex('msg.too_large')]);
}

$user = $service->getManagerUser();
$token = $service->getCsrfToken();
if (!hash_equals($token, (string) ($_SERVER['HTTP_X_FEEDBACK_TOKEN'] ?? ''))) {
    if (!$user && !$service->anonymousSessionsEnabled()) {
        $modx->log(\MODX\Revolution\modX::LOG_LEVEL_ERROR, '[SiteFeedback] anonymous_sessions is off: visitors without login cannot send feedback.');
    }
    sfb_respond(403, ['ok' => false, 'message' => $service->lex('msg.session')]);
}

// dieselben Regeln wie für die Anzeige des Buttons (sitefeedback.visibility)
$source = sfb_post('source') === 'manager' ? 'manager' : 'frontend';
if ($source === 'manager' ? !$service->canUseManager($user) : !$service->canSeeFrontend($user)) {
    sfb_respond(403, ['ok' => false, 'message' => $service->lex($source === 'manager' ? 'msg.manager_admin_only' : 'msg.disabled')]);
}

// unsichtbares Feld gegen Spam-Bots: ausgefüllt = still verwerfen
if (trim(sfb_post('website')) !== '') {
    sfb_respond(200, ['ok' => true, 'id' => 0, 'message' => $service->lex('msg.thanks')]);
}

// Bremse: je Session eine Meldung alle 10 Sekunden; ohne Login zusätzlich je IP und pro Tag
$last = (int) ($_SESSION['sitefeedback.last'] ?? 0);
if ($last > time() - 10 || (!$user && $service->rateLimited())) {
    sfb_respond(429, ['ok' => false, 'message' => $service->lex('msg.wait')]);
}

$title = trim(strip_tags(sfb_post('title')));
$description = trim(sfb_post('description'));
if ($title === '' || mb_strlen($title) > 120) {
    sfb_respond(422, ['ok' => false, 'message' => $service->lex('msg.title_invalid')]);
}
if (mb_strlen($description) > 5000) {
    sfb_respond(422, ['ok' => false, 'message' => $service->lex('msg.description_too_long')]);
}

$context = json_decode(sfb_post('context') ?: '{}', true);
$context = is_array($context) ? $context : [];
// nur bekannte Felder übernehmen, alles als kurzer Text; Seiten-URL nur mit http(s)
$clean = [];
foreach (['url', 'pagetitle', 'template', 'contextKey', 'viewport', 'userAgent', 'breakpoint', 'language'] as $key) {
    if (isset($context[$key]) && is_scalar($context[$key])) {
        $clean[$key] = mb_substr(strip_tags((string) $context[$key]), 0, 300);
    }
}
if (isset($clean['url'])) {
    $clean['url'] = \SiteFeedback\Service::safeUrl($clean['url']);
}
if (isset($context['resourceId']) && is_scalar($context['resourceId'])) {
    $clean['resourceId'] = (int) $context['resourceId'];
}
if (isset($context['scroll']) && is_numeric($context['scroll'])) {
    $clean['scroll'] = max(0, (int) $context['scroll']);
}
if (isset($context['pixelRatio']) && is_numeric($context['pixelRatio'])) {
    $clean['pixelRatio'] = round(min(10, max(0, (float) $context['pixelRatio'])), 2);
}
if (in_array($context['orientation'] ?? '', ['portrait', 'landscape'], true)) {
    $clean['orientation'] = $context['orientation'];
}
if (isset($context['errors']) && is_array($context['errors'])) {
    foreach (array_slice($context['errors'], 0, 20) as $error) {
        if (is_scalar($error) && trim((string) $error) !== '') {
            $clean['errors'][] = mb_substr(strip_tags((string) $error), 0, 300);
        }
    }
}
if (isset($context['selection']) && is_array($context['selection'])) {
    foreach (['module', 'selector', 'text'] as $key) {
        if (isset($context['selection'][$key]) && is_scalar($context['selection'][$key])) {
            $clean['selection'][$key] = mb_substr(strip_tags((string) $context['selection'][$key]), 0, 300);
        }
    }
}

// Bilder: hochgeladene Dateien und ein automatischer Screenshot (data-URL)
$images = [];
$maxBytes = $service->maxImageBytes();
$allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif'];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$addImage = static function (string $bytes) use (&$images, $allowed, $finfo, $maxBytes): void {
    if ($bytes === '' || strlen($bytes) > $maxBytes || count($images) >= SFB_MAX_IMAGES) {
        return;
    }
    $mime = $finfo->buffer($bytes);
    if (isset($allowed[$mime])) {
        $images[] = ['bytes' => $bytes, 'ext' => $allowed[$mime]];
    }
};
$screenshot = sfb_post('screenshot');
if ($screenshot !== '' && preg_match('~^data:image/(png|jpeg);base64,~', $screenshot)) {
    $addImage((string) base64_decode(substr($screenshot, strpos($screenshot, ',') + 1), true));
}
if (!empty($_FILES['images']['tmp_name']) && is_array($_FILES['images']['tmp_name'])) {
    foreach ($_FILES['images']['tmp_name'] as $i => $tmp) {
        $error = $_FILES['images']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            sfb_respond(413, ['ok' => false, 'message' => $service->lex('msg.too_large')]);
        }
        if ($error === UPLOAD_ERR_OK && is_string($tmp) && is_uploaded_file($tmp)) {
            $addImage((string) file_get_contents($tmp));
        }
    }
}

try {
    $id = $service->submit($user, [
        'title' => $title,
        'description' => $description,
        'context' => $clean,
        'source' => $source,
        'type' => sfb_post('type'),
        'name' => $user ? '' : strip_tags(sfb_post('name')),
        'priority' => sfb_post('priority'),
    ], $images);
} catch (\Throwable $e) {
    // Details nur ins Fehlerprotokoll, nach außen eine allgemeine Meldung
    $modx->log(\MODX\Revolution\modX::LOG_LEVEL_ERROR, '[SiteFeedback] ' . $e->getMessage());
    sfb_respond(500, ['ok' => false, 'message' => $service->lex('msg.error')]);
}

$_SESSION['sitefeedback.last'] = time();
sfb_respond(200, ['ok' => true, 'id' => $id, 'message' => $service->lex('msg.thanks')]);
