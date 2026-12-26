id: 176
name: popImageAlt
description: 'Design Pop: Alt-Text aus einem Image+-Feld (altTag) der aktuellen Seite, sonst Lexikon-Schlüssel. [[popImageAlt? &tv=`backgroundImage` &lex=`oo.home.art.alt`]]'
category: Template
properties: 'a:0:{}'

-----

/**
 * popImageAlt – Alt-Text eines Image+-Felds (Feld „Alt-Text“ im Manager), Fallback Lexikon.
 * &tv  Name des Image+-Felds (Standard backgroundImage)
 * &lex Lexikon-Schlüssel für den Fallback (Standard oo.home.art.alt)
 * Ausgabe HTML-maskiert, für alt="…".
 */
$tv = $modx->getOption('tv', $scriptProperties, 'backgroundImage');
$lex = $modx->getOption('lex', $scriptProperties, 'oo.home.art.alt');
$alt = '';
if ($modx->resource) {
    $obj = $modx->getObject('modTemplateVar', ['name' => $tv]);
    if ($obj) {
        $tvr = $modx->getObject('modTemplateVarResource', ['tmplvarid' => $obj->get('id'), 'contentid' => $modx->resource->get('id')]);
        if ($tvr) {
            $data = json_decode((string)$tvr->get('value'), true);
            if (is_array($data) && !empty($data['altTag'])) $alt = trim((string)$data['altTag']);
        }
    }
}
if ($alt === '') $alt = $modx->lexicon($lex);
return htmlspecialchars($alt, ENT_QUOTES | ENT_HTML5, 'UTF-8');
