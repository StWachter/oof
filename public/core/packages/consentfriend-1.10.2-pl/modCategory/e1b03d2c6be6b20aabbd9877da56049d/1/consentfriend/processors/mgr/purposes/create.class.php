<?php
/**
 * Create Purpose
 *
 * @package consentfriend
 * @subpackage processors
 */

use TreehillStudio\ConsentFriend\Processors\ObjectCreateProcessor;

/**
 * Class ConsentfriendPurposesCreateProcessor
 */
class ConsentfriendPurposesCreateProcessor extends ObjectCreateProcessor
{
    public $classKey = 'ConsentfriendPurposes';
    public $objectType = 'consentfriend.purposes';

    protected $required = [
        'key'
    ];
    protected $empty = [
        'title', 'description'
    ];

    /**
     * {@inheritDoc}
     * @return bool
     */
    public function beforeSave()
    {
        foreach ($this->empty as $empty) {
            $value = $this->getProperty($empty);
            if ($value == $this->modx->lexicon($this->objectType . '.' . $this->getProperty('key') . '.' . $empty)) {
                $this->object->set($empty, '');
            }
        }
        // A new object has no id. With a missing id, the condition 'id:<>' => null would be 'id IS NULL' and never match.
        if ($this->modx->getCount($this->classKey, [
            'key' => $this->getProperty('key')
        ])
        ) {
            $this->addFieldError('key', $this->modx->lexicon('consentfriend.purpose_err_key_ae'));
        }

        return parent::beforeSave();
    }
}

return 'ConsentfriendPurposesCreateProcessor';
