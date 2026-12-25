id: 97
name: popBadge
description: 'Design Pop: Ausgabefilter für das Produkt-Etikett (TV productButton). [[+productButton:popBadge=`[[+productMarketingPrice]]`]]'
category: Template
properties: 'a:0:{}'

-----

/**
 * popBadge – macht aus dem Wert der TV productButton ein Etikett (früher Bild-Buttons b-*.png)
 * $input   Wert der TV (b-new-p, b-new-o, b-sold-o, b-preorder, b-more-l, b-more-r)
 * $options Streichpreis (productMarketingPrice): ohne anderes Etikett erscheint dann „Sale“
 */
$value = trim((string)$input);
$sale = isset($options) && trim((string)$options) !== '';
$map = [
    'b-sold-o' => ['badge badge--sold', 'oo.badge.sold'],
    'b-new-p' => ['badge a-wiggle', 'oo.badge.new'],
    'b-new-o' => ['badge a-wiggle', 'oo.badge.new'],
    'b-new-y' => ['badge a-wiggle', 'oo.badge.new'],
    'b-preorder' => ['badge badge--pre', 'oo.badge.pre'],
    'b-more-l' => ['badge badge--more', 'oo.badge.more'],
    'b-more-r' => ['badge badge--more', 'oo.badge.more'],
];
if (isset($map[$value])) {
    list($cls, $key) = $map[$value];
} elseif ($sale) {
    list($cls, $key) = ['badge badge--sale a-wiggle', 'oo.badge.sale'];
} else {
    return '';
}
return '<span class="' . $cls . '">' . $modx->lexicon($key) . '</span>';
