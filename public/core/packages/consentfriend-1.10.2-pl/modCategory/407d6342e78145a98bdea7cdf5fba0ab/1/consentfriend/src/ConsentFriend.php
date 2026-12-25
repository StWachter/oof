<?php
/**
 * ConsentFriend
 *
 * Copyright 2020-2026 by Thomas Jakobi <office@treehillstudio.com>
 *
 * @package consentfriend
 * @subpackage classfile
 */

namespace TreehillStudio\ConsentFriend;

use ConsentfriendLogs;
use ConsentfriendPurposes;
use ConsentfriendServicePurposes;
use ConsentfriendServices;
use Jaybizzle\CrawlerDetect\CrawlerDetect;
use modManagerController;
use modRestResponse;
use modTransportPackage;
use modTransportProvider;
use modX;
use Psr\Http\Message\ResponseInterface;
use TreehillStudio\ConsentFriend\Helper\GeoIP;
use TreehillStudio\ConsentFriend\Helper\IpAnonymizer;
use TreehillStudio\ConsentFriend\Helper\Parse;
use xPDO;
use xPDOCacheManager;

/**
 * Class ConsentFriend
 */
class ConsentFriend
{
    /**
     * The system settings (without namespace prefix), that contain secrets and are not exported/imported in the manager
     */
    const SECRET_SETTINGS = ['mmdb_account_id', 'mmdb_license_key', 'cronjob_id'];

    /**
     * A reference to the modX instance
     * @var modX $modx
     */
    public $modx;

    /**
     * The namespace
     * @var string $namespace
     */
    public $namespace = 'consentfriend';

    /**
     * The package name
     * @var string $packageName
     */
    public $packageName = 'ConsentFriend';

    /**
     * The version
     * @var string $version
     */
    public $version = '1.10.2';

    /**
     * The class options
     * @var array $options
     */
    public $options = [];

    /**
     * The cache options
     * @var array $cacheOptions
     */
    public $cacheOptions;

    /**
     * A reference to the GeoIP instance
     * @var GeoIP $geoip
     */
    public $geoip;

    /**
     * @var Parse $parse
     */
    public $parse = null;

