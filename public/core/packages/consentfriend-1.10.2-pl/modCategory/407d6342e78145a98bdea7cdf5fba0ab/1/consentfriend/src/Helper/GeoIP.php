<?php
/**
 * GeoIP classfile
 *
 * @package consentfriend
 * @subpackage classfile
 */

namespace TreehillStudio\ConsentFriend\Helper;

use ConsentFriend;
use danielsreichenbach\GeoIP2Update\Client;
use Exception;
use GeoIp2\Database\Reader;
use GeoIp2\Exception\AddressNotFoundException;
use modX;
use xPDO;

/**
 * Class GeoIP
 */
class GeoIP
{
    /**
     * A reference to the modX instance
     * @var modX $modx
     */
    public $modx;

    /**
     * A reference to the ConsentFriend instance
     * @var ConsentFriend $consentfriend
     */
    public $consentfriend;

    /**
     * @var
     */
    private $record;


    /**
     * Geocode constructor
     *
     * @param modX $modx A reference to the modX instance.
     */
    public function __construct(modX &$modx, $consentfriend)
    {
        $this->modx =& $modx;
        $this->consentfriend =& $consentfriend;

        if (!$this->databaseExists()) {
            // The helper is created on each request. Try to download a missing database only once
            // in an hour, so a failing download does not run on each request. The marker is set
            // before the download, so concurrent requests don't start a download too. It is
            // removed by clearing the MODX cache.
            $cacheManager = $modx->getCacheManager();
            if (!$cacheManager->get('geoip_download_attempt', $this->consentfriend->cacheOptions)) {
                $attempt = time();
                $cacheManager->set('geoip_download_attempt', $attempt, 3600, $this->consentfriend->cacheOptions);
                if (!is_dir($this->consentfriend->getOption('databasePath')) &&
                    !$cacheManager->writeTree($this->consentfriend->getOption('databasePath'))
                ) {
                    $modx->log(xPDO::LOG_LEVEL_ERROR, 'The GeoIP2/GeoLite2 database folder could not be created', '', 'ConsentFriend');
                } else {
                    $this->loadData();
                }
            }
        }
    }

    /**
     * Get the name of the database edition, that is used for the country lookup.
     *
     * @return string
     */
    private function getDatabaseEdition()
    {
        $editions = $this->consentfriend->getOption('mmdbDatabase');
        $editions = is_array($editions) ? $editions : [];
        foreach ($editions as $edition) {
            if (stripos($edition, 'Country') !== false) {
                return $edition;
            }
        }
        return $editions[0] ?? 'GeoLite2-Country';
    }

    /**
     * Get the path of the database file, that is used for the country lookup.
     *
     * @return string
     */
    private function getDatabaseFile()
    {
        $edition = $this->getDatabaseEdition();
        return $this->consentfriend->getOption('databasePath') . $edition . '/' . $edition . '.mmdb';
    }

    /**
     * Check if the database file, that is used for the country lookup, exists.
     *
     * @return bool
     */
    public function databaseExists()
    {
        return is_file($this->getDatabaseFile());
    }

    /**
     * Download the GeoIP2/GeoLite2 database
     *
     * @return bool
     */
    public function loadData()
    {
        $client = new Client(array(
            'account_id' => $this->consentfriend->getOption('mmdbAccountId'),
            'license_key' => $this->consentfriend->getOption('mmdbLicenseKey'),
            'dir' => $this->consentfriend->getOption('databasePath'),
            'editions' => $this->consentfriend->getOption('mmdbDatabase'),
        ));
        try {
            $client->run();
        } catch (Exception $e) {
            $this->modx->log(xPDO::LOG_LEVEL_ERROR, 'Error: ' . $e->getMessage(), '', 'ConsentFriend');
            return false;
        }
        // The client collects most of its errors instead of throwing them
        $errors = $client->errors();
        foreach ($errors as $error) {
            $this->modx->log(xPDO::LOG_LEVEL_ERROR, 'Error: ' . $error, '', 'ConsentFriend');
        }
        return empty($errors);
    }

