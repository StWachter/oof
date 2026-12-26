id: 45
name: popHead
description: 'Design Pop: setzt <meta charset> und <base> an den Anfang von <head> (wegen ConsentFriend); füllt eine leere Meta-Description aus og:description (popMeta), gekürzt auf 160 Zeichen.'
category: Template
properties: 'a:0:{}'
disabled: 0

-----

/**
 * popHead – Event OnWebPagePrerender, Priorität 10 (nach ConsentFriend mit Priorität 0)
 * Zieht das erste <meta charset> und das erste <base> aus dem Head und stellt beide direkt hinter <head>.
 * Füllt außerdem eine leere Meta-Description (siehe unten).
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
/* Leere Meta-Description (SeoSuite gibt dann content="" aus): Text aus og:description übernehmen.
   popMeta bildet ihn aus Social-Tab, description/introtext, bei Produkt/Portfolio aus dem Seitentext, sonst Lexikon oo.meta.description. */
if (preg_match('#<meta\s+name="description"\s+content=""\s*/?>#i', $head, $empty)
    && preg_match('#<meta\s+property="og:description"\s+content="([^"]+)"#i', $head, $og)) {
    $text = trim(preg_replace('#\s+#u', ' ', html_entity_decode($og[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if (mb_strlen($text) > 160) {
        $cut = mb_substr($text, 0, 158);
        $space = mb_strrpos($cut, ' ');
        $text = rtrim(($space > 100 ? mb_substr($cut, 0, $space) : $cut), " ,.;:–-") . ' …';
    }
    $head = str_replace($empty[0], '<meta name="description" content="' . htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '" />', $head);
    $changed = true;
}
if ($move !== '' || !empty($changed)) {
    $o = substr($o, 0, $start) . $move . $head . substr($o, $end);
}
