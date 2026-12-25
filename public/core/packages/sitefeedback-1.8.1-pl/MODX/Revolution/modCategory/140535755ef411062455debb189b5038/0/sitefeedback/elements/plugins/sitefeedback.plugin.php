<?php
/**
 * Plugin: SiteFeedback
 * Events: OnWebPagePrerender, OnManagerPageBeforeRender
 *
 * Frontend: je nach sitefeedback.visibility für alle oder für im Manager Angemeldete; „all“ nur auf Hosts aus
 *           sitefeedback.visibility_hosts. Nur in HTML-Seiten.
 * Manager:  Button für alle Manager-Benutzer, außer bei Sichtbarkeit „off“.
 * Auf Hosts aus sitefeedback.off_hosts nirgends (Meldungen nur auf einer Instanz sammeln).
 * Gespeichert wird in MODX (Verwaltungsseite Extras → SiteFeedback). Einstellungen sitefeedback.*,
 * siehe docs/readme.md. Klassen lädt bootstrap.php.
 *
 * @package sitefeedback
 * @subpackage plugin
 *
 * @var \MODX\Revolution\modX $modx
 */

$service = new \SiteFeedback\Service($modx);
$user = $service->getManagerUser();

if ($modx->event->name === 'OnWebPagePrerender') {
    $resource = $modx->resource;
    if (!$resource || $modx->context->get('key') === 'mgr') {
        return;
    }
    if (!$service->canSeeFrontend($user)) {
        return;
    }
    // nur echte HTML-Seiten mit </body>, nie an Sitemaps, robots.txt, JSON & Co. anhängen
    $contentType = $resource->getOne('ContentType');
    $output = &$resource->_output;
    $body = is_string($output) ? strripos($output, '</body>') : false;
    if (!$contentType || $contentType->get('mime_type') !== 'text/html' || $body === false) {
        return;
    }
} elseif (!$service->canUseManager($user)) {
    return;
}

$assetsUrl = $service->assetsUrl();
$config = [
    'connector' => $assetsUrl . 'connector.php',
    'token' => $service->getCsrfToken(),
    'anonymous' => $user === null,
    'language' => $service->language(),
    'ignoreClasses' => $service->ignoreClasses(),
    'breakpoints' => $service->breakpoints(),
    'types' => $service->types(),
    'color' => $service->color('button_color'),
    'textColor' => $service->color('button_text_color'),
    'maxImageBytes' => $service->maxImageBytes(),
    // html2canvas (rund 200 KB) lädt feedback.js erst beim ersten Screenshot
    'html2canvas' => $assetsUrl . 'vendor/html2canvas.min.js?v=1.4.1',
    'lang' => $service->strings('ui.'),
];
$json = static function (array $config): string {
    return json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
};

if ($modx->event->name === 'OnWebPagePrerender') {
    $template = $resource->getOne('Template');
    $config['source'] = 'frontend';
    $config['page'] = [
        'resourceId' => (int) $resource->get('id'),
        'pagetitle' => (string) $resource->get('pagetitle'),
        'template' => $template ? (string) $template->get('templatename') : '',
        'contextKey' => (string) $modx->context->get('key'),
    ];
    $html = '<link rel="stylesheet" href="' . $service->assetUrl('feedback.css') . '">'
        . '<script>window.SiteFeedback=' . $json($config) . ';</script>'
        . '<script defer src="' . $service->assetUrl('feedback.js') . '"></script>';
    // substr_replace statt preg_replace: im eingefügten Text dürfen $ und \ unverändert bleiben
    $output = substr_replace($output, $html, $body, 0);

    return;
}

if (isset($controller)) {
    $config['source'] = 'manager';
    $config['page'] = ['contextKey' => 'mgr', 'pagetitle' => 'Manager'];
    $controller->addCss($service->assetUrl('feedback.css'));
    $controller->addHtml('<script>window.SiteFeedback=' . $json($config) . ';</script>');
    $controller->addLastJavascript($service->assetUrl('feedback.js'));
}
