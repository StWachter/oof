<?php
/**
 * SiteFeedback – Kommandozeile, z. B. für Claude Code (/feedback-issues im lokalen Modus)
 *
 *   php core/components/sitefeedback/cli.php list [open|done|all]     Liste (id, Status, Titel)
 *   php core/components/sitefeedback/cli.php show <id>                 Eintrag als Markdown, Bilder als Dateipfade
 *   php core/components/sitefeedback/cli.php export [open|done|all]    alle Einträge als Markdown
 *   php core/components/sitefeedback/cli.php comment <id> <text>       Kommentar
 *   php core/components/sitefeedback/cli.php done <id> [text]          erledigt, optional mit Kommentar
 *   php core/components/sitefeedback/cli.php reopen <id>               wieder öffnen
 *
 * Kommentare erscheinen mit dem Autor aus SITEFEEDBACK_AUTHOR (Standard: CLI).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

define('MODX_CORE_PATH', dirname(__DIR__, 2) . '/');
define('MODX_CONFIG_KEY', 'config');
require_once MODX_CORE_PATH . 'vendor/autoload.php';

$modx = new \MODX\Revolution\modX();
$modx->initialize('mgr');
$service = new \SiteFeedback\Service($modx);

$command = $argv[1] ?? 'help';
$author = getenv('SITEFEEDBACK_AUTHOR') ?: 'CLI';

$item = static function () use ($argv, $service) {
    $item = $service->getItem((int) ($argv[2] ?? 0));
    if (!$item) {
        fwrite(STDERR, $service->lex('msg.not_found') . "\n");
        exit(1);
    }

    return $item;
};

switch ($command) {
    case 'list':
        foreach ($service->listItems($argv[2] ?? 'open')['items'] as $row) {
            echo '#' . $row['id'] . "\t" . $row['status'] . "\t" . $row['type'] . ($row['priority'] === 'high' ? ' !' : '')
                . "\t" . $row['createdon'] . "\t" . $row['title'] . "\n";
        }
        break;

    case 'show':
        echo $service->markdown($item(), true);
        break;

    case 'export':
        echo $service->exportMarkdown($argv[2] ?? 'open', true);
        break;

    case 'comment':
        $entry = $item();
        $text = trim((string) ($argv[3] ?? ''));
        if ($text === '') {
            fwrite(STDERR, $service->lex('msg.comment_invalid') . "\n");
            exit(1);
        }
        $service->addComment($entry, null, $text, $author);
        echo "ok\n";
        break;

    case 'done':
    case 'reopen':
        $entry = $item();
        $text = trim((string) ($argv[3] ?? ''));
        if ($text !== '') {
            $service->addComment($entry, null, $text, $author);
        }
        $service->setStatus($entry, $command === 'done' ? 'done' : 'open');
        echo "ok\n";
        break;

    default:
        echo "list [open|done|all] · show <id> · export [open|done|all] · comment <id> <text> · done <id> [text] · reopen <id>\n";
}
