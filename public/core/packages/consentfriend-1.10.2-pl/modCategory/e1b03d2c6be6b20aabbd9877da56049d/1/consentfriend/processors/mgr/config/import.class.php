<?php
/**
 * Import Config
 *
 * @package consentfriend
 * @subpackage processors
 */

use TreehillStudio\ConsentFriend\Helper\Import;
use TreehillStudio\ConsentFriend\Processors\Processor;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Class ConsentfriendConfigImportProcessor
 */
class ConsentfriendConfigImportProcessor extends Processor
{
    public $permission = 'consentfriend_manage';

    /**
     * The config import changes the system settings too, so the settings permission is needed in addition.
     *
     * {@inheritDoc}
     * @return bool
     */
    public function checkPermissions()
    {
        return parent::checkPermissions() &&
            ($this->modx->hasPermission('settings') || $this->modx->hasPermission('consentfriend_settings'));
    }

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
            try {
                $yaml = Yaml::parseFile($file['tmp_name']);
            } catch (ParseException $e) {
                return $this->failure($this->modx->lexicon('consentfriend.config_err_yaml') . $e->getMessage());
            }
        }

        if (!$yaml) {
            return $this->failure($this->modx->lexicon('consentfriend.service_err_importing_file'));
        }

        // Make sure this is a consentfriend export
        if (!is_array($yaml) ||
            ($yaml['package'] ?? '') !== 'consentfriend' ||
            !is_array($yaml['purposes'] ?? null) ||
            !is_array($yaml['services'] ?? null) ||
            !is_array($yaml['config'] ?? [])
        ) {
            return $this->failure($this->modx->lexicon('consentfriend.config_err_not_an_export'));
        }

        $mode = 'replace';

        $import = new Import($this->modx);

        // Replace the existing data in a transaction, so a failing import keeps the existing data
        $this->modx->beginTransaction();
        try {
            $import->removeData();
            $import->setPurposes($yaml['purposes'], $mode);
            // The system settings of the file are imported afterwards and all data was removed before, so all
            // assignments of the file are imported independently of the current settings
            $import->setServices($yaml['services'], $mode, true);
            $import->setConfig($yaml['config'] ?? [], $mode, Import::SECRET_SETTINGS);
            $this->modx->commit();
        } catch (Throwable $e) {
            $this->modx->rollBack();
            return $this->failure($e->getMessage());
        }
        $import->clearCache();

        return $this->success();
    }
}

return 'ConsentfriendConfigImportProcessor';
