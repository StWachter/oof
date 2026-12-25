<?php
/**
 * ConsentFriend Widget
 *
 * @package consentfriend
 * @subpackage widget
 */

use TreehillStudio\ConsentFriend\Widgets\Widget;

$corePath = $modx->getOption('consentfriend.core_path', null, $modx->getOption('core_path') . 'components/consentfriend/');

$consentfriend = $modx->getService('consentfriend', 'ConsentFriend', $corePath . 'model/consentfriend/', [
    'core_path' => $corePath
]);

// Without the dependencies, getService returns an empty class, see the class file. The widget is hidden then.
if (!$consentfriend instanceof \TreehillStudio\ConsentFriend\ConsentFriend) {
    return '';
}

class StatisticsWidget extends Widget
{
    public $cssBlockClass = 'dashboard-block-treehillstudio dashboard-block-treehillstudio-consentfriend-statistics" id="dashboard-block-treehillstudio-consentfriend-statistics';
}

return 'StatisticsWidget';
