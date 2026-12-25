<?php
// Findet den Core in public/ und aus public/setup/includes/ (UpgradeMODX kopiert diese Datei dorthin)
define('MODX_CORE_PATH', is_dir(__DIR__ . '/core/') ? __DIR__ . '/core/' : dirname(__DIR__, 2) . '/core/');
define('MODX_CONFIG_KEY', 'config');
?>