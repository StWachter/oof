<?php
/**
 * Abstract create processor
 *
 * @package consentfriend
 * @subpackage processors
 */

namespace TreehillStudio\ConsentFriend\Processors;

use TreehillStudio\ConsentFriend\ConsentFriend;
use modObjectCreateProcessor;
use modX;
use PDO;
use Throwable;

/**
 * Class ObjectCreateProcessor
 */
class ObjectCreateProcessor extends modObjectCreateProcessor
{
    public $languageTopics = ['consentfriend:default', 'consentfriend:web', 'consentfriend:services'];
    public $permission = 'consentfriend_manage';

    /** @var ConsentFriend $consentfriend */
    public $consentfriend;

    protected $required = [];

    /**
     * Set to false in afterSave, if the relations of the object could not be saved. The return value of
     * afterSave is ignored by MODX.
     *
     * @var bool $relationsSaved
     */
    protected $relationsSaved = true;

    /**
     * {@inheritDoc}
     * @param modX $modx A reference to the modX instance
     * @param array $properties An array of properties
     */
    public function __construct(modX &$modx, array $properties = [])
    {
        parent::__construct($modx, $properties);

        $corePath = $this->modx->getOption('consentfriend.core_path', null, $this->modx->getOption('core_path') . 'components/consentfriend/');
        $this->consentfriend = $this->modx->getService('consentfriend', 'ConsentFriend', $corePath . 'model/consentfriend/');
    }

    /**
     * Get a boolean property.
     * @param string $k
     * @param mixed $default
     * @return bool
     */
    public function getBooleanProperty($k, $default = null)
    {
        return ($this->getProperty($k, $default) === 'true' || $this->getProperty($k, $default) === true || $this->getProperty($k, $default) === '1' || $this->getProperty($k, $default) === 1);
    }

    /**
     * {@inheritDoc}
     * @return string[]
     */
    public function getLanguageTopics()
    {
        if (file_exists($this->consentfriend->getOption('corePath') . 'lexicon/' . $this->modx->getOption('manager_language', [], 'en') . '/custom.inc.php')) {
            $this->languageTopics[] = 'consentfriend:custom';
        }
        return $this->languageTopics;
    }

    /**
     * {@inheritDoc}
     * @return bool
     */
    public function beforeSave()
    {
        foreach ($this->required as $required) {
            $value = $this->getProperty($required);
            if (empty($value)) {
                $this->addFieldError($required, $this->modx->lexicon('field_required'));
            }
        }

        $count = $this->modx->getCount($this->classKey);
        $this->object->set('sortindex', $count);

        return parent::beforeSave();
    }

    /**
     * {@inheritDoc}
     * The object and its relations are saved in a transaction, so a failure does not save the object partially.
     * @return array|string
     */
    public function process()
    {
        $this->modx->beginTransaction();
        try {
            $response = parent::process();
        } catch (Throwable $e) {
            $this->modx->rollBack();
            throw $e;
        }
        if ($this->relationsSaved) {
            $this->modx->commit();
        } else {
            $this->modx->rollBack();
        }

        return $response;
    }

    /**
     * {@inheritDoc}
     * The cache is cleared after the object and its relations (saved in afterSave) are saved.
     * @return array|string
     */
    public function cleanup()
    {
        if (!$this->relationsSaved) {
            return $this->failure($this->modx->lexicon('consentfriend.err_save_relations'));
        }

        $this->clearCache();

        return parent::cleanup();
    }

    /**
     * Clear the context and the lexicon topics cache.
     */
    protected function clearCache()
    {
        $query = $this->modx->newQuery('modContext');
        $query->select($this->modx->escape('key'));
        if ($query->prepare() && $query->stmt->execute()) {
            $contextKeys = $query->stmt->fetchAll(PDO::FETCH_COLUMN);
        } else {
            $contextKeys = [];
        }

        $this->modx->cacheManager->refresh([
            'lexicon_topics' => [],
            'consentfriend' => [],
            'resource' => ['contexts' => array_diff($contextKeys, ['mgr'])],
        ]);
    }
}
