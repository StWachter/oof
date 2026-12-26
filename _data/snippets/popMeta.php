id: 175
name: popMeta
description: 'Design Pop: Open-Graph-/Twitter-Tags und JSON-LD (Person, Marke, Website, Produkt mit Angebot, Brotkrumen, Portfolio) aus den vorhandenen Feldern. Im Chunk htmlHeader.'
category: Template
properties: 'a:0:{}'

-----

/**
 * popMeta – Linkvorschau und strukturierte Daten, ohne dass die Redaktion etwas pflegen muss
 *
 * Open Graph / Twitter: Werte aus dem SeoSuite-Tab „Social“ haben Vorrang; sonst Titel (longtitle/pagetitle),
 * Beschreibung (description, introtext, bei Produkten der Text, sonst Lexikon oo.meta.description),
 * Bild (Produktbild, Portfoliobild, sonst Bild der Startseite).
 * JSON-LD: Person Sophie Kuhn, Marke „Oh Ofi!“, WebSite auf jeder Seite; Produkt mit Angebot (Template 4),
 * Portfolio-Arbeit (Template 7) und Brotkrumen auf beiden.
 * Ausverkauft/Vorbestellung kommt aus der TV productButton (b-sold-o / b-preorder).
 */
$r = $modx->resource;
if (!$r) return '';

$lang = (string)$modx->getOption('cultureKey', null, 'de');
$ctx = $r->get('context_key');
$tpl = (int)$r->get('template');
$base = preg_replace('#^(https?://[^/]+).*$#', '$1', (string)$modx->getOption('site_url'));
$abs = function ($u) use ($base) {
    $u = trim((string)$u);
    if ($u === '') return '';
    return preg_match('#^https?://#', $u) ? $u : $base . '/' . ltrim($u, '/');
};
$clean = function ($s, $max = 0) {
    $s = preg_replace('/\[\[.*?\]\]/s', '', (string)$s);
    $s = html_entity_decode(strip_tags(str_replace(['<br>', '<br />', '</p>'], ' ', $s)), ENT_QUOTES, 'UTF-8');
    $s = trim(preg_replace('/\s+/u', ' ', $s));
    if ($max && mb_strlen($s) > $max) {
        $s = preg_replace('/\s+\S*$/u', '', mb_substr($s, 0, $max - 1)) . ' …';
    }
    return $s;
};
$esc = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$tv = function ($name) use ($r) { return trim((string)$r->getTVValue($name)); };

$url = $modx->makeUrl($r->get('id'), $ctx, '', 'full');
$startId = (int)$modx->getOption('site_start');
$home = $modx->makeUrl($startId, $ctx, '', 'full');

// Werte aus dem SeoSuite-Tab „Social“, falls gepflegt
$social = null;
if (class_exists('Sterc\SeoSuite\Model\SeoSuiteSocial')) {
    $social = $modx->getObject('Sterc\SeoSuite\Model\SeoSuiteSocial', ['resource_id' => $r->get('id')]);
}
$sv = function ($k) use ($social) { return $social ? trim((string)$social->get($k)) : ''; };

$title = $sv('og_title') ?: $clean($r->get('longtitle') ?: $r->get('pagetitle'));
if ($tpl === 1) $title = $clean($modx->getOption('site_name'));
$desc = $sv('og_description') ?: $clean($r->get('description') ?: $r->get('introtext'), 200);
if ($desc === '' && in_array($tpl, [4, 7], true)) $desc = $clean($r->get('content'), 200);
if ($desc === '') $desc = $clean($modx->lexicon('oo.meta.description'));

$image = $sv('og_image');
if ($image !== '' && !preg_match('#^(https?:)?/#', $image)) $image = 'assets/uploads/' . ltrim($image, '/');
if ($image === '' && $tpl === 4) $image = $tv('productImage');
if ($image === '' && $tpl === 7) $image = $tv('portfolioImage');
if ($image === '') {
    $start = $modx->getObject('modResource', $startId);
    if ($start) $image = trim((string)$start->getTVValue('backgroundImage'));
}
$image = $abs($image);

$out = [];
$out[] = '<meta property="og:site_name" content="Oh Ofi!">';
$out[] = '<meta property="og:locale" content="' . ($lang === 'de' ? 'de_DE' : 'en_GB') . '">';
$out[] = '<meta property="og:type" content="' . ($tpl === 4 ? 'product' : ($tpl === 7 ? 'article' : 'website')) . '">';
$out[] = '<meta property="og:title" content="' . $esc($title) . '">';
$out[] = '<meta property="og:description" content="' . $esc($desc) . '">';
$out[] = '<meta property="og:url" content="' . $esc($url) . '">';
if ($image !== '') {
    $out[] = '<meta property="og:image" content="' . $esc($image) . '">';
    $out[] = '<meta property="og:image:alt" content="' . $esc($title) . '">';
}
$out[] = '<meta name="twitter:card" content="' . ($image !== '' ? 'summary_large_image' : 'summary') . '">';

