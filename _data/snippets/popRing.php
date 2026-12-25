id: 95
name: popRing
description: 'Design Pop: runder Sticker mit drehendem Text. [[popRing? &text=`` &href=`` &label=`` &core=`` &size=`148` &bg=`` &cls=`` &pos=``]]'
category: Template
properties: 'a:0:{}'

-----

/**
 * popRing – runder Sticker, der Text läuft auf einem Kreis und dreht sich (.a-spin)
 * &text  Text auf dem Ring, wird wiederholt bzw. gekürzt, bis er auf den Kreis passt
 * &href  Linkziel, &label  zugänglicher Name des Links
 * &core  Inhalt der Mitte (Text oder SVG), &coreClear=`1` ohne orangen Kern
 * &size  Durchmesser in px, &font  Schriftgröße, &bg  Hintergrund (CSS-Farbe)
 * &cls   zusätzliche Klassen (z. B. a-pop, rv-spin), &pos  Position (CSS, z. B. top:0;right:0)
 */
$text = trim((string)$modx->getOption('text', $scriptProperties, ''));
$href = (string)$modx->getOption('href', $scriptProperties, '#');
$label = (string)$modx->getOption('label', $scriptProperties, '');
$core = (string)$modx->getOption('core', $scriptProperties, '');
$size = (int)$modx->getOption('size', $scriptProperties, 148) ?: 148;
$font = (float)$modx->getOption('font', $scriptProperties, 14.5) ?: 14.5;
$bg = (string)$modx->getOption('bg', $scriptProperties, '');
$cls = (string)$modx->getOption('cls', $scriptProperties, '');
$pos = (string)$modx->getOption('pos', $scriptProperties, '');
$coreClear = !empty($scriptProperties['coreClear']);

$r = $size / 2 - 20;
$c = $size / 2;
// Zeichen, die auf den Kreis passen (Versalien, Laufweite .06em)
$max = (int)floor((2 * M_PI * $r) / ($font * 0.7));
$unit = mb_strtoupper(html_entity_decode($text, ENT_QUOTES, 'UTF-8'), 'UTF-8');
$unit = rtrim($unit) . ' ';
if (mb_strpos($unit, '✺') === false) $unit .= '✺ ';
if (mb_strlen($unit) > $max) {
    $unit = mb_substr($unit, 0, $max - 3) . '… ✺ ';
}
$ring = '';
while (mb_strlen($ring . $unit) <= $max) $ring .= $unit;
if ($ring === '') $ring = $unit;

$id = 'ring-' . substr(md5($text . $href . $size . $pos), 0, 8);
$style = '--size:' . $size . 'px;' . ($bg !== '' ? '--ring-bg:' . $bg . ';' : '') . $pos;
$e = function ($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8', false); };

return '<a class="ring' . ($cls !== '' ? ' ' . $e($cls) : '') . '" href="' . $e($href) . '"' . ($label !== '' ? ' aria-label="' . $e($label) . '"' : '') . ' style="' . $e($style) . '">'
    . '<svg class="ring__text a-spin" viewBox="0 0 ' . $size . ' ' . $size . '" aria-hidden="true" focusable="false">'
    . '<defs><path id="' . $id . '" d="M' . $c . ',' . $c . ' m-' . $r . ',0 a' . $r . ',' . $r . ' 0 1,1 ' . (2 * $r) . ',0 a' . $r . ',' . $r . ' 0 1,1 -' . (2 * $r) . ',0"/></defs>'
    . '<text style="font-size:' . $font . 'px"><textPath href="#' . $id . '">' . $e($ring) . '</textPath></text></svg>'
    . '<span class="ring__core' . ($coreClear ? ' ring__core--clear' : '') . '" aria-hidden="true">' . $core . '</span></a>';
