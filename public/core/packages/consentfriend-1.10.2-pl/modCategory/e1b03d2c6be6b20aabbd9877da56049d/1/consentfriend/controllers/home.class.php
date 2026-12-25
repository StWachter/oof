<?php
/**
 * Home controller
 *
 * @package consentfriend
 * @subpackage controller
 */

/**
 * Class ConsentfriendHomeManagerController
 */
class ConsentfriendHomeManagerController extends modExtraManagerController
{
    /** @var ConsentFriend $consentfriend */
    public $consentfriend;

    /**
     * {@inheritDoc}
     */
    public function initialize()
    {
        $path = $this->modx->getOption('consentfriend.core_path', null, $this->modx->getOption('core_path') . 'components/consentfriend/');
        $consentfriend = $this->modx->getService('consentfriend', 'ConsentFriend', $path . 'model/consentfriend/', [
            'core_path' => $path
        ]);
        // Without the dependencies, getService returns an empty class, see the class file. The page shows an error message then.
        if (!$consentfriend instanceof \TreehillStudio\ConsentFriend\ConsentFriend) {
            $this->modx->lexicon->load('consentfriend:default');
            $this->failure($this->modx->lexicon('consentfriend.err_dependencies'));
            return;
        }
        $this->consentfriend = $consentfriend;
        $this->consentfriend->ConsentFriend();

        parent::initialize();
    }

    /**
     * {@inheritDoc}
     */
    public function loadCustomCssJs()
    {
        $assetsUrl = $this->consentfriend->getOption('assetsUrl');
        $jsUrl = $this->consentfriend->getOption('jsUrl') . 'mgr/';
        $jsSourceUrl = $assetsUrl . '../../../source/js/mgr/';
        $cssUrl = $this->consentfriend->getOption('cssUrl') . 'mgr/';
        $cssSourceUrl = $assetsUrl . '../../../source/css/mgr/';
        $nodeUrl = $assetsUrl . '../../../node_modules/';

        if ($this->consentfriend->getOption('debug') && ($assetsUrl != MODX_ASSETS_URL . 'components/consentfriend/')) {
            $this->addCss($cssSourceUrl . 'consentfriend.css?v=v' . $this->consentfriend->version);
            $this->addJavascript($jsSourceUrl . 'consentfriend.js?v=v' . $this->consentfriend->version);
            $this->addJavascript($jsSourceUrl . 'helper/combo.js?v=v' . $this->consentfriend->version);
            $this->addJavascript($jsSourceUrl . 'helper/util.js?v=v' . $this->consentfriend->version);
            $this->addJavascript($jsSourceUrl . 'widgets/home.panel.js?v=v' . $this->consentfriend->version);
            $this->addJavascript($jsSourceUrl . 'widgets/services.grid.js?v=v' . $this->consentfriend->version);
            $this->addJavascript($jsSourceUrl . 'widgets/purposes.grid.js?v=v' . $this->consentfriend->version);
            $this->addJavascript($jsSourceUrl . 'widgets/contexts.grid.js?v=v' . $this->consentfriend->version);
            $this->addJavascript($jsSourceUrl . 'widgets/statistics.panel.js?v=v' . $this->consentfriend->version);
            $this->addJavascript($jsSourceUrl . 'widgets/widget.grid.js?v=v' . $this->consentfriend->version);
            $this->addJavascript($jsSourceUrl . 'widgets/statistics.grid.js?v=v' . $this->consentfriend->version);
            $this->addJavascript($nodeUrl . 'chart.js/dist/chart.umd.js?v=v' . $this->consentfriend->version);
            $this->addJavascript(MODX_MANAGER_URL . 'assets/modext/widgets/core/modx.grid.settings.js');
            $this->addJavascript($jsSourceUrl . 'widgets/settings.panel.js?v=v' . $this->consentfriend->version);
            $this->addLastJavascript($jsSourceUrl . 'sections/home.js?v=v' . $this->consentfriend->version);
        } else {
            $this->addCss($cssUrl . 'consentfriend.min.css?v=v' . $this->consentfriend->version);
            $this->addJavascript(MODX_MANAGER_URL . 'assets/modext/widgets/core/modx.grid.settings.js');
            $this->addLastJavascript($jsUrl . 'consentfriend.min.js?v=v' . $this->consentfriend->version);
        }
        $this->addHtml('<script type="text/javascript">
        Ext.onReady(function() {
            MODx.config.help_url = "https://docs.treehillstudio.de/en/consentfriend/";
            ConsentFriend.config = ' . json_encode($this->consentfriend->getManagerOptions(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . ';
            MODx.load({xtype: "consentfriend-page-home"});
        });
        </script>');
    }

    /**
     * {@inheritDoc}
     * @return string[]
     */
    public function getLanguageTopics()
    {
        return ['core:setting', 'consentfriend:default'];
    }

    /**
     * {@inheritDoc}
     * @param array $scriptProperties
     */
    public function process(array $scriptProperties = [])
    {
    }

    /**
     * {@inheritDoc}
     * @return string|null
     */
    public function getPageTitle(): ?string
    {
        return $this->modx->lexicon('consentfriend');
    }

    /**
     * {@inheritDoc}
     * @return string
     */
    public function getTemplateFile()
    {
        return $this->consentfriend ? $this->consentfriend->getOption('templatesPath') . 'home.tpl' : '';
    }
}
