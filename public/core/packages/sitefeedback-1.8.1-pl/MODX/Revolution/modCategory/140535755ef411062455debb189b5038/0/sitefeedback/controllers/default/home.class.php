<?php
/**
 * SiteFeedback – Verwaltungsseite (Extras → SiteFeedback), nur für Admins.
 * Oberfläche ohne ExtJS: assets/components/sitefeedback/mgr/cmp.js, Daten über mgr.php.
 */

use MODX\Revolution\modExtraManagerController;
use SiteFeedback\Service;

class SitefeedbackHomeManagerController extends modExtraManagerController
{
    /** @var Service|null */
    private $service;

    private function service(): Service
    {
        if (!$this->service) {
            $this->service = new Service($this->modx);
        }

        return $this->service;
    }

    public function checkPermissions()
    {
        return $this->modx->user && $this->service()->canView($this->modx->user);
    }

    public function getLanguageTopics()
    {
        return ['sitefeedback:default'];
    }

    public function getPageTitle()
    {
        return $this->modx->lexicon('sitefeedback');
    }

    public function loadCustomCssJs()
    {
        $service = $this->service();
        $assetsUrl = $service->assetsUrl();
        $config = [
            'connector' => $assetsUrl . 'mgr.php',
            'token' => $this->modx->user->getUserToken('mgr'),
            'types' => $service->typeFilterOptions(),
            // own = nur eigene Meldungen lesen und kommentieren (sitefeedback_view)
            // team = alle außer Admin-Meldungen lesen und kommentieren (sitefeedback_team)
            // Direktlink aus dem Widget: diese Meldung gleich öffnen
            'openItem' => (int) ($_GET['item'] ?? 0),
            'mode' => ['manage' => 'manage', 'team' => 'team'][$service->accessLevel($this->modx->user)] ?? 'own',
            'canAccess' => $service->canManage($this->modx->user) && $service->canEditAccess($this->modx->user),
            'settingsUrl' => $this->modx->getOption('manager_url') . '?a=system/settings&ns=sitefeedback',
            'lang' => $service->strings('cmp.'),
        ];
        $this->addCss($service->assetUrl('mgr/cmp.css'));
        $this->addHtml('<script>window.SiteFeedbackCmp=' . json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>');
        $this->addLastJavascript($service->assetUrl('mgr/cmp.js'));
    }

    public function process(array $scriptProperties = [])
    {
        return '<div class="sfb-cmp" id="sitefeedback-cmp"><h2 class="sfb-cmp__heading">'
            . htmlspecialchars($this->modx->lexicon('sitefeedback'), ENT_QUOTES, 'UTF-8') . '</h2></div>';
    }

    public function getTemplateFile()
    {
        return '';
    }
}