// JSON-LD
$personId = $base . '/#person';
$brandId = $base . '/#brand';
$insta = 'https://www.instagram.com/oh.ofi/';
$graph = [
    [
        '@type' => 'Person',
        '@id' => $personId,
        'name' => 'Sophie Kuhn',
        'alternateName' => 'Ofi',
        'jobTitle' => $lang === 'de' ? 'Illustratorin' : 'Illustrator',
        'url' => $home,
        'email' => 'hej@ohofi.de',
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Karlsruhe', 'addressCountry' => 'DE'],
        'knowsAbout' => ['Illustration', 'Editorial Illustration', 'Art Prints', 'Packaging Illustration'],
        'brand' => ['@id' => $brandId],
        'sameAs' => [$insta],
    ],
    [
        '@type' => 'Organization',
        '@id' => $brandId,
        'name' => 'Oh Ofi!',
        'url' => $home,
        'logo' => $base . '/apple-touch-icon.png',
        'email' => 'hej@ohofi.de',
        'founder' => ['@id' => $personId],
        'sameAs' => [$insta],
    ],
    [
        '@type' => 'WebSite',
        '@id' => $base . '/#website',
        'name' => 'Oh Ofi!',
        'url' => $home,
        'inLanguage' => $lang,
        'publisher' => ['@id' => $brandId],
    ],
];

$crumbs = function () use ($modx, $r, $ctx, $home, $clean, $lang) {
    $items = [['name' => $lang === 'de' ? 'Startseite' : 'Home', 'url' => $home]];
    $parent = $r->get('parent') ? $modx->getObject('modResource', $r->get('parent')) : null;
    if ($parent && (int)$parent->get('id') !== (int)$modx->getOption('site_start')) {
        $items[] = ['name' => $clean($parent->get('menutitle') ?: $parent->get('pagetitle')), 'url' => $modx->makeUrl($parent->get('id'), $ctx, '', 'full')];
    }
    $items[] = ['name' => $clean($r->get('pagetitle')), 'url' => $modx->makeUrl($r->get('id'), $ctx, '', 'full')];
    $list = [];
    foreach ($items as $i => $it) {
        $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $it['name'], 'item' => $it['url']];
    }
    return ['@type' => 'BreadcrumbList', 'itemListElement' => $list];
};

if ($tpl === 4) {
    $num = function ($v) { $v = str_replace(',', '.', trim((string)$v)); return is_numeric($v) ? (float)$v : null; };
    $prices = [];
    if (($p = $num($tv('productPrice'))) !== null && $p > 0) $prices[] = $p;
    $variants = json_decode($tv('productVariants'), true);
    if (is_array($variants)) {
        foreach ($variants as $v) {
            if (isset($v['variantPrice']) && ($p = $num($v['variantPrice'])) !== null && $p > 0) $prices[] = $p;
        }
    }
    $button = $tv('productButton');
    $availability = 'https://schema.org/' . ($button === 'b-sold-o' ? 'OutOfStock' : ($button === 'b-preorder' ? 'PreOrder' : 'InStock'));
    $product = [
        '@type' => 'Product',
        'name' => $clean($r->get('pagetitle')),
        'url' => $url,
        'sku' => (string)$r->get('id'),
        'brand' => ['@type' => 'Brand', 'name' => 'Oh Ofi!'],
        'manufacturer' => ['@id' => $personId],
    ];
    if ($desc !== '') $product['description'] = $desc;
    if ($image !== '') $product['image'] = $image;
    if ($prices) {
        $offer = ['url' => $url, 'priceCurrency' => 'EUR', 'availability' => $availability,
            'itemCondition' => 'https://schema.org/NewCondition', 'seller' => ['@id' => $brandId]];
        if (count(array_unique($prices)) > 1) {
            $offer = ['@type' => 'AggregateOffer', 'lowPrice' => number_format(min($prices), 2, '.', ''),
                'highPrice' => number_format(max($prices), 2, '.', ''), 'offerCount' => count($prices)] + $offer;
        } else {
            $offer = ['@type' => 'Offer', 'price' => number_format($prices[0], 2, '.', '')] + $offer;
        }
        $product['offers'] = $offer;
    }
    $graph[] = $product;
    $graph[] = $crumbs();
} elseif ($tpl === 7) {
    $work = [
        '@type' => 'CreativeWork',
        'name' => $clean($r->get('pagetitle')),
        'url' => $url,
        'creator' => ['@id' => $personId],
        'inLanguage' => $lang,
    ];
    if ($desc !== '') $work['description'] = $desc;
    if ($image !== '') $work['image'] = $image;
    $graph[] = $work;
    $graph[] = $crumbs();
}

$json = json_encode(['@context' => 'https://schema.org', '@graph' => $graph],
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
// MODX-Tags im JSON unschädlich machen
$json = str_replace(['[[', ']]'], ['[ [', '] ]'], $json);
$out[] = '<script type="application/ld+json">' . $json . '</script>';

return implode("\n    ", $out);
