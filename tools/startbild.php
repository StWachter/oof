<?php
/**
 * Startbild und Deko auf beiden Startseiten (DE 132, EN 71) setzen – z. B. zum Wechsel der Jahreszeit.
 * Im Alltag macht das die Redaktion im Manager (Startseite → Bild oben rechts, „Deko beim Startbild“, Alt-Text).
 *
 *   php tools/startbild.php <bild relativ zu assets/uploads/> <sterne|schnee> "<Alt DE>" "<Alt EN>" [--apply]
 *   z. B. php tools/startbild.php bilder/global/startbild-winter.png schnee "Illustration: …" "Illustration: …" --apply
 *
 * Schreibt das Image+-Feld ohne Zuschnitt (ganzes Bild); Image+ legt das WebP beim ersten Aufruf an.
 */
if (PHP_SAPI !== 'cli') exit(1);
$apply = in_array('--apply', $argv, true);
$args = array_values(array_filter(array_slice($argv, 1), function ($a) { return $a !== '--apply'; }));
[$bild, $deko, $altDe, $altEn] = array_pad($args, 4, '');
if ($bild === '' || !in_array($deko, ['sterne', 'schnee'], true)) { echo "Aufruf siehe Kopf der Datei\n"; exit(1); }
$root = dirname(__DIR__);
define('MODX_API_MODE', true);
chdir($root . '/public');
require $root . '/public/index.php';
$modx->initialize('mgr');
$datei = $root . '/public/assets/uploads/' . ltrim($bild, '/');
if (!is_file($datei)) { echo "Abbruch: $datei fehlt\n"; exit(1); }
[$w, $h] = getimagesize($datei);
$bildTv = $modx->getObject('modTemplateVar', ['name' => 'backgroundImage']);
$dekoTv = $modx->getObject('modTemplateVar', ['name' => 'introDeko']);
if (!$bildTv || !$dekoTv) { echo "Abbruch: TV fehlt (erst tools/pop-einrichten.php --apply)\n"; exit(1); }
foreach ([132 => $altDe, 71 => $altEn] as $id => $alt) {
    $wert = json_encode([
        'image' => ltrim($bild, '/'),
        'sizes' => ['crop' => ['x' => 0, 'y' => 0, 'cropWidth' => $w, 'cropHeight' => $h, 'originalWidth' => $w, 'originalHeight' => $h,
            'targetWidth' => null, 'targetHeight' => null, 'scaleX' => 1, 'scaleY' => 1]],
        'altTag' => $alt, 'caption' => '', 'credits' => '',
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    echo ($apply ? '' : '[Trockenlauf] ') . "Seite $id: Bild $bild ({$w}×{$h}), Deko $deko, Alt „{$alt}“\n";
    if (!$apply) continue;
    $bildTv->setValue($id, $wert); $bildTv->save();
    $dekoTv->setValue($id, $deko); $dekoTv->save();
}
if ($apply) { $modx->cacheManager->refresh(); echo "Cache geleert\nfertig\n"; } else { echo "Trockenlauf fertig – mit --apply schreiben\n"; }