    /**
     * ConsentFriend constructor
     *
     * @param modX $modx A reference to the modX instance.
     * @param array $options An array of options. Optional.
     */
    public function __construct(modX &$modx, $options = [])
    {
        $this->modx =& $modx;

        $corePath = $this->getOption('core_path', $options, $this->modx->getOption('core_path', null, MODX_CORE_PATH) . 'components/' . $this->namespace . '/');
        $assetsPath = $this->getOption('assets_path', $options, $this->modx->getOption('assets_path', null, MODX_ASSETS_PATH) . 'components/' . $this->namespace . '/');
        $assetsUrl = $this->getOption('assets_url', $options, $this->modx->getOption('assets_url', null, MODX_ASSETS_URL) . 'components/' . $this->namespace . '/');
        $modxversion = $this->modx->getVersionData();

        // Load some default paths for easier management
        $this->options = array_merge([
            'namespace' => $this->namespace,
            'version' => $this->version,
            'corePath' => $corePath,
            'modelPath' => $corePath . 'model/',
            'vendorPath' => $corePath . 'vendor/',
            'chunksPath' => $corePath . 'elements/chunks/',
            'pagesPath' => $corePath . 'elements/pages/',
            'snippetsPath' => $corePath . 'elements/snippets/',
            'pluginsPath' => $corePath . 'elements/plugins/',
            'controllersPath' => $corePath . 'controllers/',
            'processorsPath' => $corePath . 'processors/',
            'templatesPath' => $corePath . 'templates/',
            'databasePath' => $corePath . 'elements/mmdb/',
            'assetsPath' => $assetsPath,
            'assetsUrl' => $assetsUrl,
            'jsUrl' => $assetsUrl . 'js/',
            'cssUrl' => $assetsUrl . 'css/',
            'imagesUrl' => $assetsUrl . 'images/',
            'connectorUrl' => $assetsUrl . 'connector.php'
        ], $options);

        $this->cacheOptions = [
            xPDO::OPT_CACHE_KEY => $this->namespace,
            xPDO::OPT_CACHE_HANDLER => $this->modx->getOption('cache_resource_handler', null, $this->modx->getOption(xPDO::OPT_CACHE_HANDLER)),
            xPDO::OPT_CACHE_FORMAT => (integer)$this->modx->getOption('cache_resource_format', null, $this->modx->getOption(xPDO::OPT_CACHE_FORMAT, null, xPDOCacheManager::CACHE_PHP)),
        ];

        $lexicon = $this->modx->getService('lexicon', 'modLexicon');
        $lexicon->load($this->namespace . ':default');

        $this->packageName = $this->modx->lexicon('consentfriend');

        $this->modx->addPackage($this->namespace, $this->getOption('modelPath'));

        // Add default options
        $this->options = array_merge($this->options, [
            'debug' => $this->getBooleanOption('debug', [], false),
            'modxversion' => $modxversion['version'],
            'is_admin' => $this->modx->user && $this->modx->context && ($modx->hasPermission('settings') || $modx->hasPermission($this->namespace . '_settings')),
            'canManage' => $this->modx->user && $this->modx->context && $modx->hasPermission($this->namespace . '_manage'),
            'check' => $this->getBooleanOption('check', [], false),
            'enable' => $this->getBooleanOption('enable', [], true),
            'logUsage' => $this->getBooleanOption('log_usage', [], false),
            'useContexts' => $this->getBooleanOption('use_contexts', [], false),
            'elementID' => $this->modx->getOption($this->namespace . '.element_id', null, 'consentfriend'),
            'noAutoLoad' => $this->getBooleanOption('no_autoLoad', [], false),
            'htmlTexts' => $this->getBooleanOption('html_texts', [], false),
            'embedded' => $this->getBooleanOption('embedded', [], false),
            'groupByPurpose' => $this->getBooleanOption('group_by_purpose', [], true),
            'storageMethod' => $this->modx->getOption($this->namespace . '.storage_method', null, 'cookie'),
            'cookieName' => $this->modx->getOption($this->namespace . '.cookie_name', null, 'consentfriend'),
            'cookieExpiresAfterDays' => (int)$this->modx->getOption($this->namespace . '.cookie_expires_after_days', null, '365'),
            'cookieDomain' => $this->modx->getOption($this->namespace . '.cookie_domain', null, ''),
            'privacyPolicyId' => $this->modx->getOption($this->namespace . '.privacy_policy_id', null, $modx->getOption('site_start'), true),
            'default' => $this->getBooleanOption('default', [], false),
            'mustConsent' => $this->getBooleanOption('must_consent', [], false),
            'acceptAll' => $this->getBooleanOption('accept_all', [], true),
            'hideDeclineAll' => $this->getBooleanOption('hide_decline_all', [], false),
            'hideLearnMore' => $this->getBooleanOption('hide_learn_more', [], false),
            'hideLearnMoreRequiredOnly' => $this->getBooleanOption('hide_learn_more_required_only', [], false),
            'noticeAsModal' => $this->getBooleanOption('notice_as_modal', [], false),
            'hidePoweredBy' => $this->getBooleanOption('hide_powered_by', [], true),
            'theme' => $this->modx->getOption($this->namespace . '.theme', null, ''),
            'mmdbAccountId' => $this->modx->getOption($this->namespace . '.mmdb_account_id', null, '', true),
            'mmdbLicenseKey' => $this->modx->getOption($this->namespace . '.mmdb_license_key', null, '', true),
            'mmdbDatabase' => $this->getExplodeSeparatedOption('mmdb_database', [], 'GeoLite2-Country'),
            'mmdbRefresh' => (int)$this->modx->getOption($this->namespace . '.mmdb_refresh', null, '30', true),
            'cronjobId' => $this->modx->getOption($this->namespace . '.cronjob_id', null, '', true),
            'useCron' => $this->getBooleanOption('use_cron', [], false),
            'useGeoIP' => $this->getBooleanOption('use_geoip', [], false),
            'headScript' => $this->modx->getOption($this->namespace . '.head_script', null, 'ConsentFriendHeadScript', true),
        ]);

        if ($this->getOption('theme')) {
            $this->modx->setOption($this->namespace . '.css_url', $this->getOption('cssUrl') . 'web/consentfriend.' . $this->getOption('theme') . '.min.css');
        }
        if ($this->modx->getOption($this->namespace . '.css_url')) {
            $this->modx->setOption($this->namespace . '.js_url', $this->getOption('jsUrl') . 'web/consentfriend-no-css.js');
        } elseif (!$this->modx->getOption($this->namespace . '.js_url')) {
            $this->modx->setOption($this->namespace . '.js_url', $this->getOption('jsUrl') . 'web/consentfriend.js');
        }

        $versionHash = hash('crc32', $this->version);
        $this->options = array_merge($this->options, [
            'consentfriendCss' => $this->modx->getOption($this->namespace . '.css_url') ? $this->modx->getOption($this->namespace . '.css_url') . '?v=' . $versionHash : '',
            'consentfriendJs' => $this->modx->getOption($this->namespace . '.js_url') . '?v=' . $versionHash,
        ]);

        if ($this->getOption('useGeoIP') && $this->getOption('mmdbLicenseKey')) {
            $this->geoip = new GeoIP($this->modx, $this);
        }

        $this->parse = new Parse($this->modx);
    }

    /**
     * Get a local configuration option or a namespaced system setting by key.
     *
     * @param string $key The option key to search for.
     * @param array $options An array of options that override local options.
     * @param mixed $default The default value returned if the option is not found locally or as a
     * namespaced system setting; by default this value is null.
     * @return mixed The option value or the default value specified.
     */
    public function getOption($key, $options = [], $default = null)
    {
        $option = $default;
        if (!empty($key) && is_string($key)) {
            if ($options != null && array_key_exists($key, $options)) {
                $option = $options[$key];
            } elseif (array_key_exists($key, $this->options)) {
                $option = $this->options[$key];
            } elseif (array_key_exists("$this->namespace.$key", $this->modx->config)) {
                $option = $this->modx->getOption("$this->namespace.$key");
            }
        }
        return $option;
    }

    /**
     * Get the options, that are output in the manager javascript (ConsentFriend.config).
     * Only the options read by the manager javascript are output, so no secrets or server
     * paths are disclosed. Add an option here, if the manager javascript has to read it.
     *
     * @return array
     */
    public function getManagerOptions(): array
    {
        return array_intersect_key($this->options, array_flip([
            'assetsUrl',
            'canManage',
            'connectorUrl',
            'debug',
            'is_admin',
            'logUsage',
            'modxversion',
            'useContexts',
            'useGeoIP',
            'version',
        ]));
    }

