<?php
/**
 * SiteFeedback – Dashboard-Widget
 * Verwalter: Kennzahlen (offen, dringend, in 7 Tagen erledigt), die fünf wichtigsten offenen Meldungen, Button.
 * Stufen „eigene Meldungen“ und „Alle außer Admin“: offen und erledigt der sichtbaren Meldungen, die letzten
 * fünf mit Status, Button.
 * Ein Klick auf eine Meldung öffnet sie direkt auf der Verwaltungsseite (&item=…).
 *
 * @var \MODX\Revolution\modX $modx
 */

use SiteFeedback\Model\Comment;
use SiteFeedback\Model\Item;
use SiteFeedback\Service;

$service = new Service($modx);
if (!$modx->user || !$service->canView($modx->user)) {
    return '';
}

$e = static function ($s): string {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
};
$page = $modx->getOption('manager_url') . '?a=home&namespace=sitefeedback';
$dateFormat = (string) $modx->getOption('manager_date_format', null, 'Y-m-d');
$level = $service->accessLevel($modx->user);
$manage = $level === 'manage';
$own = $service->scopeWhere($modx->user); // leer für Verwalter
$texts = $level === 'team' ? 'team' : 'mine';

// Kennzahlen
$stat = static function (int $value, string $label, string $modifier = '') use ($e): string {
    return '<div class="sfb-widget__stat' . ($modifier ? ' sfb-widget__stat--' . $modifier : '') . '">'
        . '<span class="sfb-widget__number">' . $value . '</span><span class="sfb-widget__label">' . $e($label) . '</span></div>';
};
$open = $modx->getCount(Item::class, $own + ['status' => 'open']);
if ($manage) {
    $stats = $stat($open, $service->lex('widget.stat_open'))
        . $stat($modx->getCount(Item::class, ['status' => 'open', 'priority' => 'high']), $service->lex('widget.stat_urgent'), 'urgent')
        . $stat($modx->getCount(Item::class, ['status' => 'done', 'doneon:>=' => date('Y-m-d H:i:s', strtotime('-7 days'))]), $service->lex('widget.stat_done_week'), 'done');
} else {
    $stats = $stat($open, $service->lex('widget.stat_open'))
        . $stat($modx->getCount(Item::class, $own + ['status' => 'done']), $service->lex('widget.stat_done'), 'done');
}

// Liste: Verwalter die wichtigsten offenen, sonst die letzten sichtbaren
if ($manage) {
    $query = $service->sortQuery($modx->newQuery(Item::class, ['status' => 'open']));
} else {
    $query = $modx->newQuery(Item::class, $own);
    $query->sortby('createdon', 'DESC');
}
$query->limit(5);
$items = $modx->getCollection(Item::class, $query);

$counts = [];
if ($items) {
    $count = $modx->newQuery(Comment::class, $service->commentWhere(['item:IN' => array_keys($items)], $manage));
    $count->select(['item', 'COUNT(*) AS total']);
    $count->groupby('item');
    if ($count->prepare() && $count->stmt->execute()) {
        foreach ($count->stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $counts[(int) $row['item']] = (int) $row['total'];
        }
    }
}

$list = '';
foreach ($items as $item) {
    $id = (int) $item->get('id');
    $tags = '';
    if (!$manage) {
        $done = $item->get('status') === 'done';
        $tags .= '<span class="sfb-widget__tag sfb-widget__tag--' . ($done ? 'done' : 'open') . '">' . $e($service->lex('cmp.status_' . ($done ? 'done' : 'open'))) . '</span>';
    }
    if ($item->get('priority') === 'high') {
        $tags .= '<span class="sfb-widget__tag sfb-widget__tag--urgent">' . $e($service->lex('cmp.priority_high')) . '</span>';
    }
    if ((string) $item->get('type') !== '') {
        $tags .= '<span class="sfb-widget__tag">' . $e($item->get('type')) . '</span>';
    }
    $meta = '#' . $id . ' · ' . $e(date($dateFormat, strtotime((string) $item->get('createdon'))));
    if (!empty($counts[$id])) {
        $meta .= ' · ' . $e($counts[$id] . ' ' . $service->lex($counts[$id] === 1 ? 'widget.comment' : 'widget.comments'));
    }
    $list .= '<li><a class="sfb-widget__item" href="' . $e($page . '&item=' . $id) . '">'
        . '<span class="sfb-widget__title">' . $e($item->get('title')) . '</span>'
        . '<span class="sfb-widget__meta">' . $tags . '<span>' . $meta . '</span></span></a></li>';
}

$html = '<link rel="stylesheet" href="' . $e($service->assetUrl('mgr/widget.css')) . '">'
    . '<div class="sfb-widget"><div class="sfb-widget__stats">' . $stats . '</div>';
$html .= $list !== ''
    ? '<ul class="sfb-widget__list">' . $list . '</ul>'
    : '<p class="sfb-widget__empty">' . $e($service->lex($manage ? 'widget.empty' : 'widget.' . $texts . '_empty')) . '</p>';
$html .= '<a class="sfb-widget__button" href="' . $e($page) . '">' . $e($service->lex($manage ? 'widget.button' : 'widget.' . $texts . '_button')) . '</a></div>';

return $html;
