<?php
/**
 * Galerie-Vorlage (ContentBlocks-Feld 5 „Bilder“, Repeater) aktualisieren und die Seiten mit Galerie neu erzeugen.
 *
 *   php tools/cb-galerie.php            Trockenlauf: zeigt, welche Seiten sich ändern würden
 *   php tools/cb-galerie.php --apply    Feldvorlage speichern, betroffene Seiten neu erzeugen
 *
 * Neu in der Vorlage: kleinere WebP-Varianten (srcset), lazy ab dem 2. Bild, zugänglicher Name für den Vergrößern-Link
 * (Bildunterschrift, sonst Seitentitel + Nummer). ContentBlocks speichert gerendertes HTML, deshalb der Neuaufbau –
 * nur für Seiten, deren ContentBlocks-Daten das Feld 5 enthalten. Vorher DB-Dump nach _backup/.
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

$vorlage = <<<'TPL'
<li class="imageGallery__item animateIn animateIn--toTop" data-animation-delay=".1">
    <a href="[[+image]]" data-caption="[[+caption]]" data-fancybox="imageGallery-[[+id]]" aria-label="[[+caption:htmlent:default=`[[*pagetitle:htmlent]] [[+idx]]`]]">
        <img class="imageGallery__image" src="[[+image:pThumb=`w=1200&f=webp`]]" srcset="[[+image:pThumb=`w=700&f=webp`]] 700w, [[+image:pThumb=`w=1200&f=webp`]] 1200w" sizes="(max-width: 700px) 100vw, 720px" alt="[[+caption:htmlent]]" loading="[[+idx:is=`1`:then=`eager`:else=`lazy`]]" decoding="async">
    </a>
    <div class="imageGallery__caption">[[+caption]]</div>
</li>
TPL;

$cb = $modx->getService('contentblocks', 'ContentBlocks', $modx->getOption('core_path') . 'components/contentblocks/model/contentblocks/');
if (!$cb) { echo "Abbruch: ContentBlocks fehlt\n"; exit(1); }
$feld = $modx->getObject('cbField', 5);
if (!$feld || $feld->get('input') !== 'repeater') { echo "Abbruch: Feld 5 ist nicht der Galerie-Repeater\n"; exit(1); }
if ($feld->get('template') === $vorlage) {
    echo "Feld 5: Vorlage vorhanden\n";
} else {
    echo ($apply ? '' : '[Trockenlauf] ') . "Feld 5: Vorlage neu\n";
    if ($apply) { $feld->set('template', $vorlage); $feld->save() or exit("Abbruch: Feld 5 nicht gespeichert\n"); }
}
$cb->loadInputs();

$n = 0;
foreach ($modx->getIterator('modResource', ['deleted' => 0]) as $res) {
    if (!$res->getProperty('_isContentBlocks', 'contentblocks')) continue;
    $json = (string)$res->getProperty('content', 'contentblocks');
    if (!preg_match('/"field"\s*:\s*"?5"?[,}]/', $json)) continue;
    $daten = json_decode($json, true);
    if (!is_array($daten)) { echo "{$res->id}: ContentBlocks-Daten defekt, übersprungen\n"; continue; }
    $n++;
    echo ($apply ? '' : '[Trockenlauf] ') . "{$res->id} {$res->context_key} {$res->get('pagetitle')}\n";
    if (!$apply) continue;
    $modx->switchContext($res->get('context_key'));
    $cb->uniqueIdx = 0;
    $cb->fieldTypeIdx = [];
    $cb->setResource($res);
    $modx->elementCache = [];
    $modx->resource = $res;
    $summary = $cb->summarizeContent($daten);
    $html = $cb->generateHtml($daten);
    $res->setProperties(['linear' => $summary['linear'], 'fieldcounts' => $summary['fieldcounts']], 'contentblocks', true);
    $res->setContent($html);
    $res->save() or print("  nicht gespeichert\n");
}
echo "Seiten mit Galerie: $n\n";
if ($apply) { $modx->cacheManager->refresh(); echo "Cache geleert\nfertig\n"; } else { echo "Trockenlauf fertig – mit --apply schreiben\n"; }