    /**
     * Get Boolean Option
     *
     * @param string $key
     * @param array $options
     * @param mixed $default
     * @return bool
     */
    public function getBooleanOption($key, $options = [], $default = null)
    {
        $option = $this->getOption($key, $options, $default);
        return ($option === 'true' || $option === true || $option === '1' || $option === 1);
    }

    /**
     * Get an exploded and trimmed value.
     *
     * @param string $key
     * @param array $config
     * @param mixed $default
     * @return array
     */
    public function getExplodeSeparatedOption(string $key, array $config = [], $default = null): array
    {
        $option = $this->getOption($key, $config, $default);
        return ($option !== '') ? array_map('trim', explode(',', rtrim($option, " ,\t\n\r\0\x0B"))) : [];
    }

    /**
     * Get a lexicon key, if it is available. Otherwise return an empty string
     *
     * @param $key
     * @return string
     */
    private function lexicon($key)
    {
        return ($this->modx->lexicon($key) !== $key) ? $this->modx->lexicon($key) : '';
    }

    /**
     * Set a local configuration option.
     *
     * @param string $key The option key to be set.
     * @param mixed $value The value.
     */
    public function setOption(string $key, $value)
    {
        $this->options[$key] = $value;
    }

    /**
     * ConsentFriend License Check
     */
    public function ConsentFriend()
    {
        // Only run the license check, if we're in the manager
        if (!$this->modx->context || $this->modx->context->get('key') !== 'mgr') {
            return;
        }

        // Get the public key from the <namespace>.pub file contained in the package directory
        $check = false;
        $pubKeyFile = $this->getOption('corePath') . '.' . $this->namespace . '.pub';
        $pubTimestampFile = $this->getOption('corePath') . '.' . $this->namespace . '.ts';

        $key = file_exists($pubKeyFile) ? file_get_contents($pubKeyFile) : '';
        $host = $this->modx->getOption('http_host');
        $keySegments = explode('@@', $key);
        if (count($keySegments) !== 2) {
            $key = '';
            $check = true;
        } else {
            list($host, $key) = $keySegments;
        }
        if ($host !== $this->modx->getOption('http_host')) {
            $check = true;
        }

        $timestamp = file_exists($pubTimestampFile) ? file_get_contents($pubTimestampFile) : false;
        if (!$timestamp ||
            $timestamp < strtotime('-1 week') ||
            $timestamp > time()) {
            $check = true;
        }

        if ($check) {
            $provider = false;
            $c = $this->modx->newQuery('transport.modTransportPackage');
            $c->where([
                'signature:LIKE' => $this->namespace . '-%',
            ]);
            $c->sortby('installed', 'DESC');
            $c->limit(1);
            $package = $this->modx->getObject('transport.modTransportPackage', $c);
            if ($package instanceof modTransportPackage || $package instanceof \MODX\Revolution\Transport\modTransportPackage) {
                $provider = $package->getOne('Provider');
            }
            if (!$provider) {
                $provider = $this->modx->getObject('transport.modTransportProvider', [
                    'service_url' => 'https://rest.modmore.com/'
                ]);
            }
            $warnMessage = '';
            if ($provider instanceof modTransportProvider || $provider instanceof \MODX\Revolution\Transport\modTransportProvider) {
                $this->modx->setOption('contentType', 'default');
                $params = [
                    'key' => $key,
                    'package' => $this->namespace,
                ];
                // Validate the license
                /** @var modRestResponse|ResponseInterface $response */
                $response = $provider->request('license', 'GET', $params);
                if ($response) {
                    $xml = ($response instanceof modRestResponse) ? $response->toXml() : simplexml_load_string($response->getBody()->getContents());
                    $valid = (int)$xml->valid;
                    if ($valid) {
                        // Install a new public key if available
                        $updatePublicKey = (bool)$xml->update_pubkey;
                        if ($updatePublicKey) {
                            file_put_contents($pubKeyFile, $this->modx->getOption('http_host') . '@@' . $xml->pubkey);
                        }
                        file_put_contents($pubTimestampFile, time());
                        return;
                    }

                    // Display some warnings, if the public key is invalid.
                    $message = (string)$xml->message;
                    $caseAge = (int)$xml->case_age;
                    $caseUrl = (string)$xml->case_url;
                    if (!$caseUrl) {
                        $warnMessage = "The $this->packageName license on this site is invalid.<br><br>Message: $message";
                    } elseif ($caseAge >= 7 || $caseAge == 0) {
                        $warnMessage = "The $this->packageName license on this site is invalid. Please click the button to correct the problem.<br>Message: $message";
                    } elseif ($caseAge >= 2) {
                        $warnMessage = "There is an issue with the $this->packageName license. Did your site recently moved to a new domain or was the license reset? Please click the button or contact your development team to correct the problem.";
                    }
                } else {
                    $caseUrl = '';
                    $warnMessage = "Unable to verify the $this->packageName license. The license check at the package provider did not run!";
                }
            } else {
                $caseUrl = '';
                $warnMessage = "Unable to verify the $this->packageName license. The package provider was not found!";
            }
            if ($warnMessage) {
                $this->modx->log(xPDO::LOG_LEVEL_ERROR, $warnMessage, '', $this->modx->lexicon($this->namespace));
                $jsString = function ($value) {
                    return substr(json_encode($value, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), 1, -1);
                };
                $caseUrlJs = $jsString($caseUrl);
                $titleJs = $jsString($this->packageName . ' ' . $this->version);
                $warnMessageJs = $jsString($warnMessage);
                $output = <<<HTML
    <script type="text/javascript">
        Ext.onReady(function(){
            const caseUrl = "$caseUrlJs";
            Ext.Msg.show({
                title: "$titleJs",
                msg: "$warnMessageJs",
                buttons: (caseUrl) ? { yes: "Fix the licence", no: "Cancel" } : { ok: "Ok" },
                icon: Ext.MessageBox.WARNING,
                minWidth: 250,
                maxWidth: 350,
                closable: false,
                fn: function(btn){
                    if (btn === "yes"){
                        let win = window.open(caseUrl, "_blank");
                        win.focus();
                    }
                }
            })
        });
    </script>
HTML;
                if ($this->modx->controller instanceof modManagerController) {
                    $this->modx->controller->addHtml($output);
                } else {
                    $this->modx->regClientHTMLBlock($output);
                }
            }
        }
    }

