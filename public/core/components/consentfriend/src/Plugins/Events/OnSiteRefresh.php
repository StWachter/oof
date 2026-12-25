<?php
/**
 * @package consentfriend
 * @subpackage plugin
 */

namespace TreehillStudio\ConsentFriend\Plugins\Events;

use TreehillStudio\ConsentFriend\Plugins\Plugin;
use xPDO;

class OnSiteRefresh extends Plugin
{
    public function process()
    {
        $cacheManager = $this->modx->getCacheManager();
        $cacheManager->refresh([
            'consentfriend' => [],
        ]);
        $this->modx->log(xPDO::LOG_LEVEL_INFO, $this->modx->lexicon('consentfriend.refresh_cache', [
            'packagename' => $this->consentfriend->packageName
        ]));
    }
}
