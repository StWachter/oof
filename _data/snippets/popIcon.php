id: 151
name: popIcon
description: 'Design Pop: Linien-Icon als Inline-SVG. [[popIcon? &i=`arrow` &cls=`` &size=`18`]]'
category: Template
properties: 'a:0:{}'

-----

/**
 * popIcon – kleine Linien-Icons (24er Raster, currentColor) als Inline-SVG
 * &i    arrow|back|cart|menu|close|home|mail|box|paper|tag|search|download|insta|revoke|alert
 * &cls  zusätzliche Klasse
 * &size Größe in px (Standard 18)
 */
$i = (string)$modx->getOption('i', $scriptProperties, 'arrow');
$cls = (string)$modx->getOption('cls', $scriptProperties, '');
$size = (int)$modx->getOption('size', $scriptProperties, 18);

$icons = [
    'arrow' => ['<path d="M5 12h14M13 6l6 6-6 6"/>', 2.4],
    'back' => ['<path d="M19 12H5M11 6l-6 6 6 6"/>', 2.4],
    'cart' => ['<path d="M3 4h2l2.4 10.2a1.5 1.5 0 0 0 1.5 1.1h8.6a1.5 1.5 0 0 0 1.5-1.1L21 7H6.2"/><circle cx="9.5" cy="19.5" r="1.3"/><circle cx="17" cy="19.5" r="1.3"/>', 1.8],
    'menu' => ['<path d="M4 7h16M4 12h16M4 17h16"/>', 2],
    'close' => ['<path d="M5 5l14 14M19 5L5 19"/>', 2],
    'home' => ['<path d="M3 11.5L12 4l9 7.5"/><path d="M5.5 10v10h13V10"/><path d="M10 20v-5.5h4V20"/>', 2],
    'mail' => ['<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>', 2],
    'box' => ['<path d="M3 7l9-4 9 4v10l-9 4-9-4z"/><path d="M3 7l9 4 9-4M12 11v10"/>', 2],
    'paper' => ['<path d="M6 3h9l4 4v14H6z"/><path d="M15 3v4h4"/>', 2],
    'tag' => ['<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.4"/>', 2],
    'search' => ['<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>', 2.2],
    'download' => ['<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>', 2.4],
    'insta' => ['<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/>', 2],
    'revoke' => ['<path d="M9 14L4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>', 2.2],
    'alert' => ['<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18v.5"/>', 2.2],
];
if (!isset($icons[$i])) return '';
list($path, $stroke) = $icons[$i];

return '<svg' . ($cls !== '' ? ' class="' . htmlspecialchars($cls) . '"' : '') . ' width="' . $size . '" height="' . $size
    . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $stroke
    . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $path . '</svg>';