    /**
     * Prepends the configuration and the css/javascript at HEAD tag
     */
    public function addConsentFriend()
    {
        $config = [
            'version' => '1',
            'elementID' => $this->getOption('elementID'),
            'noAutoLoad' => (bool)$this->getOption('noAutoLoad'),
            'htmlTexts' => (bool)$this->getOption('htmlTexts'),
            'embedded' => (bool)$this->getOption('embedded'),
            'groupByPurpose' => (bool)$this->getOption('groupByPurpose'),
            'storageMethod' => $this->getOption('storageMethod'),
            'cookieName' => $this->getOption('cookieName'),
            'cookieExpiresAfterDays' => (int)$this->getOption('cookieExpiresAfterDays'),
            'cookieDomain' => $this->getOption('cookieDomain') ? $this->getOption('cookieDomain') : null,
            'default' => (bool)$this->getOption('default'),
            'mustConsent' => (bool)$this->getOption('mustConsent'),
            'acceptAll' => (bool)$this->getOption('acceptAll'),
            'hideDeclineAll' => $this->getOption('hideDeclineAll'),
            'hideLearnMore' => (bool)$this->getOption('hideLearnMore'),
            'noticeAsModal' => (bool)$this->getOption('noticeAsModal'),
            'poweredBy' => 'https://modmore.com/consentfriend',
            'disablePoweredBy' => (bool)$this->getOption('hidePoweredBy'),
            'additionalClass' => 'consentfriend',
            'lang' => $this->modx->getOption('cultureKey'),
            'theme' => $this->getOption('theme') ? $this->getOption('theme') : null,
        ];
        foreach ($config as $k => $v) {
            if (is_null($v)) {
                unset($config[$k]);
            }
        }

        $services = $this->getServices(true);
        $config['services'] = $services['services'];
        if ($services['requiredOnly']) {
            $config['acceptAll'] = false;
            $config['hideDeclineAll'] = true;
            if ($this->getOption('hideLearnMoreRequiredOnly')) {
                $config['hideLearnMore'] = true;
            }
        }
        $config['translations'] = $this->getTranslations($services['requiredOnly']);


        $link = '';
        if ($this->getOption('consentfriendCss')) {
            $link .= '<link rel="stylesheet" href="' . $this->getOption('consentfriendCss') . '">' . "\n";
        }

        $script = '';
        if ($this->getOption('consentfriendJs')) {
            // The config is inserted after parsing the chunk, so MODX tags in the config are not parsed
            $configToken = '__consentfriend_config_' . bin2hex(random_bytes(8)) . '__';
            $script = $this->parse->getChunk($this->getOption('headScript'), [
                'config' => $configToken,
                'scriptfile' => $this->getOption('consentfriendJs'),
            ]);
            $script = str_replace($configToken, $this->encodeConfig($config), $script);
        }

        // The tags are inserted case-insensitive and only once, so a head tag i.e. in an inline
        // script string or in a srcdoc attribute is not changed.
        $output = &$this->modx->resource->_output;
        if ($link) {
            // Emulate regClient for the stylesheet before the closing head tag. That is the last
            // closing head tag before the opening body tag, since a closing head tag in an inline
            // script string of the head is in front of it.
            $bodyPosition = preg_match('#<body(?:\s[^>]*)?>#i', $output, $body, PREG_OFFSET_CAPTURE) ? $body[0][1] : strlen($output);
            if (preg_match_all('#</head\s*>#i', substr($output, 0, $bodyPosition), $heads, PREG_OFFSET_CAPTURE)) {
                $headPosition = end($heads[0])[1];
                $output = substr_replace($output, $link . "\n", $headPosition, 0);
            }
        }
        if ($script) {
            // A callback is used, because the code can contain $ characters
            // Emulate regClient for the javascript at the start of the head
            $output = preg_replace_callback('#<head(?:\s[^>]*)?>#i', function ($match) use ($script) {
                return $match[0] . "\n" . $script;
            }, $output, 1);
        }
    }

