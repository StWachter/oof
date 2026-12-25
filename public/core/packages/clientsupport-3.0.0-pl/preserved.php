<?php return array (
  '142c0fc7e7653c02face5f53c5feced3' => 
  array (
    'criteria' => 
    array (
      'name' => 'clientsupport',
    ),
    'object' => 
    array (
      'name' => 'clientsupport',
      'path' => '{core_path}components/clientsupport/',
      'assets_path' => '{assets_path}components/clientsupport/',
    ),
  ),
  'b651236f336756d389f49ce423166859' => 
  array (
    'criteria' => 
    array (
      'key' => 'clientsupport.email_to',
    ),
    'object' => 
    array (
      'key' => 'clientsupport.email_to',
      'value' => 'support@quadro-system.de',
      'xtype' => 'textfield',
      'namespace' => 'clientsupport',
      'area' => 'general',
      'editedon' => '2019-07-23 11:11:03',
    ),
  ),
  'c475734ca25f54eb73b5bc43fc0249c9' => 
  array (
    'criteria' => 
    array (
      'key' => 'clientsupport.email_from',
    ),
    'object' => 
    array (
      'key' => 'clientsupport.email_from',
      'value' => '',
      'xtype' => 'textfield',
      'namespace' => 'clientsupport',
      'area' => 'general',
      'editedon' => '0000-00-00 00:00:00',
    ),
  ),
  'daf40ab0468efe4ec16ea97cb85c016f' => 
  array (
    'criteria' => 
    array (
      'key' => 'clientsupport.email_from_name',
    ),
    'object' => 
    array (
      'key' => 'clientsupport.email_from_name',
      'value' => '',
      'xtype' => 'textfield',
      'namespace' => 'clientsupport',
      'area' => 'general',
      'editedon' => '0000-00-00 00:00:00',
    ),
  ),
  'd34124f3d82e0e58ab8cecdf6fdda784' => 
  array (
    'criteria' => 
    array (
      'key' => 'clientsupport.email_tpl',
    ),
    'object' => 
    array (
      'key' => 'clientsupport.email_tpl',
      'value' => '',
      'xtype' => 'textfield',
      'namespace' => 'clientsupport',
      'area' => 'general',
      'editedon' => '0000-00-00 00:00:00',
    ),
  ),
  '6f15da22208a27112a520b58591f2ea3' => 
  array (
    'criteria' => 
    array (
      'key' => 'clientsupport.ticket_system',
    ),
    'object' => 
    array (
      'key' => 'clientsupport.ticket_system',
      'value' => '',
      'xtype' => 'clientsupport-combo-ticket-systems',
      'namespace' => 'clientsupport',
      'area' => 'general',
      'editedon' => '0000-00-00 00:00:00',
    ),
  ),
  '6a84b347f8d85f3b38c822c142998a90' => 
  array (
    'criteria' => 
    array (
      'key' => 'clientsupport.custom_icon',
    ),
    'object' => 
    array (
      'key' => 'clientsupport.custom_icon',
      'value' => '',
      'xtype' => 'textfield',
      'namespace' => 'clientsupport',
      'area' => 'general',
      'editedon' => '0000-00-00 00:00:00',
    ),
  ),
  '2e2bb6c96a933dbbdfd7f267098ef264' => 
  array (
    'criteria' => 
    array (
      'text' => 'clientsupport.menu',
    ),
    'object' => 
    array (
      'text' => 'clientsupport.menu',
      'parent' => 'usernav',
      'action' => '',
      'description' => 'clientsupport.menu_desc',
      'icon' => '<i class="icon-info-circle icon icon-2x clientsupport-icon"></i>',
      'menuindex' => 0,
      'params' => '',
      'handler' => 'ClientSupport.supportWindow(); return false;',
      'permissions' => '',
      'namespace' => 'clientsupport',
    ),
  ),
  '6831b9ab238526c14b73d0be07eff1b9' => 
  array (
    'criteria' => 
    array (
      'category' => 'ClientSupport',
    ),
    'object' => 
    array (
      'id' => 21,
      'parent' => 0,
      'category' => 'ClientSupport',
      'rank' => 0,
    ),
  ),
  '95f9f8e79547a01bbae9540099e64cec' => 
  array (
    'criteria' => 
    array (
      'name' => 'ClientSupport',
    ),
    'object' => 
    array (
      'id' => 21,
      'source' => 0,
      'property_preprocess' => 0,
      'name' => 'ClientSupport',
      'description' => '',
      'editor_type' => 0,
      'category' => 21,
      'cache_type' => 0,
      'plugincode' => 'switch ($modx->event->name) {
    case \'OnManagerPageBeforeRender\':
        $clientsupport = $modx->getService(\'clientsupport\', \'ClientSupport\', $modx->getOption(\'clientsupport.core_path\', null, $modx->getOption(\'core_path\').\'components/clientsupport/\').\'model/clientsupport/\', array());
        if (!($clientsupport instanceof ClientSupport)) {
            return;
        }
        $assetsUrl = $modx->getOption(\'clientsupport.assets_url\', null, $modx->getOption(\'assets_url\', null, MODX_ASSETS_URL).\'components/clientsupport/\');

        if ($modx->user) {
            $name = $modx->user->get(\'username\');
            $email = \'\';
            $profile = $modx->user->getOne(\'Profile\');
            if ($profile) {
                $name = $profile->get(\'fullname\');
                $email = $profile->get(\'email\');
            }
        }
        $modx->regClientStartupHTMLBlock(\'<script type="text/javascript">
        Ext.onReady(function() {
            ClientSupport.config = \'.$modx->toJSON($clientsupport->options).\';
            ClientSupport.config.user_name = "\'.$name.\'";
            ClientSupport.config.user_email = "\'.$email.\'";
            ClientSupport.config.connector_url = "\'.$clientsupport->options[\'connectorUrl\'].\'";
            ClientSupport.config.ticket_system = "\'.$modx->getOption(\'clientsupport.ticket_system\', null, \'\').\'";
            ClientSupport.config.custom_icon = "\'.$modx->getOption(\'clientsupport.custom_icon\', null, \'\').\'";
            
            if (ClientSupport.config.ticket_system.length) {
                Ext.get("limenu-clientsupport.menu")
                    .addClass("brand-custom brand-" + ClientSupport.config.ticket_system)
            } else if (ClientSupport.config.custom_icon.length) {
                Ext.get("limenu-clientsupport.menu")
                    .addClass("icon-custom")
                    .setStyle("background-image", "url("+MODx.config.base_url+ClientSupport.config.custom_icon+")");
            } else {
                Ext.get("limenu-clientsupport.menu").addClass("brand-default");
            }
        });
        </script>\');
        $modx->regClientCSS($assetsUrl.\'css/mgr.css\');
        // Add custom styling for modx3
        $version = $modx->getVersionData();
        if ($version[\'version\'] == 3) {
            $modx->regClientCSS($assetsUrl.\'css/mgr-modx3.css\');
        }
        $modx->regClientStartupScript($assetsUrl.\'js/mgr/clientsupport.js\');

        $modx->controller->addLexiconTopic(\'clientsupport:default\');
        break;
}
return;',
      'locked' => 0,
      'properties' => 'a:0:{}',
      'disabled' => 0,
      'moduleguid' => '',
      'static' => 0,
      'static_file' => '',
      'content' => 'switch ($modx->event->name) {
    case \'OnManagerPageBeforeRender\':
        $clientsupport = $modx->getService(\'clientsupport\', \'ClientSupport\', $modx->getOption(\'clientsupport.core_path\', null, $modx->getOption(\'core_path\').\'components/clientsupport/\').\'model/clientsupport/\', array());
        if (!($clientsupport instanceof ClientSupport)) {
            return;
        }
        $assetsUrl = $modx->getOption(\'clientsupport.assets_url\', null, $modx->getOption(\'assets_url\', null, MODX_ASSETS_URL).\'components/clientsupport/\');

        if ($modx->user) {
            $name = $modx->user->get(\'username\');
            $email = \'\';
            $profile = $modx->user->getOne(\'Profile\');
            if ($profile) {
                $name = $profile->get(\'fullname\');
                $email = $profile->get(\'email\');
            }
        }
        $modx->regClientStartupHTMLBlock(\'<script type="text/javascript">
        Ext.onReady(function() {
            ClientSupport.config = \'.$modx->toJSON($clientsupport->options).\';
            ClientSupport.config.user_name = "\'.$name.\'";
            ClientSupport.config.user_email = "\'.$email.\'";
            ClientSupport.config.connector_url = "\'.$clientsupport->options[\'connectorUrl\'].\'";
            ClientSupport.config.ticket_system = "\'.$modx->getOption(\'clientsupport.ticket_system\', null, \'\').\'";
            ClientSupport.config.custom_icon = "\'.$modx->getOption(\'clientsupport.custom_icon\', null, \'\').\'";
            
            if (ClientSupport.config.ticket_system.length) {
                Ext.get("limenu-clientsupport.menu")
                    .addClass("brand-custom brand-" + ClientSupport.config.ticket_system)
            } else if (ClientSupport.config.custom_icon.length) {
                Ext.get("limenu-clientsupport.menu")
                    .addClass("icon-custom")
                    .setStyle("background-image", "url("+MODx.config.base_url+ClientSupport.config.custom_icon+")");
            } else {
                Ext.get("limenu-clientsupport.menu").addClass("brand-default");
            }
        });
        </script>\');
        $modx->regClientCSS($assetsUrl.\'css/mgr.css\');
        // Add custom styling for modx3
        $version = $modx->getVersionData();
        if ($version[\'version\'] == 3) {
            $modx->regClientCSS($assetsUrl.\'css/mgr-modx3.css\');
        }
        $modx->regClientStartupScript($assetsUrl.\'js/mgr/clientsupport.js\');

        $modx->controller->addLexiconTopic(\'clientsupport:default\');
        break;
}
return;',
    ),
  ),
  '9e8905e0ef9b0c7e6fb6f76a969a134d' => 
  array (
    'criteria' => 
    array (
      'pluginid' => 21,
      'event' => 'OnManagerPageBeforeRender',
    ),
    'object' => 
    array (
      'pluginid' => 21,
      'event' => 'OnManagerPageBeforeRender',
      'priority' => 0,
      'propertyset' => 0,
    ),
  ),
);