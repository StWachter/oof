id: 96
name: popBand
description: 'Design Pop: Laufband. [[popBand? &words=`A||B||C` &images=`url||url` &cls=`lime` &reverse=`1` &small=`1`]]'
category: Template
properties: 'a:0:{}'

-----

/**
 * popBand – Laufband mit großen Wörtern (abwechselnd voll/Kontur), optional runden Bildern dazwischen
 * &words   Wörter, getrennt mit ||
 * &images  Bild-URLs, getrennt mit || (stehen hinter dem Wort an gleicher Stelle, sonst ✺)
 * &cls     Farbe: lime|orange|pink (Standard creme)
 * &reverse 1 = läuft in die andere Richtung, &small 1 = kleine Schrift, nur ✺ als Trenner
 * Rein dekorativ (aria-hidden), die Inhalte stehen auf der Seite noch einmal als Text.
 */
$words = array_values(array_filter(array_map('trim', explode('||', (string)$modx->getOption('words', $scriptProperties, '')))));
if (!$words) return '';
$imgRaw = trim((string)$modx->getOption('images', $scriptProperties, ''));
$images = $imgRaw !== '' ? array_values(array_filter(array_map('trim', explode('||', $imgRaw)))) : [];
$cls = trim((string)$modx->getOption('cls', $scriptProperties, ''));
$reverse = !empty($scriptProperties['reverse']);
$small = !empty($scriptProperties['small']);

$set = '';
foreach ($words as $i => $w) {
    $set .= ($small || $i % 2 === 0) ? '<span>' . $w . '</span>' : '<span class="band__outline">' . $w . '</span>';
    if (!$small && isset($images[$i])) {
        $set .= '<img class="band__img" src="' . htmlspecialchars($images[$i], ENT_QUOTES, 'UTF-8') . '" alt="" width="100" height="100" loading="lazy" decoding="async">';
    } else {
        $set .= '<span class="band__sep">✺</span>';
    }
}
$set = '<div class="band__set">' . $set . '</div>';

return '<div class="band' . ($cls !== '' ? ' band--' . htmlspecialchars($cls) : '') . ($small ? ' band--small' : '') . '" aria-hidden="true">'
    . '<div class="band__track ' . ($reverse ? 'a-marquee-r' : 'a-marquee') . '">' . str_repeat($set, 4) . '</div></div>';