    /**
     * Encode the ConsentFriend config as JavaScript object literal. The service
     * callbacks and the regular expression cookies are output as raw JavaScript.
     *
     * @param array $config
     * @return string
     */
    private function encodeConfig(array $config): string
    {
        $raw = [];
        $nonce = bin2hex(random_bytes(8));
        $toRaw = function ($code) use (&$raw, $nonce) {
            $token = '__consentfriend_' . $nonce . '_' . count($raw) . '__';
            // Keep a literal </script> in the code from closing the inline script tag
            $raw['"' . $token . '"'] = str_ireplace('</script', '<\/script', $code);
            return $token;
        };

        foreach ($config['services'] as &$service) {
            foreach (['callback', 'onInit', 'onAccept', 'onDecline'] as $key) {
                if (!empty($service[$key])) {
                    $service[$key] = $toRaw($this->replaceSettingTags($service[$key]));
                }
            }
            if (!empty($service['cookies'])) {
                foreach ($service['cookies'] as &$cookie) {
                    if (is_array($cookie)) {
                        if ($this->isRegularExpression($cookie[0])) {
                            $cookie[0] = $toRaw($cookie[0]);
                        }
                    } elseif ($this->isRegularExpression($cookie)) {
                        $cookie = $toRaw($cookie);
                    }
                }
                unset($cookie);
            }
        }
        unset($service);

        $flags = JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | (($this->getOption('debug')) ? JSON_PRETTY_PRINT : 0);
        return strtr(json_encode($config, $flags), $raw);
    }

    /**
     * Replace the system/context setting tags in the code
     *
     * @param string $code
     * @return string
     */
    private function replaceSettingTags(string $code): string
    {
        if (strpos($code, '[[++') === false) {
            return $code;
        }
        foreach ($this->modx->config as $key => $value) {
            if (is_string($value)) {
                // @todo better system setting parsing
                $code = str_replace('[[++' . $key . ']]', $value, $code);
            }
        }
        return $code;
    }