    /**
     * Get the record from an IP address
     *
     * @param string $ip
     * @return string
     */
    public function getRecord($ip)
    {
        $result = '';
        if (!$this->databaseExists()) {
            // The missing database is logged by the download, don't log it on each request
            if ($this->consentfriend->getOption('debug')) {
                $this->modx->log(xPDO::LOG_LEVEL_ERROR, 'The GeoIP2/GeoLite2 database ' . $this->getDatabaseFile() . ' does not exist.', '', 'GeoIP2');
            }
            return $result;
        }
        try {
            $reader = new Reader($this->getDatabaseFile());
            $this->record = $reader->country($ip);
        } catch (AddressNotFoundException $e) {
            if ($this->consentfriend->getOption('debug')) {
                $this->modx->log(xPDO::LOG_LEVEL_ERROR, $e->getMessage(), '', 'GeoIP2');
            }
        } catch (Exception $e) {
            $this->modx->log(xPDO::LOG_LEVEL_ERROR, $e->getMessage(), '', 'GeoIP2');
            if ($this->consentfriend->getOption('debug')) {
                $result = $e->getMessage();
            }
        }
        return $result;
    }

    /**
     * Get the country iso from an IP address
     *
     * @param string $ip
     * @return string
     */
    public function getCountryIso($ip)
    {
        if (isset($_SESSION['geoip2.iso_code']) && false) {
            return $_SESSION['geoip2.iso_code'];
        } else {
            $result = $this->getRecord($ip);
            if ($this->record) {
                try {
                    $result = $this->record->country->isoCode;
                    $_SESSION['geoip2.iso_code'] = null;
                } catch (Exception $e) {
                    $this->modx->log(xPDO::LOG_LEVEL_ERROR, $e->getMessage(), '', 'GeoIP2');
                    if ($this->consentfriend->getOption('debug')) {
                        $result = $e->getMessage();
                    }
                }
            }
            return $result;
        }
    }

    /**
     * Get the continent from an IP address
     *
     * @param string $ip
     * @return string
     */
    public function getContinent($ip)
    {
        if (isset($_SESSION['geoip2.continent_code'])) {
            return $_SESSION['geoip2.continent_code'];
        } else {
            $result = $this->getRecord($ip);
            if ($this->record) {
                try {
                    $result = $this->record->continent->code;
                    $_SESSION['geoip2.continent_code'] = $result;
                } catch (Exception $e) {
                    $this->modx->log(xPDO::LOG_LEVEL_ERROR, $e->getMessage(), '', 'GeoIP2');
                    if ($this->consentfriend->getOption('debug')) {
                        $result = $e->getMessage();
                    }
                }
            }
            return $result;
        }
    }

    /**
     * Get the continent country iso from an IP address
     *
     * @param string $ip
     * @return string
     */
    public function getContinentCountryIso($ip)
    {
        if (isset($_SESSION['geoip2.continent_country_code'])) {
            return $_SESSION['geoip2.continent_country_code'];
        } else {
            $result = $this->getRecord($ip);
            if ($this->record) {
                try {
                    $result = $this->record->continent->code . '-' . $this->record->country->isoCode;
                    $_SESSION['geoip2.continent_country_code'] = $result;
                } catch (Exception $e) {
                    $this->modx->log(xPDO::LOG_LEVEL_ERROR, $e->getMessage(), '', 'GeoIP2');
                    if ($this->consentfriend->getOption('debug')) {
                        $result = $e->getMessage();
                    }
                }
            }
            return $result;
        }
    }

    /**
     * Get the city from an IP address
     *
     * @param string $ip
     * @return string
     */
    public function getCity($ip)
    {
        if (isset($_SESSION['geoip2.city_id'])) {
            return $_SESSION['geoip2.city_id'];
        } else {
            $result = $this->getRecord($ip);
            if ($this->record) {
                try {
                    $result = $this->record->city->geonameId;
                    $_SESSION['geoip2.city_id'] = $result;
                } catch (Exception $e) {
                    $this->modx->log(xPDO::LOG_LEVEL_ERROR, $e->getMessage(), '', 'GeoIP2');
                    if ($this->consentfriend->getOption('debug')) {
                        $result = $e->getMessage();
                    }
                }
            }
            return $result;
        }
    }
}
