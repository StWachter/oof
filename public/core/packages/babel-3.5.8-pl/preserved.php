<?php return array (
  '8fecbebdd6a8830f8b9e96929c053db7' => 
  array (
    'criteria' => 
    array (
      'name' => 'babel',
    ),
    'object' => 
    array (
      'name' => 'babel',
      'path' => '{core_path}components/babel/',
      'assets_path' => '{assets_path}components/babel/',
    ),
  ),
  '32531294f8c26b92a0b29e6e476e6fa1' => 
  array (
    'criteria' => 
    array (
      'key' => 'babel.debug',
    ),
    'object' => 
    array (
      'key' => 'babel.debug',
      'value' => '0',
      'xtype' => 'combo-boolean',
      'namespace' => 'babel',
      'area' => 'system',
      'editedon' => '0000-00-00 00:00:00',
    ),
  ),
  '62bc6dd92453022977b36a4211dc6c06' => 
  array (
    'criteria' => 
    array (
      'key' => 'babel.contextKeys',
    ),
    'object' => 
    array (
      'key' => 'babel.contextKeys',
      'value' => 'de,en',
      'xtype' => 'textfield',
      'namespace' => 'babel',
      'area' => 'common',
      'editedon' => '2021-11-03 12:00:32',
    ),
  ),
  'b64e801fba5dee4cd4da5d498caea97a' => 
  array (
    'criteria' => 
    array (
      'key' => 'babel.restrictToGroup',
    ),
    'object' => 
    array (
      'key' => 'babel.restrictToGroup',
      'value' => '1',
      'xtype' => 'combo-boolean',
      'namespace' => 'babel',
      'area' => 'system',
      'editedon' => '0000-00-00 00:00:00',
    ),
  ),
  'dee573d362fea543609489d8e302910f' => 
  array (
    'criteria' => 
    array (
      'key' => 'babel.displayText',
    ),
    'object' => 
    array (
      'key' => 'babel.displayText',
      'value' => 'language',
      'xtype' => 'textfield',
      'namespace' => 'babel',
      'area' => 'system',
      'editedon' => '0000-00-00 00:00:00',
    ),
  ),
  '7a96028c63d9b4f42341ea25bb35ddea' => 
  array (
    'criteria' => 
    array (
      'key' => 'babel.babelTvName',
    ),
    'object' => 
    array (
      'key' => 'babel.babelTvName',
      'value' => 'babelLanguageLinks',
      'xtype' => 'textfield',
      'namespace' => 'babel',
      'area' => 'common',
      'editedon' => '0000-00-00 00:00:00',
    ),
  ),
  'bffadd8c870c4b9e7cd9139c62d33755' => 
  array (
    'criteria' => 
    array (
      'key' => 'babel.syncTvs',
    ),
    'object' => 
    array (
      'key' => 'babel.syncTvs',
      'value' => '',
      'xtype' => 'textfield',
      'namespace' => 'babel',
      'area' => 'common',
      'editedon' => '0000-00-00 00:00:00',
    ),
  ),
  'eff4b7872e05bb944296630d171a205c' => 
  array (
    'criteria' => 
    array (
      'category' => 'Babel',
    ),
    'object' => 
    array (
      'id' => 35,
      'parent' => 0,
      'category' => 'Babel',
      'rank' => 0,
    ),
  ),
  '2df7bd8af2f8461ec8df536509f7fbc4' => 
  array (
    'criteria' => 
    array (
      'name' => 'tplBabellink',
    ),
    'object' => 
    array (
      'id' => 25,
      'source' => 0,
      'property_preprocess' => 0,
      'name' => 'tplBabellink',
      'description' => '',
      'editor_type' => 0,
      'category' => 35,
      'cache_type' => 0,
      'snippet' => '<li>
    <a href="[[+url]]" class="[[+cultureKey]][[+active:notempty=` [[+active]]`]]">
        [[+language]]
    </a>
</li>',
      'locked' => 0,
      'properties' => 'a:0:{}',
      'static' => 0,
      'static_file' => '',
      'content' => '<li>
    <a href="[[+url]]" class="[[+cultureKey]][[+active:notempty=` [[+active]]`]]">
        [[+language]]
    </a>
</li>',
    ),
  ),
  '69609dfbe2574f1fd00e5472b880da55' => 
  array (
    'criteria' => 
    array (
      'name' => 'tplBabellinkWrapper',
    ),
    'object' => 
    array (
      'id' => 26,
      'source' => 0,
      'property_preprocess' => 0,
      'name' => 'tplBabellinkWrapper',
      'description' => '',
      'editor_type' => 0,
      'category' => 35,
      'cache_type' => 0,
      'snippet' => '<ul>
    [[+babelLinks]]
</ul>',
      'locked' => 0,
      'properties' => 'a:0:{}',
      'static' => 0,
      'static_file' => '',
      'content' => '<ul>
    [[+babelLinks]]
</ul>',
    ),
  ),
  'f34f06d3078cec3be02382ed6d2944fb' => 
  array (
    'criteria' => 
    array (
      'name' => 'BabelLinks',
    ),
    'object' => 
    array (
      'id' => 77,
      'source' => 0,
      'property_preprocess' => 0,
      'name' => 'BabelLinks',
      'description' => 'Displays links to translated resources.',
      'editor_type' => 0,
      'category' => 35,
      'cache_type' => 0,
      'snippet' => '/**
 * BabelLinks
 *
 * @package babel
 * @subpackage snippet
 *
 * @var modX $modx
 * @var array $scriptProperties
 */

use mikrobi\\Babel\\Snippets\\BabelLinks;

$corePath = $modx->getOption(\'babel.core_path\', null, $modx->getOption(\'core_path\') . \'components/babel/\');
/** @var Babel $babel */
$babel = $modx->getService(\'babel\', Babel::class, $corePath . \'model/babel/\', [
    \'core_path\' => $corePath
]);

$snippet = new BabelLinks($modx, $scriptProperties);
if ($snippet instanceof mikrobi\\Babel\\Snippets\\BabelLinks) {
    return $snippet->execute();
}
return \'mikrobi\\Babel\\Snippets\\BabelLinks class not found\';',
      'locked' => 0,
      'properties' => 'a:11:{s:10:"resourceId";a:7:{s:4:"name";s:10:"resourceId";s:4:"desc";s:27:"babel.babellinks.resourceId";s:4:"type";s:9:"textfield";s:7:"options";s:0:"";s:5:"value";s:0:"";s:7:"lexicon";s:16:"babel:properties";s:4:"area";s:0:"";}s:3:"tpl";a:7:{s:4:"name";s:3:"tpl";s:4:"desc";s:20:"babel.babellinks.tpl";s:4:"type";s:9:"textfield";s:7:"options";s:0:"";s:5:"value";s:12:"tplBabellink";s:7:"lexicon";s:16:"babel:properties";s:4:"area";s:0:"";}s:10:"wrapperTpl";a:7:{s:4:"name";s:10:"wrapperTpl";s:4:"desc";s:27:"babel.babellinks.wrapperTpl";s:4:"type";s:9:"textfield";s:7:"options";s:0:"";s:5:"value";s:0:"";s:7:"lexicon";s:16:"babel:properties";s:4:"area";s:0:"";}s:9:"activeCls";a:7:{s:4:"name";s:9:"activeCls";s:4:"desc";s:26:"babel.babellinks.activeCls";s:4:"type";s:9:"textfield";s:7:"options";s:0:"";s:5:"value";s:6:"active";s:7:"lexicon";s:16:"babel:properties";s:4:"area";s:0:"";}s:15:"showUnpublished";a:7:{s:4:"name";s:15:"showUnpublished";s:4:"desc";s:32:"babel.babellinks.showUnpublished";s:4:"type";s:13:"combo-boolean";s:7:"options";s:0:"";s:5:"value";b:0;s:7:"lexicon";s:16:"babel:properties";s:4:"area";s:0:"";}s:11:"showCurrent";a:7:{s:4:"name";s:11:"showCurrent";s:4:"desc";s:28:"babel.babellinks.showCurrent";s:4:"type";s:13:"combo-boolean";s:7:"options";s:0:"";s:5:"value";b:0;s:7:"lexicon";s:16:"babel:properties";s:4:"area";s:0:"";}s:15:"includeUnlinked";a:7:{s:4:"name";s:15:"includeUnlinked";s:4:"desc";s:32:"babel.babellinks.includeUnlinked";s:4:"type";s:13:"combo-boolean";s:7:"options";s:0:"";s:5:"value";b:0;s:7:"lexicon";s:16:"babel:properties";s:4:"area";s:0:"";}s:16:"ignoreSiteStatus";a:7:{s:4:"name";s:16:"ignoreSiteStatus";s:4:"desc";s:33:"babel.babellinks.ignoreSiteStatus";s:4:"type";s:13:"combo-boolean";s:7:"options";s:0:"";s:5:"value";b:0;s:7:"lexicon";s:16:"babel:properties";s:4:"area";s:0:"";}s:15:"restrictToGroup";a:7:{s:4:"name";s:15:"restrictToGroup";s:4:"desc";s:32:"babel.babellinks.restrictToGroup";s:4:"type";s:13:"combo-boolean";s:7:"options";s:0:"";s:5:"value";b:0;s:7:"lexicon";s:16:"babel:properties";s:4:"area";s:0:"";}s:7:"toArray";a:7:{s:4:"name";s:7:"toArray";s:4:"desc";s:24:"babel.babellinks.toArray";s:4:"type";s:13:"combo-boolean";s:7:"options";s:0:"";s:5:"value";b:0;s:7:"lexicon";s:16:"babel:properties";s:4:"area";s:0:"";}s:13:"toPlaceholder";a:7:{s:4:"name";s:13:"toPlaceholder";s:4:"desc";s:30:"babel.babellinks.toPlaceholder";s:4:"type";s:9:"textfield";s:7:"options";s:0:"";s:5:"value";s:0:"";s:7:"lexicon";s:16:"babel:properties";s:4:"area";s:0:"";}}',
      'moduleguid' => '',
      'static' => 0,
      'static_file' => '',
      'content' => '/**
 * BabelLinks
 *
 * @package babel
 * @subpackage snippet
 *
 * @var modX $modx
 * @var array $scriptProperties
 */

use mikrobi\\Babel\\Snippets\\BabelLinks;

$corePath = $modx->getOption(\'babel.core_path\', null, $modx->getOption(\'core_path\') . \'components/babel/\');
/** @var Babel $babel */
$babel = $modx->getService(\'babel\', Babel::class, $corePath . \'model/babel/\', [
    \'core_path\' => $corePath
]);

$snippet = new BabelLinks($modx, $scriptProperties);
if ($snippet instanceof mikrobi\\Babel\\Snippets\\BabelLinks) {
    return $snippet->execute();
}
return \'mikrobi\\Babel\\Snippets\\BabelLinks class not found\';',
    ),
  ),
  'e9fd67c719fad809fb98aefeda4f0e0f' => 
  array (
    'criteria' => 
    array (
      'name' => 'BabelTranslation',
    ),
    'object' => 
    array (
      'id' => 78,
      'source' => 0,
      'property_preprocess' => 0,
      'name' => 'BabelTranslation',
      'description' => 'Returns the id of a translated resource in a given context.',
      'editor_type' => 0,
      'category' => 35,
      'cache_type' => 0,
      'snippet' => '/**
 * BabelTranslation
 *
 * @package babel
 * @subpackage snippet
 *
 * @var modX $modx
 * @var array $scriptProperties
 */

use mikrobi\\Babel\\Snippets\\BabelTranslation;

$corePath = $modx->getOption(\'babel.core_path\', null, $modx->getOption(\'core_path\') . \'components/babel/\');
/** @var Babel $babel */
$babel = $modx->getService(\'babel\', Babel::class, $corePath . \'model/babel/\', [
    \'core_path\' => $corePath
]);

$snippet = new BabelTranslation($modx, $scriptProperties);
if ($snippet instanceof mikrobi\\Babel\\Snippets\\BabelTranslation) {
    return $snippet->execute();
}
return \'mikrobi\\Babel\\Snippets\\BabelTranslation class not found\';',
      'locked' => 0,
      'properties' => 'a:5:{s:10:"resourceId";a:7:{s:4:"name";s:10:"resourceId";s:4:"desc";s:33:"babel.babeltranslation.resourceId";s:4:"type";s:9:"textfield";s:7:"options";s:0:"";s:5:"value";s:0:"";s:7:"lexicon";s:16:"babel:properties";s:4:"area";s:0:"";}s:10:"contextKey";a:7:{s:4:"name";s:10:"contextKey";s:4:"desc";s:33:"babel.babeltranslation.contextKey";s:4:"type";s:9:"textfield";s:7:"options";s:0:"";s:5:"value";s:0:"";s:7:"lexicon";s:16:"babel:properties";s:4:"area";s:0:"";}s:10:"cultureKey";a:7:{s:4:"name";s:10:"cultureKey";s:4:"desc";s:33:"babel.babeltranslation.cultureKey";s:4:"type";s:9:"textfield";s:7:"options";s:0:"";s:5:"value";s:0:"";s:7:"lexicon";s:16:"babel:properties";s:4:"area";s:0:"";}s:15:"showUnpublished";a:7:{s:4:"name";s:15:"showUnpublished";s:4:"desc";s:38:"babel.babeltranslation.showUnpublished";s:4:"type";s:13:"combo-boolean";s:7:"options";s:0:"";s:5:"value";b:0;s:7:"lexicon";s:16:"babel:properties";s:4:"area";s:0:"";}s:13:"toPlaceholder";a:7:{s:4:"name";s:13:"toPlaceholder";s:4:"desc";s:36:"babel.babeltranslation.toPlaceholder";s:4:"type";s:9:"textfield";s:7:"options";s:0:"";s:5:"value";s:0:"";s:7:"lexicon";s:16:"babel:properties";s:4:"area";s:0:"";}}',
      'moduleguid' => '',
      'static' => 0,
      'static_file' => '',
      'content' => '/**
 * BabelTranslation
 *
 * @package babel
 * @subpackage snippet
 *
 * @var modX $modx
 * @var array $scriptProperties
 */

use mikrobi\\Babel\\Snippets\\BabelTranslation;

$corePath = $modx->getOption(\'babel.core_path\', null, $modx->getOption(\'core_path\') . \'components/babel/\');
/** @var Babel $babel */
$babel = $modx->getService(\'babel\', Babel::class, $corePath . \'model/babel/\', [
    \'core_path\' => $corePath
]);

$snippet = new BabelTranslation($modx, $scriptProperties);
if ($snippet instanceof mikrobi\\Babel\\Snippets\\BabelTranslation) {
    return $snippet->execute();
}
return \'mikrobi\\Babel\\Snippets\\BabelTranslation class not found\';',
    ),
  ),
  'cb0ae45d08ae3adce5450cd82dcacc58' => 
  array (
    'criteria' => 
    array (
      'name' => 'Babel',
    ),
    'object' => 
    array (
      'id' => 32,
      'source' => 0,
      'property_preprocess' => 0,
      'name' => 'Babel',
      'description' => 'Links and synchronizes multilingual resources.',
      'editor_type' => 0,
      'category' => 35,
      'cache_type' => 0,
      'plugincode' => '/**
 * Babel Plugin
 *
 * @package babel
 * @subpackage plugin
 *
 * @var modX $modx
 * @var array $scriptProperties
 */

$className = \'mikrobi\\Babel\\Plugins\\Events\\\\\' . $modx->event->name;

$corePath = $modx->getOption(\'babel.core_path\', null, $modx->getOption(\'core_path\') . \'components/babel/\');
/** @var Babel $babel */
$babel = $modx->getService(\'babel\', Babel::class, $corePath . \'model/babel/\', [
    \'core_path\' => $corePath
]);

if ($babel) {
    if (class_exists($className)) {
        $handler = new $className($modx, $scriptProperties);
        if (get_class($handler) == $className) {
            $handler->run();
        } else {
            $modx->log(xPDO::LOG_LEVEL_ERROR, $className . \' could not be initialized!\', \'\', \'Babel Plugin\');
        }
    } else {
        $modx->log(xPDO::LOG_LEVEL_ERROR, $className . \' was not found!\', \'\', \'Babel Plugin\');
    }
}

return;',
      'locked' => 0,
      'properties' => 'a:0:{}',
      'disabled' => 0,
      'moduleguid' => '',
      'static' => 0,
      'static_file' => '',
      'content' => '/**
 * Babel Plugin
 *
 * @package babel
 * @subpackage plugin
 *
 * @var modX $modx
 * @var array $scriptProperties
 */

$className = \'mikrobi\\Babel\\Plugins\\Events\\\\\' . $modx->event->name;

$corePath = $modx->getOption(\'babel.core_path\', null, $modx->getOption(\'core_path\') . \'components/babel/\');
/** @var Babel $babel */
$babel = $modx->getService(\'babel\', Babel::class, $corePath . \'model/babel/\', [
    \'core_path\' => $corePath
]);

if ($babel) {
    if (class_exists($className)) {
        $handler = new $className($modx, $scriptProperties);
        if (get_class($handler) == $className) {
            $handler->run();
        } else {
            $modx->log(xPDO::LOG_LEVEL_ERROR, $className . \' could not be initialized!\', \'\', \'Babel Plugin\');
        }
    } else {
        $modx->log(xPDO::LOG_LEVEL_ERROR, $className . \' was not found!\', \'\', \'Babel Plugin\');
    }
}

return;',
    ),
  ),
  '2ee55a9a31f027f1b0843b3c4262d4a7' => 
  array (
    'criteria' => 
    array (
      'pluginid' => 32,
      'event' => 'OnDocFormPrerender',
    ),
    'object' => 
    array (
      'pluginid' => 32,
      'event' => 'OnDocFormPrerender',
      'priority' => 0,
      'propertyset' => 0,
    ),
  ),
  '399e9e81415765256bcd9228d77eaf63' => 
  array (
    'criteria' => 
    array (
      'pluginid' => 32,
      'event' => 'OnDocFormSave',
    ),
    'object' => 
    array (
      'pluginid' => 32,
      'event' => 'OnDocFormSave',
      'priority' => 0,
      'propertyset' => 0,
    ),
  ),
  '4fe90b0d7168d01cdea6b4e1db974edf' => 
  array (
    'criteria' => 
    array (
      'pluginid' => 32,
      'event' => 'OnEmptyTrash',
    ),
    'object' => 
    array (
      'pluginid' => 32,
      'event' => 'OnEmptyTrash',
      'priority' => 0,
      'propertyset' => 0,
    ),
  ),
  'b8ea375e2e1d11dfa6983dc3fde34d3e' => 
  array (
    'criteria' => 
    array (
      'pluginid' => 32,
      'event' => 'OnContextRemove',
    ),
    'object' => 
    array (
      'pluginid' => 32,
      'event' => 'OnContextRemove',
      'priority' => 0,
      'propertyset' => 0,
    ),
  ),
  '85b79b0b18d697e05357068d59a35f36' => 
  array (
    'criteria' => 
    array (
      'pluginid' => 32,
      'event' => 'OnResourceDuplicate',
    ),
    'object' => 
    array (
      'pluginid' => 32,
      'event' => 'OnResourceDuplicate',
      'priority' => 0,
      'propertyset' => 0,
    ),
  ),
  '29e22beddad80cc7c01b4e2feaa15c04' => 
  array (
    'criteria' => 
    array (
      'pluginid' => 32,
      'event' => 'OnResourceSort',
    ),
    'object' => 
    array (
      'pluginid' => 32,
      'event' => 'OnResourceSort',
      'priority' => 0,
      'propertyset' => 0,
    ),
  ),
  'cef44582865499e2da7af2327d310688' => 
  array (
    'criteria' => 
    array (
      'pluginid' => 32,
      'event' => 'OnSiteRefresh',
    ),
    'object' => 
    array (
      'pluginid' => 32,
      'event' => 'OnSiteRefresh',
      'priority' => 0,
      'propertyset' => 0,
    ),
  ),
  'dc11571b13ae1b1abe3dc67ae2483d75' => 
  array (
    'criteria' => 
    array (
      'text' => 'babel',
    ),
    'object' => 
    array (
      'text' => 'babel',
      'parent' => 'components',
      'action' => 'index',
      'description' => 'babel.desc',
      'icon' => '',
      'menuindex' => 0,
      'params' => '',
      'handler' => '',
      'permissions' => '',
      'namespace' => 'babel',
    ),
  ),
);