    /**
     * Get the ConsentFriend translations
     *
     * @param bool $requiredOnly
     * @return array
     */
    private function getTranslations($requiredOnly)
    {
        // The translations depend on the required only state of the services (that depends on the country and the
        // context) and on the context (the privacy policy url is generated in the current context)
        $cacheKey = $this->modx->getOption('cultureKey') . '_' . $this->modx->context->get('key') . '_' . (($requiredOnly) ? 'required' : 'all') . '/translations';
        $result = $this->modx->cacheManager->get($cacheKey, $this->cacheOptions);
        if (!$result || $this->getOption('debug')) {
            // Load the Klaro and the custom lexicon
            $this->modx->lexicon->load($this->namespace . ':web', $this->namespace . ':services');
            // The lexicon topics are loaded in the current culture (in the manager it is the manager language)
            if (file_exists($this->getOption('corePath') . 'lexicon/' . $this->modx->getOption('cultureKey', null, 'en') . '/custom.inc.php')) {
                $this->modx->lexicon->load($this->namespace . ':custom');
            }
            $result = [
                'zz' => [
                    'privacyPolicyUrl' => $this->modx->makeUrl($this->getOption('privacyPolicyId'), '', '', 'full')
                ],
                $this->modx->getOption('cultureKey') => [
                    'privacyPolicy' => [
                        'name' => $this->modx->lexicon('consentfriend.privacyPolicy.name'),
                        'text' => $this->modx->lexicon('consentfriend.privacyPolicy.text'),
                    ],
                    'consentModal' => ($requiredOnly) ? [
                        'title' => $this->modx->lexicon('consentfriend.consentModal.titleRequiredOnly'),
                        'description' => $this->modx->lexicon('consentfriend.consentModal.descriptionRequiredOnly'),
                    ] : [
                        'title' => $this->modx->lexicon('consentfriend.consentModal.title'),
                        'description' => $this->modx->lexicon('consentfriend.consentModal.description'),
                    ],
                    'consentNotice' => ($requiredOnly) ? [
                        'testing' => $this->modx->lexicon('consentfriend.consentNotice.testing'),
                        'changeDescription' => $this->modx->lexicon('consentfriend.consentNotice.changeDescriptionRequiredOnly'),
                        'description' => $this->modx->lexicon('consentfriend.consentNotice.descriptionRequiredOnly'),
                        'learnMore' => $this->modx->lexicon('consentfriend.consentNotice.learnMore'),
                    ] : [
                        'testing' => $this->modx->lexicon('consentfriend.consentNotice.testing'),
                        'changeDescription' => $this->modx->lexicon('consentfriend.consentNotice.changeDescription'),
                        'description' => $this->modx->lexicon('consentfriend.consentNotice.description'),
                        'learnMore' => $this->modx->lexicon('consentfriend.consentNotice.learnMore'),
                    ],
                    'purposes' => [
                        'functional' => [
                            'title' => $this->modx->lexicon('consentfriend.purposes.functional.title'),
                            'description' => $this->modx->lexicon('consentfriend.purposes.functional.description')
                        ],
                        'performance' => [
                            'title' => $this->modx->lexicon('consentfriend.purposes.performance.title'),
                            'description' => $this->modx->lexicon('consentfriend.purposes.performance.description')
                        ],
                        'marketing' => [
                            'title' => $this->modx->lexicon('consentfriend.purposes.marketing.title'),
                            'description' => $this->modx->lexicon('consentfriend.purposes.marketing.description')
                        ],
                        'advertising' => [
                            'title' => $this->modx->lexicon('consentfriend.purposes.advertising.title'),
                            'description' => $this->modx->lexicon('consentfriend.purposes.advertising.description')
                        ]
                    ],
                    'purposeItem' => [
                        'service' => $this->modx->lexicon('consentfriend.purposeItem.service'),
                        'services' => $this->modx->lexicon('consentfriend.purposeItem.services')
                    ],
                    'service' => [
                        'disableAll' => [
                            'title' => $this->modx->lexicon('consentfriend.service.disableAll.title'),
                            'description' => $this->modx->lexicon('consentfriend.service.disableAll.description')
                        ],
                        'optOut' => [
                            'title' => $this->modx->lexicon('consentfriend.service.optOut.title'),
                            'description' => $this->modx->lexicon('consentfriend.service.optOut.description')
                        ],
                        'required' => [
                            'title' => $this->modx->lexicon('consentfriend.service.required.title'),
                            'description' => $this->modx->lexicon('consentfriend.service.required.description')
                        ],
                        'purposes' => $this->modx->lexicon('consentfriend.service.purposes'),
                        'purpose' => $this->modx->lexicon('consentfriend.service.purpose')
                    ],
                    'contextualConsent' => [
                        'description' => $this->modx->lexicon('consentfriend.contextualConsent.description'),
                        'acceptOnce' => $this->modx->lexicon('consentfriend.contextualConsent.acceptOnce'),
                        'acceptAlways' => $this->modx->lexicon('consentfriend.contextualConsent.acceptAlways')
                    ],
                    'ok' => $this->modx->lexicon('consentfriend.ok'),
                    'save' => $this->modx->lexicon('consentfriend.save'),
                    'decline' => $this->modx->lexicon('consentfriend.decline'),
                    'close' => $this->modx->lexicon('consentfriend.close'),
                    'acceptAll' => $this->modx->lexicon('consentfriend.acceptAll'),
                    'acceptSelected' => ($requiredOnly) ? $this->modx->lexicon('consentfriend.ok') : $this->modx->lexicon('consentfriend.acceptSelected'),
                    'poweredBy' => $this->modx->lexicon('consentfriend.poweredBy')
                ]
            ];

            /** @var ConsentfriendPurposes[] $purposes */
            $purposes = $this->modx->getIterator('ConsentfriendPurposes', [
                'active' => true
            ]);
            foreach ($purposes as $purpose) {
                $purposeKey = $purpose->get('key');
                $purposeDescription = ($purpose->get('description')) ? $purpose->get('description') : $this->lexicon('consentfriend.purposes.' . $purposeKey . '.description');
                $purposeTitle = ($purpose->get('title')) ? $purpose->get('title') : $this->lexicon('consentfriend.purposes.' . $purposeKey . '.title');
                $purposeArray = [
                    'title' => ($purposeTitle) ?: $purposeKey
                ];
                if ($purposeDescription) {
                    $purposeArray['description'] = $purposeDescription;
                }
                $result[$this->modx->getOption('cultureKey')]['purposes'][$purposeKey] = $purposeArray;
            }

            $this->modx->cacheManager->set($cacheKey, $result, 0, $this->cacheOptions);
        }
        return $result;
    }

