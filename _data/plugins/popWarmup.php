id: 46
name: popWarmup
description: 'Design Pop: ruft nach dem Leeren des Caches Startseiten, Shop und Work einmal im Hintergrund auf, damit kein Besucher auf den Neuaufbau wartet.'
category: Template
properties: 'a:0:{}'
disabled: 0

-----

/**
 * popWarmup – Event OnCacheUpdate (Speichern im Manager, Cache leeren, Skripte)
 * Der Shop mit ~100 Produkten braucht beim Neuaufbau 6–10 s. Das Plugin stößt die langsamen Seiten an und bricht
 * nach etwa einer Sekunde ab; der Server baut sie trotzdem fertig und legt sie in den Cache (geprüft 29.12.2026).
 */
static $gestartet = false;
if ($gestartet || !function_exists('curl_multi_init')) {
    return;
}
$gestartet = true;

// Startseite, Shop und Work in DE und EN
$ids = [132, 71, 72, 13, 294, 284];
$mh = curl_multi_init();
$handles = [];
foreach ($ids as $id) {
    $res = $modx->getObject(\MODX\Revolution\modResource::class, ['id' => $id, 'published' => 1, 'deleted' => 0]);
    if (!$res) {
        continue;
    }
    $url = $modx->makeUrl($id, $res->get('context_key'), '', 'full');
    if ($url === '') {
        continue;
    }
    $h = curl_init($url);
    curl_setopt_array($h, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT_MS => 1000,
        CURLOPT_NOSIGNAL => true,
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4, // IPv6 vom Server zu sich selbst hängt bei Mittwald
        CURLOPT_USERAGENT => 'ohofi-cache-warmup',
    ]);
    curl_multi_add_handle($mh, $h);
    $handles[] = $h;
}
do {
    $status = curl_multi_exec($mh, $laufend);
    if ($laufend) {
        curl_multi_select($mh, 0.2);
    }
} while ($laufend && $status === CURLM_OK);
foreach ($handles as $h) {
    curl_multi_remove_handle($mh, $h);
    curl_close($h);
}
curl_multi_close($mh);
