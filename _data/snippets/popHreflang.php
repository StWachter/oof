id: 150
name: popHreflang
description: 'Design Pop: hreflang-Links aus den Babel-Übersetzungen der Seite, nur veröffentlichte Fassungen, x-default = Deutsch. [[popHreflang]] im Kopf.'
category: Template
properties: 'a:0:{}'

-----

/**
 * popHreflang – <link rel="alternate" hreflang="…"> für die aktuelle Seite
 * - Sprache = cultureKey des Kontexts (de, en), ohne Region wie bisher im Kopf
 * - nur vorhandene, veröffentlichte Übersetzungen; ohne Übersetzung nur die Seite selbst
 * - x-default zeigt auf die Fassung im Kontext &default (Standard de)
 * SeoSuite-Alternates nicht genutzt: die nehmen die Region aus der Einstellung locale (systemweit de_DE),
 * auch für Englisch. Läuft unter MODX 2 und 3.
 */
if (!$modx->resource) return '';
$default = $modx->getOption('default', $scriptProperties, 'de');
$id = (int)$modx->resource->get('id');

$links = [];
$pfad = $modx->getOption('babel.core_path', null, $modx->getOption('core_path') . 'components/babel/') . 'model/babel/';
$babel = $modx->getService('babel', 'Babel', $pfad);
if ($babel) $links = (array)$babel->getLinkedResources($id);
if (!$links) $links = [$modx->resource->get('context_key') => $id];

$out = [];
foreach ($links as $ctxKey => $rid) {
    $r = $modx->getObject('modResource', ['id' => (int)$rid, 'published' => 1, 'deleted' => 0]);
    $ctx = $r ? $modx->getContext($ctxKey) : null;
    if (!$ctx) continue;
    $url = $modx->makeUrl((int)$rid, $ctxKey, '', 'full');
    if ($url === '') continue;
    $url = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    $lang = htmlspecialchars($ctx->getOption('cultureKey', null, $ctxKey), ENT_QUOTES, 'UTF-8');
    $out[] = '<link rel="alternate" hreflang="' . $lang . '" href="' . $url . '">';
    if ($ctxKey === $default) $out[] = '<link rel="alternate" hreflang="x-default" href="' . $url . '">';
}
return implode("\n    ", $out);
