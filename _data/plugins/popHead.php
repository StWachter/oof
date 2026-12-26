id: 45
name: popHead
description: 'Design Pop: setzt <meta charset> und <base> an den Anfang von <head> (ConsentFriend schreibt sein Script direkt hinter <head>; W3C-Fehler „charset nach 1024 Bytes“, „base nach script“).'
category: Template
properties: 'a:0:{}'
disabled: 0

-----

/**
 * popHead – Event OnWebPagePrerender, Priorität 10 (nach ConsentFriend mit Priorität 0)
 * Zieht das erste <meta charset> und das erste <base> aus dem Head und stellt beide direkt hinter <head>.
 */
if ($modx->event->name !== 'OnWebPagePrerender' || !$modx->resource) return;
$o = &$modx->resource->_output;
if (!is_string($o) || !preg_match('#<head(?:\s[^>]*)?>#i', $o, $h, PREG_OFFSET_CAPTURE)) return;
$start = $h[0][1] + strlen($h[0][0]);
$end = stripos($o, '</head>', $start);
if ($end === false) return;
$head = substr($o, $start, $end - $start);
$move = '';
foreach (['#<meta\s+charset=[^>]*>\s*#i', '#<base\s[^>]*>\s*#i'] as $re) {
    if (preg_match($re, $head, $m)) {
        $head = preg_replace($re, '', $head, 1);
        $move .= "\n    " . trim($m[0]);
    }
}
if ($move !== '') {
    $o = substr($o, 0, $start) . $move . $head . substr($o, $end);
}
