<?php
/**
 * Import Purpose
 *
 * @package consentfriend
 * @subpackage processors
 */

use TreehillStudio\ConsentFriend\Helper\Import;
use TreehillStudio\ConsentFriend\Processors\Processor;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Class ConsentfriendPurposesImportProcessor
 */
class ConsentfriendPurposesImportProcessor extends Processor
{
    public $permission = 'consentfriend_manage';

    /**
     * Open the uploaded file, parse YAML and import the data.
     *
     * @return array|string
     */
    public function process()
    {
        $file = $_FILES['file'] ?? [];
        $yaml = false;
        if (!empty($file['tmp_name']) && file_exists($file['tmp_name'])) {
            libxml_use_internal_errors(true);
            $xml = simplexml_load_file($file['tmp_name'], 'SimpleXMLElement', LIBXML_NOCDATA);
            if ($xml) {
                $data = [];
                foreach ($xml->purpose as $object) {
                    // Turn $object into an array
                    $a = [];
                    foreach ($object as $key => $value) {
                        $a[(string)$key] = (string)$value;
                    }
                    $data[] = $a;
                }
                $yaml = [
                    'package' => (string)$xml->attributes()->{'package'},
                    'purposes' => $data
                ];
            } else {
                try {
                    $yaml = Yaml::parseFile($file['tmp_name']);
                } catch (ParseException $e) {
                    return $this->failure($this->modx->lexicon('consentfriend.purpose_err_yaml') . $e->getMessage());
                }
            }
        }

        if (!$yaml) {
            return $this->failure($this->modx->lexicon('consentfriend.service_err_importing_file'));
        }

        // Purposes exported before 1.10.1 are stored in the services key. Services have a name and no key.
        // @TODO Remove this check for the services key in 1.11.0
        if (is_array($yaml) && !isset($yaml['purposes']) && !empty($yaml['services']) && is_array($yaml['services'])) {
            $purposeRows = array_filter($yaml['services'], function ($row) {
                return is_array($row) && isset($row['key']) && !isset($row['name']);
            });
            if (count($purposeRows) === count($yaml['services'])) {
                $yaml['purposes'] = $yaml['services'];
            }
        }

        // Make sure this is a consentfriend export
        if (!is_array($yaml) || ($yaml['package'] ?? '') !== 'consentfriend' || !is_array($yaml['purposes'] ?? null)) {
            return $this->failure($this->modx->lexicon('consentfriend.purpose_err_not_an_export'));
        }

        $mode = $this->getProperty('mode', 'replace');
        if (!in_array($mode, ['append', 'update', 'replace'])) {
            $mode = 'replace';
        }

        $import = new Import($this->modx);

        // Import the data in a transaction, so a failing import keeps the existing data
        $this->modx->beginTransaction();
        try {
            if ($mode === 'replace') {
                $import->removeData('purposes');
            }
            $import->setPurposes($yaml['purposes'], $mode);
            $this->modx->commit();
        } catch (Throwable $e) {
            $this->modx->rollBack();
            return $this->failure($e->getMessage());
        }
        $import->clearCache();

        return $this->success();
    }
}

return 'ConsentfriendPurposesImportProcessor';
