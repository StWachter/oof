id: 98
name: popClean
description: 'Design Pop: Ausgabefilter für Redactor-Inhalte, entfernt leere Absätze und überzählige Umbrüche (nur Ausgabe). [[*content:popClean]]'
category: Template
properties: 'a:0:{}'

-----

/**
 * popClean – räumt die Ausgabe von Redactor-Inhalten auf, der gespeicherte Inhalt bleibt unverändert
 * - Inline-Elemente, die nur Umbrüche/Leerzeichen enthalten, werden ausgepackt
 * - leere Absätze, Überschriften, Listen und Wrapper-DIVs entfallen
 * - Umbrüche am Anfang/Ende von Blöcken entfallen, mehr als zwei Umbrüche werden zu zweien
 */
$html = (string)$input;
if (trim($html) === '') return '';

$ws = '(?:\s|&nbsp;|\x{00A0})';
$br = '<br\s*/?>';
// Inline-Elemente ohne Text: leere entfernen, solche mit nur Umbrüchen auspacken
$html = preg_replace('#<(span|strong|b|em|i|u)(?:\s[^>]*)?>' . $ws . '*</\1>#iu', '', $html);
$html = preg_replace('#<(span|strong|b|em|i|u)(?:\s[^>]*)?>((?:' . $ws . '|' . $br . ')+)</\1>#iu', '$2', $html);

$prev = null;
while ($prev !== $html) {
    $prev = $html;
    $html = preg_replace('#<(p|div|h[1-6]|ul|ol|li)(?:\s[^>]*)?>(?:' . $ws . '|' . $br . ')*</\1>#iu', '', $html);
}
$html = preg_replace('#(<(?:p|div|h[1-6]|li)(?:\s[^>]*)?>)(?:' . $ws . '|' . $br . ')+#iu', '$1', $html);
$html = preg_replace('#(?:' . $ws . '|' . $br . ')+(</(?:p|div|h[1-6]|li)>)#iu', '$1', $html);
$html = preg_replace('#(?:' . $br . $ws . '*){3,}#iu', '<br><br>', $html);

return trim($html);
