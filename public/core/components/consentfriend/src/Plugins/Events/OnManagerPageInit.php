<?php
/**
 * @package consentfriend
 * @subpackage plugin
 */

namespace TreehillStudio\ConsentFriend\Plugins\Events;

use TreehillStudio\ConsentFriend\Plugins\Plugin;

class OnManagerPageInit extends Plugin
{
    public function process()
    {
        $refresh = $this->consentfriend->getOption('mmdbRefresh');

        $cacheManager = $this->modx->getCacheManager();

        $isValid = $cacheManager->get('is_valid', $this->consentfriend->cacheOptions);
        // Update the GeoIP2 database during the manager access, if it is not updated by the cronjob
        if (!$this->consentfriend->getOption('useCron') &&
            !$isValid &&
            $this->consentfriend->geoip
        ) {
            // A failed download is retried after an hour instead of after the refresh rate
            $lifetime = ($this->consentfriend->geoip->loadData()) ? strtotime('+' . $refresh . ' day', 0) : 3600;
            $valid = true;
            $cacheManager->set('is_valid', $valid, $lifetime, $this->consentfriend->cacheOptions);
        }
    }
}
