<?php
/**
 * Bilder an eine ContentBlocks-Galerie (Feld 5 „Bilder“, Repeater) anhängen und die Seite neu erzeugen.
 *
 *   php tools/cb-bilder.php <ids> <bild-in-galerie> <bild1,bild2,…> [--apply]
 *   z. B. php tools/cb-bilder.php 501,505 img-8969.JPG img-5329.jpg,img-5330.jpg --apply
 *
 * <bild-in-galerie> bestimmt die Galerie (Dateiname eines Bildes, das schon darin steht). Neue Bilder liegen in
 * assets/uploads/bilder/portfolio/, ihr Zuschnitt (1200 px breit, ganzes Bild) als
 * assets/uploads/crops/standard.<md5-8>.<name mit _>.jpg – so legt ContentBlocks ihn auch an.
 * Idempotent: Bilder, die schon in der Galerie stehen, werden übersprungen. Vorher DB-Dump nach _backup/.
 */
if (PHP_SAPI !== 'cli') exit(1);
$apply = in_array('--apply', $argv, true);
$args = array_values(array_filter(array_slice($argv, 1), function ($a) { return $a !== '--apply'; }));
[$ids, $anker, $bilder] = array_pad($args, 3, '');
if ($ids === '' || $anker === '' || $bilder === '') { echo "Aufruf siehe Kopf der Datei\n"; exit(1); }
$root = dirname(__DIR__);
define('MODX_API_MODE', true);
chdir($root . '/public');
require $root . '/public/index.php';
$modx->initialize('mgr');
$modx->setLogTarget('ECHO');
$modx->setLogLevel(modX::LOG_LEVEL_ERROR);
$cb = $modx->getService('contentblocks', 'ContentBlocks', $modx->getOption('core_path') . 'components/contentblocks/model/contentblocks/');
if (!$cb) { echo "Abbruch: ContentBlocks fehlt\n"; exit(1); }
$cb->loadInputs();

// Zeilen für die neuen Bilder
$zeilen = [];
foreach (explode(',', $bilder) as $name) {
    $rel = 'assets/uploads/bilder/portfolio/' . $name;
    $datei = $root . '/public/' . $rel;
    if (!is_file($datei)) { echo "Abbruch: $rel fehlt\n"; exit(1); }
    [$w, $h] = getimagesize($datei);
    $crop = 'assets/uploads/crops/standard.' . substr(md5_file($datei), 0, 8) . '.' . str_replace('-', '_', pathinfo($name, PATHINFO_FILENAME)) . '.jpg';
    if (!is_file($root . '/public/' . $crop)) { echo "Abbruch: Zuschnitt $crop fehlt\n"; exit(1); }
    $zeilen[$name] = [
        'image' => ['url' => $rel, 'size' => (string)filesize($datei), 'width' => (string)$w, 'height' => (string)$h,
            'extension' => strtolower(pathinfo($name, PATHINFO_EXTENSION)), 'source' => '2',
            'crops' => ['standard' => ['height' => $h, 'rotate' => 0, 'width' => $w, 'x' => 0, 'y' => 0,
                'targetWidth' => 1200, 'targetHeight' => (int)round(1200 * $h / $w), 'url' => '/' . $crop]],
            'fieldId' => 'contentblocks-field-5'],
        'caption' => ['value' => '', 'fieldId' => 'contentblocks-field-6'],
    ];
}

foreach (array_map('intval', explode(',', $ids)) as $id) {
    $res = $modx->getObject('modResource', $id);
    if (!$res || !$res->getProperty('_isContentBlocks', 'contentblocks')) { echo "$id: keine ContentBlocks-Seite\n"; continue; }
    $daten = json_decode((string)$res->getProperty('content', 'contentblocks'), true);
    $treffer = false; $neu = [];
    foreach ($daten as &$layout) {
        foreach ($layout['content'] as &$spalte) {
            foreach ($spalte as &$feld) {
                if ((int)($feld['field'] ?? 0) !== 5 || empty($feld['rows'])) continue;
                $urls = array_map(function ($r) { return basename($r['image']['url'] ?? ''); }, $feld['rows']);
                if (!in_array($anker, $urls, true)) continue;
                $treffer = true;
                foreach ($zeilen as $name => $zeile) {
                    if (in_array($name, $urls, true)) { echo "$id: $name schon in der Galerie\n"; continue; }
                    $feld['rows'][] = $zeile; $neu[] = $name;
                }
            }
            unset($feld);
        }
        unset($spalte);
    }
    unset($layout);
    if (!$treffer) { echo "$id: keine Galerie mit $anker\n"; continue; }
    echo ($apply ? '' : '[Trockenlauf] ') . "$id {$res->context_key} {$res->get('pagetitle')}: " . ($neu ? 'neu ' . implode(', ', $neu) : 'nichts zu tun') . "\n";
    if (!$apply || !$neu) continue;
    $modx->switchContext($res->get('context_key'));
    $cb->uniqueIdx = 0;
    $cb->fieldTypeIdx = [];
    $cb->setResource($res);
    $modx->elementCache = [];
    $modx->resource = $res;
    $summary = $cb->summarizeContent($daten);
    $res->setProperties(['content' => json_encode($daten), 'linear' => $summary['linear'], 'fieldcounts' => $summary['fieldcounts']], 'contentblocks', true);
    $res->setContent($cb->generateHtml($daten));
    $res->save() or print("  nicht gespeichert\n");
}
if ($apply) { $modx->cacheManager->refresh(); echo "Cache geleert\nfertig\n"; } else { echo "Trockenlauf fertig – mit --apply schreiben\n"; }
