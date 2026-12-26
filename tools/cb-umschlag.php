<?php
/**
 * Hinweise auf die nicht mehr angebotenen Umschläge aus den Produkttexten entfernen (Entscheidung 26.12.2026).
 *
 *   php tools/cb-umschlag.php            Trockenlauf: zeigt je Seite die Absätze vorher/nachher
 *   php tools/cb-umschlag.php --apply    ContentBlocks-Daten ändern und die Seiten neu erzeugen
 *
 * Entfernt werden nur Satzteile mit einem Link auf die Umschlag-Produkte 268/269 (farblich passend, DE/EN) und
 * 270/271 (Kraftpapier, DE/EN) bzw. deren feste URLs: „TIPP: Bestelle deine Karte mit … Umschlag – Hier entlang!“ und
 * „Alternativ: Umschlag aus Kraftpapier.“. Bleibt vom Absatz nichts übrig, fällt er ganz weg. Die Umschlag-Produkte
 * selbst bleiben unverändert. Was danach noch einen solchen Link enthält, wird gemeldet und nicht angefasst.
 * ContentBlocks speichert gerendertes HTML, deshalb der Neuaufbau wie in tools/cb-galerie.php. Vorher DB-Dump.
 */
if (PHP_SAPI !== 'cli') exit(1);
$apply = in_array('--apply', $argv, true);
$root = dirname(__DIR__);
define('MODX_API_MODE', true);
chdir($root . '/public');
require $root . '/public/index.php';
$modx->initialize('mgr');
$modx->setLogTarget('ECHO');
$modx->setLogLevel(modX::LOG_LEVEL_ERROR);

$umschlagIds = [268, 269, 270, 271];
$tot = '<a\s[^>]*href="(?:\[\[~(?:' . implode('|', $umschlagIds) . ')\]\]|[^"]*(?:farblich-passender-umschlag|umschlag-aus-kraftpapier|matchingenvelope|envelopekraftpaper)[^"]*)"[^>]*>.*?</a>';
$leer = '(?:<br\s*/?>|\s|&nbsp;)*';
$muster = [
    // TIPP: Bestelle deine Karte(n) … – Hier entlang! / TIP: Order your card … - Here!
    '#' . $leer . '(?:<strong>\s*</strong>)?(?:<strong>(?:<br\s*/?>)?\s*TIPP?\s*:?\s*</strong>\s*:?|TIPP?\s*:)(?:(?!<a\s|</p>).)*?' . $tot . '[.!]?(?:&nbsp;|\s)*#isu',
    // Alternativ: Umschlag aus Kraftpapier. / Alternative: Envelope made of kraft paper.
    '#' . $leer . 'Alternativ(?:e|ely)?\s*:?(?:(?!<a\s|</p>).)*?' . $tot . '\.?(?:&nbsp;|\s)*#isu',
];

/** Gibt den bereinigten Text zurück; $offen sammelt Absätze, in denen noch ein Umschlag-Link steht. */
$bereinigen = function (string $html, array &$offen, array &$diff) use ($tot, $muster) {
    // Absatz bis </p> oder bis zum Textende (Seite 316: <p> nicht geschlossen)
    return preg_replace_callback('#<p\b[^>]*>.*?(?:</p>\s*|$)#isu', function ($m) use ($tot, $muster, &$offen, &$diff) {
        $p = $m[0];
        if (!preg_match('#' . $tot . '#isu', $p)) return $p;
        $neu = preg_replace($muster, '', $p);
        $neu = preg_replace('#(?:<br\s*/?>|\s|&nbsp;)+</p>#iu', '</p>', $neu);
        if (preg_match('#' . $tot . '#isu', $neu)) { $offen[] = trim($p); return $p; }
        $text = trim(str_replace("\xC2\xA0", ' ', html_entity_decode(strip_tags($neu), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $ergebnis = $text === '' ? '' : rtrim($neu) . "\n";
        $diff[] = ['vorher' => trim($p), 'nachher' => trim($ergebnis)];
        return $ergebnis;
    }, $html);
};

$cb = $modx->getService('contentblocks', 'ContentBlocks', $modx->getOption('core_path') . 'components/contentblocks/model/contentblocks/');
if (!$cb) { echo "Abbruch: ContentBlocks fehlt\n"; exit(1); }
$cb->loadInputs();

$n = 0; $offenGesamt = 0;
foreach ($modx->getIterator('modResource', ['deleted' => 0]) as $res) {
    if (in_array((int)$res->get('id'), $umschlagIds, true)) continue;
    if (!$res->getProperty('_isContentBlocks', 'contentblocks')) continue;
    $json = (string)$res->getProperty('content', 'contentblocks');
    if (!preg_match('#\[\[~(?:' . implode('|', $umschlagIds) . ')\]\]|farblich-passender-umschlag|umschlag-aus-kraftpapier|matchingenvelope|envelopekraftpaper#', stripslashes($json))) continue;
    $daten = json_decode($json, true);
    if (!is_array($daten)) { echo "{$res->id}: ContentBlocks-Daten defekt, übersprungen\n"; continue; }
    $offen = []; $diff = [];
    array_walk_recursive($daten, function (&$v, $k) use ($bereinigen, &$offen, &$diff) {
        if ($k === 'value' && is_string($v) && stripos($v, '<a') !== false) $v = $bereinigen($v, $offen, $diff);
    });
    $status = $res->get('published') ? 'veröffentlicht' : 'unveröffentlicht';
    echo ($apply ? '' : '[Trockenlauf] ') . "{$res->id} {$res->context_key} ($status) {$res->get('pagetitle')}\n";
    foreach ($diff as $d) {
        echo "   - " . str_replace("\n", ' ', $d['vorher']) . "\n";
        echo "   + " . ($d['nachher'] === '' ? '(Absatz entfällt)' : str_replace("\n", ' ', $d['nachher'])) . "\n";
    }
    foreach ($offen as $o) { echo "   OFFEN (nicht angefasst): " . str_replace("\n", ' ', $o) . "\n"; $offenGesamt++; }
    if (!$diff) continue;
    $n++;
    if (!$apply) continue;
    $modx->switchContext($res->get('context_key'));
    $cb->uniqueIdx = 0;
    $cb->fieldTypeIdx = [];
    $cb->setResource($res);
    $modx->elementCache = [];
    $modx->resource = $res;
    $summary = $cb->summarizeContent($daten);
    $html = $cb->generateHtml($daten);
    $res->setProperties([
        'content' => json_encode($daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'linear' => $summary['linear'],
        'fieldcounts' => $summary['fieldcounts'],
    ], 'contentblocks', true);
    $res->setContent($html);
    $res->save() or print("  nicht gespeichert\n");
}
echo "Seiten geändert: $n, offene Stellen: $offenGesamt\n";
if ($apply) { $modx->cacheManager->refresh(); echo "Cache geleert\nfertig\n"; } else { echo "Trockenlauf fertig – mit --apply schreiben\n"; }