    /**
     * Get the ConsentFriend services
     *
     * @param bool $useGeoIP
     * @return array
     */
    public function getServices($useGeoIP = false)
    {
        if ($useGeoIP && $this->getOption('useGeoIP') && $this->geoip) {
            $countryIso = $this->geoip->getCountryIso($_SERVER['REMOTE_ADDR'] ?? '');
        } else {
            $countryIso = '';
        }

        // The version prefix invalidates services cached by an older version with a different format
        if ($this->getOption('useContexts')) {
            $cacheKey = $this->version . '/' . (($countryIso) ? $countryIso . '_' : '') . $this->modx->getOption('cultureKey') . '_' . $this->modx->context->get('key') . '/services';
        } else {
            $cacheKey = $this->version . '/' . (($countryIso) ? $countryIso . '_' : '') . $this->modx->getOption('cultureKey') . '/services';
        }
        $result = $this->modx->cacheManager->get($cacheKey, $this->cacheOptions);
        if (!$result || $this->getOption('debug')) {
            $result = [
                'services' => [],
                'requiredOnly' => true,
            ];

            // Load the Klaro and the custom lexicon
            $this->modx->lexicon->load($this->namespace . ':web', $this->namespace . ':services');
            // The lexicon topics are loaded in the current culture (in the manager it is the manager language)
            if (file_exists($this->getOption('corePath') . 'lexicon/' . $this->modx->getOption('cultureKey', null, 'en') . '/custom.inc.php')) {
                $this->modx->lexicon->load($this->namespace . ':custom');
            }

            $c = $this->modx->newQuery('ConsentfriendServices');
            $c->where(['ConsentfriendServices.active' => true]);
            $c->where(['Purpose.active' => true]);
            $c->distinct();
            $c->leftJoin('ConsentfriendServicePurposes', 'ServicePurposes');
            $c->leftJoin('ConsentfriendPurposes', 'Purpose', [
                'ServicePurposes.purpose_id = Purpose.id'
            ]);
            $c->sortby('ConsentfriendServices.sortindex');

            if ($this->getOption('useContexts')) {
                $c->leftJoin('ConsentfriendServiceContexts', 'ServiceContexts');
                $c->where([
                    'ServiceContexts.context_key' => $this->modx->context->get('key'),
                    'OR:ServiceContexts.context_key:IS' => null,
                ]);
            }

            /** @var ConsentfriendServices[] $services */
            $services = $this->modx->getIterator('ConsentfriendServices', $c);
            foreach ($services as $service) {
                if ($useGeoIP && $service->getOne('ServiceCountries', [
                        'service_id' => $service->get('id'),
                        'country_iso' => $countryIso
                    ])) {
                    $purposes = ['functional'];
                    $default = true;
                    $required = true;
                } else {
                    $purposes = [];
                    /** @var ConsentfriendServicePurposes[] $servicePurposes */
                    $servicePurposes = $service->getMany('ServicePurposes');
                    foreach ($servicePurposes as $servicePurpose) {
                        $purpose = $servicePurpose->getOne('Purpose');
                        // Skip removed and inactive purposes
                        if (!$purpose || !$purpose->get('active')) {
                            continue;
                        }
                        if ($purpose->get('key') !== 'functional') {
                            $result['requiredOnly'] = false;
                        }
                        $purposes[] = $purpose->get('key');
                    }
                    $default = $service->get('default') === true;
                    $required = $service->get('required') === true;
                }
                $cookies = json_decode($service->get('cookies'), true);
                $cookieArray = ($cookies) ? $this->getCookieArray($cookies) : [];
                $callback = (string)$service->get('callback');
                $onInit = (string)$service->get('on_init');
                $onAccept = (string)$service->get('on_accept');
                $onDecline = (string)$service->get('on_decline');

                $service = [
                    'name' => $service->get('name'),
                    'title' => ($service->get('title')) ? $service->get('title') : $this->lexicon('consentfriend.services.' . $service->get('name') . '.title'),
                    'description' => ($service->get('description')) ? $service->get('description') : $this->lexicon('consentfriend.services.' . $service->get('name') . '.description'),
                    'purposes' => $purposes,
                    'cookies' => $cookieArray,
                    'default' => $default,
                    'callback' => $callback,
                    'onInit' => $onInit,
                    'onAccept' => $onAccept,
                    'onDecline' => $onDecline,
                    'required' => $required,
                    'optOut' => $service->get('opt_out') === true,
                    'onlyOnce' => $service->get('only_once') === true,
                    'contextualConsentOnly' => $service->get('contextual_consent_only') === true
                ];
                foreach ($service as $k => $v) {
                    if ($v === '' || $v === false || $v === null || $v == []) {
                        unset($service[$k]);
                    }
                }
                $result['services'][] = $service;
            }
            $this->modx->cacheManager->set($cacheKey, $result, 0, $this->cacheOptions);
        }
        if (!$useGeoIP) {
            return $result['services'];
        } else {
            return $result;
        }
    }

    /**
     * Register the services code at the end of the body
     */
    public function addServices()
    {
        $c = $this->modx->newQuery('ConsentfriendServices');
        $c->where(['ConsentfriendServices.active' => true]);
        $c->where(['Purpose.active' => true]);
        $c->distinct();
        $c->leftJoin('ConsentfriendServicePurposes', 'ServicePurposes');
        $c->leftJoin('ConsentfriendPurposes', 'Purpose', [
            'ServicePurposes.purpose_id = Purpose.id'
        ]);
        $c->sortby('ConsentfriendServices.sortindex');

        if ($this->getOption('useContexts')) {
            $c->leftJoin('ConsentfriendServiceContexts', 'ServiceContexts');
            $c->where([
                'ServiceContexts.context_key' => $this->modx->context->get('key'),
                'OR:ServiceContexts.context_key:IS' => null,
            ]);
        }

        /** @var ConsentfriendServices[] $services */
        $services = $this->modx->getIterator('ConsentfriendServices', $c);
        foreach ($services as $service) {
            if ($service->get('code')) {
                $code = $this->replaceSettingTags($service->get('code'));
                $code = $this->transformCode($code, $service->get('name'));
                if ($service->get('code_section') == 1) {
                    $this->modx->regClientHTMLBlock($code);
                } else {
                    $this->modx->regClientStartupHTMLBlock($code);
                }
            }
        }

    }

