<?php
/**
 * GeoIP2 Database Update
 *
 * @package consentfriend
 * @subpackage processors
 */

use TreehillStudio\ConsentFriend\Processors\Processor;

class GeoIP2DatabaseUpdateProcessor extends Processor
{
    public function process()
    {
        // A web request needs the cronjob ID, the command line does not
        if (php_sapi_name() !== 'cli') {
            $cronjobId = (string)$this->consentfriend->getOption('cronjobId');
            $requestId = $this->getProperty('cronjob_id', '');
            if ($cronjobId === '' || !is_string($requestId) || !hash_equals($cronjobId, $requestId)) {
                return $this->failure('Invalid cronjob ID.');
            }
        }
        if (!$this->consentfriend->getOption('useCron')) {
            return $this->failure('The GeoIP2 database is not updated by the cronjob, because the system setting consentfriend.use_cron is disabled.');
        }
        if (!$this->consentfriend->geoip) {
            return $this->failure('The GeoIP2 database is not updated, because GeoIP is disabled or the license key is missing.');
        }
        if (!$this->consentfriend->geoip->loadData()) {
            return $this->failure('The GeoIP2 database could not be updated. Please check the MODX error log.');
        }
        return $this->success('The GeoIP2 database was updated.');
    }
}

return 'GeoIP2DatabaseUpdateProcessor';
