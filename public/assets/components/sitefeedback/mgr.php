<?php
/**
 * SiteFeedback – Connector der Verwaltungsseite (sitefeedback_manage, eingeschränkt sitefeedback_team und sitefeedback_view)
 *
 * GET  action=list&status=open|done|all&source=frontend|manager&type=…
 * GET  action=get&id=…
 * GET  action=image&id=…&name=1.png          (Bild als Datei)
 * GET  action=markdown&id=…                  (Eintrag als Markdown)
 * GET  action=export&status=open|done|all     (Markdown-Datei, Token als Parameter)
 * POST action=status&id=…&status=open|done
 * POST action=comment&id=…&body=…
 * POST action=delete&id=…
 * POST action=bulk&ids=1,2,3&op=done|open|delete|markdown   (Mehrfachauswahl)
 * GET  action=access  /  POST action=access_set&group=…&level=none|view|team|manage   (Zugriff je Benutzergruppe, nur mit access_permissions)
 * Ohne sitefeedback_manage nur list, get, image und comment: mit sitefeedback_view für eigene Meldungen, mit
 * sitefeedback_team für alle außer Admin-Meldungen (gemeldet mit sitefeedback_manage).
 * Token: Header X-SiteFeedback-Token oder Parameter token (für Bilder) = Manager-Token des Benutzers.
 * Antwort: JSON {ok, message, …}
 */

header('Cache-Control: no-store');

function sfb_json(int $status, array $data): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

require_once dirname(__DIR__, 3) . '/config.core.php';
require_once MODX_CORE_PATH . 'vendor/autoload.php';

$modx = new \MODX\Revolution\modX();
$modx->initialize('mgr');
$service = new \SiteFeedback\Service($modx);

$user = $modx->user;
$token = $user ? (string) $user->getUserToken('mgr') : '';
$sent = (string) ($_SERVER['HTTP_X_SITEFEEDBACK_TOKEN'] ?? ($_GET['token'] ?? ''));
if (!$user || !$user->hasSessionContext('mgr') || $token === '' || !hash_equals($token, $sent)) {
    sfb_json(401, ['ok' => false, 'message' => $service->lex('msg.login')]);
}
if (!$service->canView($user)) {
    sfb_json(403, ['ok' => false, 'message' => $service->lex('msg.forbidden')]);
}

$action = (string) ($_REQUEST['action'] ?? '');
// Stufen „eigene Meldungen“ und „alle außer Admin“: nur lesen und kommentieren, nur sichtbare Meldungen
$manage = $service->canManage($user);
if (!$manage && !in_array($action, ['list', 'get', 'image', 'comment'], true)) {
    sfb_json(403, ['ok' => false, 'message' => $service->lex('msg.forbidden')]);
}
$isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';

if ($action === 'export') {
    $status = (string) ($_GET['status'] ?? 'open');
    header('Content-Type: text/markdown; charset=utf-8');
    header('Content-Disposition: attachment; filename="feedback-' . preg_replace('~[^a-z]~', '', $status) . '-' . date('Y-m-d') . '.md"');
    echo $service->exportMarkdown($status);
    exit;
}

// Zugriff je Benutzergruppe: nur wer in MODX Zugriffsrechte ändern darf
if ($action === 'access' || $action === 'access_set') {
    if (!$service->canEditAccess($user)) {
        sfb_json(403, ['ok' => false, 'message' => $service->lex('msg.forbidden')]);
    }
    if ($action === 'access_set') {
        if (!$isPost) {
            sfb_json(405, ['ok' => false, 'message' => $service->lex('msg.error')]);
        }
        try {
            $service->setGroupAccess((int) ($_POST['group'] ?? 0), (string) ($_POST['level'] ?? ''));
        } catch (\Throwable $e) {
            sfb_json(422, ['ok' => false, 'message' => $e->getMessage()]);
        }
    }
    sfb_json(200, ['ok' => true, 'groups' => $service->accessGroups()]);
}

// Mehrfachauswahl: ids=1,2,3 und op=done|open|delete|markdown
if ($action === 'bulk' && $isPost) {
    $op = (string) ($_POST['op'] ?? '');
    $markdown = '';
    $count = 0;
    foreach (array_unique(array_filter(array_map('intval', explode(',', (string) ($_POST['ids'] ?? ''))))) as $id) {
        $item = $service->getItem($id);
        if (!$item) {
            continue;
        }
        if ($op === 'done' || $op === 'open') {
            $service->setStatus($item, $op);
        } elseif ($op === 'delete') {
            $service->delete($item);
        } elseif ($op === 'markdown') {
            $markdown .= $service->markdown($item) . "\n";
        } else {
            sfb_json(400, ['ok' => false, 'message' => 'Unknown operation.']);
        }
        $count++;
    }
    sfb_json(200, ['ok' => true, 'count' => $count, 'markdown' => $markdown]);
}

if ($action === 'list') {
    $result = $service->listItems((string) ($_GET['status'] ?? 'all'), (string) ($_GET['source'] ?? ''), (string) ($_GET['type'] ?? ''), $service->scopeWhere($user), $manage);
    sfb_json(200, ['ok' => true] + $result);
}

$item = $service->getItem((int) ($_REQUEST['id'] ?? 0));
if (!$item || !$service->canSeeItem($user, $item)) {
    sfb_json(404, ['ok' => false, 'message' => $service->lex('msg.not_found')]);
}

switch ($action) {
    case 'get':
        sfb_json(200, ['ok' => true, 'item' => $service->itemData($item, $manage)]);
        break;

    case 'markdown':
        sfb_json(200, ['ok' => true, 'markdown' => $service->markdown($item)]);
        break;

    case 'image':
        $file = $service->imageFile($item, (string) ($_GET['name'] ?? ''));
        if (!$file) {
            sfb_json(404, ['ok' => false, 'message' => $service->lex('msg.not_found')]);
        }
        $types = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif'];
        header('Content-Type: ' . $types[pathinfo($file, PATHINFO_EXTENSION)]);
        header('Content-Length: ' . filesize($file));
        header('X-Content-Type-Options: nosniff');
        readfile($file);
        exit;

    case 'status':
        if (!$isPost) {
            break;
        }
        $service->setStatus($item, (string) ($_POST['status'] ?? ''));
        sfb_json(200, ['ok' => true, 'item' => $service->itemData($item, $manage)]);
        break;

    case 'comment':
        if (!$isPost) {
            break;
        }
        $body = trim((string) ($_POST['body'] ?? ''));
        if ($body === '' || mb_strlen($body) > 5000) {
            sfb_json(422, ['ok' => false, 'message' => $service->lex('msg.comment_invalid')]);
        }
        $service->addComment($item, $user, $body);
        sfb_json(200, ['ok' => true, 'item' => $service->itemData($item, $manage)]);
        break;

    case 'delete':
        if (!$isPost) {
            break;
        }
        $service->delete($item);
        sfb_json(200, ['ok' => true]);
        break;
}

sfb_json(400, ['ok' => false, 'message' => 'Unknown action.']);
