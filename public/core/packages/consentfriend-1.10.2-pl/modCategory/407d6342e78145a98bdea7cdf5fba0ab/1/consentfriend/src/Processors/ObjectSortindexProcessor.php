<?php
/**
 * Abstract sortindex processor
 *
 * @package consentfriend
 * @subpackage processors
 */

namespace TreehillStudio\ConsentFriend\Processors;

use TreehillStudio\ConsentFriend\ConsentFriend;
use modObjectProcessor;
use modX;
use xPDOObject;

/**
 * Class ObjectSortindexProcessor
 */
class ObjectSortindexProcessor extends modObjectProcessor
{
    public $languageTopics = ['consentfriend:default'];
    public $permission = 'consentfriend_manage';
    public $indexKey = 'sortindex';

    /** @var ConsentFriend $consentfriend */
    public $consentfriend;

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
     * {@inheritDoc}
     * @return array|string
     */
    public function process()
    {
        $target = $this->modx->getObject($this->classKey, (int)$this->getProperty('targetId'));
        if (!$target) {
            return $this->failure($this->modx->lexicon('invalid_data'));
        }

        if (!$this->cleanSorting()) {
            return $this->failure();
        }

        // Get the target index after cleaning the sorting
        $target = $this->modx->getObject($this->classKey, $target->get('id'));
        $targetIndex = $target->get($this->indexKey);

        // Prepare the moving ids
        $movingIds = explode(',', $this->getProperty('movingIds', 0));
        $c = $this->modx->newQuery($this->classKey);
        $c->where([
            'id:IN' => $movingIds
        ]);
        $c->sortby($this->indexKey);
        $c->sortby('id');
        /** @var xPDOObject[] $movingObjects */
        $movingObjects = $this->modx->getIterator($this->classKey, $c);
        foreach ($movingObjects as $movingObject) {
            $c = $this->modx->newQuery($this->classKey);
            $movingIndex = $movingObject->get($this->indexKey);
            if ($movingIndex < $targetIndex) {
                $c->where([
                    $this->indexKey . ':>' => $movingIndex,
                    $this->indexKey . ':<=' => $targetIndex,
                ]);
            } else {
                $c->where([
                    $this->indexKey . ':<' => $movingIndex,
                    $this->indexKey . ':>=' => $targetIndex,
                ]);
            }
            $c->sortby($this->indexKey);
            $c->sortby('id');
            /** @var xPDOObject[] $affectedObjects */
            $affectedObjects = $this->modx->getIterator($this->classKey, $c);
            foreach ($affectedObjects as $affectedObject) {
                $affectedIndex = $affectedObject->get($this->indexKey);
                if ($movingIndex < $targetIndex) {
                    $newIndex = $affectedIndex - 1;
                } else {
                    $newIndex = $affectedIndex + 1;
                }
                $affectedObject->set($this->indexKey, $newIndex);
                $affectedObject->save();
            }
            $movingObject->set($this->indexKey, $targetIndex);
            $movingObject->save();
        }

        // The sort order is used in the frontend output
        $this->clearCache();

        return $this->success();
    }

    /**
     * Clear the context and the lexicon topics cache.
     */
    protected function clearCache()
    {
        $query = $this->modx->newQuery('modContext');
        $query->select($this->modx->escape('key'));
        if ($query->prepare() && $query->stmt->execute()) {
            $contextKeys = $query->stmt->fetchAll(\PDO::FETCH_COLUMN);
        } else {
            $contextKeys = [];
        }

        $this->modx->cacheManager->refresh([
            'lexicon_topics' => [],
            'consentfriend' => [],
            'resource' => ['contexts' => array_diff($contextKeys, ['mgr'])],
        ]);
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
     * Clean the current sorting.
     *
     * @return bool
     */
    private function cleanSorting()
    {
        $c = $this->modx->newQuery($this->classKey);
        $c->sortby($this->indexKey);
        $c->sortby('id');

        /** @var xPDOObject[] $objects */
        $objects = $this->modx->getIterator($this->classKey, $c);
        if (!$objects) {
            return false;
        }

        $i = 0;
        foreach ($objects as $object) {
            $object->set($this->indexKey, $i);
            $object->save();
            $i++;
        }
        return true;
    }
}

return 'ConsentfriendPurposesSortindexProcessor';