    /**
     * Transform the script, link, img, source, iframe, video, audio and track tags of the
     * service code, so they are only executed/loaded after the consent is given.
     *
     * @param string $code
     * @param string $name
     * @return string
     */
    private function transformCode($code, $name)
    {
        $dataName = ' data-name="' . htmlspecialchars($name, ENT_QUOTES) . '"';
        // The attributes may contain quoted values with a > character
        return preg_replace_callback(
            '/<(script|link|img|source|iframe|video|audio|track)((?:\s(?:[^>"\']|"[^"]*"|\'[^\']*\')*)?)>/i',
            function ($matches) use ($dataName) {
                $tag = strtolower($matches[1]);
                $attributes = $matches[2];
                // Keep the closing slash of a self-closing tag at the end
                $selfClosing = '';
                if (preg_match('/\s*\/$/', $attributes, $slash)) {
                    $selfClosing = $slash[0];
                    $attributes = substr($attributes, 0, -strlen($selfClosing));
                }
                $found = [];
                switch ($tag) {
                    case 'script':
                        $attributes = $this->renameAttributes($attributes, ['type', 'src'], $found);
                        if (!in_array('type', $found)) {
                            $attributes = ' data-type="application/javascript"' . $attributes;
                        }
                        $attributes = ' type="text/plain"' . $attributes;
                        break;
                    case 'link':
                        $attributes = $this->renameAttributes($attributes, ['type', 'href'], $found);
                        if (!in_array('type', $found)) {
                            $attributes = ' data-type="text/css"' . $attributes;
                        }
                        break;
                    default:
                        // Klaro restores these attributes after the consent
                        $attributes = $this->renameAttributes($attributes, ['src', 'srcset', 'href', 'poster'], $found);
                        break;
                }
                return '<' . $matches[1] . $attributes . $dataName . $selfClosing . '>';
            },
            $code
        );
    }

    /**
     * Prefix the given attributes with data-, regardless of the quoting of the attribute value.
     *
     * @param string $attributes
     * @param array $names Lower case attribute names
     * @param array $found The lower case names of the renamed attributes
     * @return string
     */
    private function renameAttributes(string $attributes, array $names, array &$found): string
    {
        return preg_replace_callback(
            '/(\s+)([^\s=\/>"\']+)(\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+))?/',
            function ($matches) use ($names, &$found) {
                $name = strtolower($matches[2]);
                if (!in_array($name, $names, true)) {
                    return $matches[0];
                }
                $found[] = $name;
                return $matches[1] . 'data-' . $name . ($matches[3] ?? '');
            },
            $attributes
        );
    }

    /**
     * Log the usage of ConsentFriend in the frontend
     */
    public function logUsage()
    {
        $sessionKey = $_COOKIE[$this->modx->getOption('session_name', null, 'PHPSESSID', true)] ?? '';
        $crawlerDetect = new CrawlerDetect;

        $userIp = IpAnonymizer::anonymize($_SERVER['REMOTE_ADDR'] ?? '');
        $services = $_COOKIE[$this->getOption('cookie_name')] ?? '';
        $services = ($services) ? $this->getEnabledServices($services) : '';

        if ($sessionKey && $this->isValidSessionId($sessionKey) && !$crawlerDetect->isCrawler()) {
            /** @var ConsentfriendLogs $logEntry */
            $c = $this->modx->newQuery('ConsentfriendLogs');
            $c->where([[
                'session_key' => $sessionKey,
                'user_ip' => $userIp
            ], [
                'OR:services:=' => '',
                'user_ip' => $userIp,
                'first_visit:>=' => strtotime('-1 hour')
            ]]);
            $logEntry = $this->modx->getObject('ConsentfriendLogs', $c);
            $save = false;
            if (!$logEntry) {
                $logEntry = $this->modx->newObject('ConsentfriendLogs');
                $logEntry->fromArray([
                    'session_key' => $sessionKey,
                    'user_ip' => $userIp,
                    'user_agent' => $crawlerDetect->getUserAgent(),
                    'first_visit' => time(),
                    'services' => $services
                ]);
                $save = true;
            }
            if ($services && $logEntry->get('services') != $services) {
                $logEntry->fromArray([
                    'last_visit' => time(),
                    'services' => $services,
                    'user_agent' => $crawlerDetect->getUserAgent(),
                ]);
                $save = true;
            }
            if ($save) {
                $logEntry->save();
            }
        }
    }

    /**
     * @param $services
     * @return string
     */
    private function getEnabledServices($services)
    {
        $services = json_decode($services, true) ? json_decode($services, true) : [];
        $currentServices = $this->getServices(true);
        $enabledServices = [];
        foreach ($currentServices['services'] as $currentService) {
            if (($services[$currentService['name']] ?? '') || ($currentService['required'] ?? false)) {
                $enabledServices[$currentService['name']] = true;
            }
        }
        $enabledServices = json_encode($enabledServices);
        return $enabledServices;
    }

    /**
     * Check for a valid regular expression
     *
     * @param $string
     * @return bool
     */
    public function isRegularExpression($string)
    {
        set_error_handler(function () {
        }, E_WARNING);
        $isRegularExpression = preg_match($string, '') !== FALSE;
        restore_error_handler();
        return $isRegularExpression;
    }

    /**
     * Check for a valid session ID
     *
     * @param $sessionId
     * @return bool
     */
    public function isValidSessionId($sessionId)
    {
        return preg_match('/^[-,a-zA-Z0-9]{1,128}$/', $sessionId) == 1;
    }

    /**
     * @param $cookies
     * @return array
     */
    private function getCookieArray($cookies): array
    {
        $cookieArray = [];
        foreach ($cookies as $cookie) {
            // Regular expressions are output as raw JavaScript in encodeConfig
            $cookieString = $cookie['cookie'];
            $cookiePath = ($cookie['path']) ?: '';
            $cookieDomain = ($cookie['domain']) ?: '';
            if ($cookie['path'] || $cookie['domain']) {
                $cookieArray[] = [$cookieString, $cookiePath, $cookieDomain];
            } else {
                $cookieArray[] = $cookieString;
            }
        }
        return $cookieArray;
    }
}
