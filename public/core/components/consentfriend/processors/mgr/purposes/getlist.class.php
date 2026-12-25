<?php
/**
 * Get List Purposes
 *
 * @package consentfriend
 * @subpackage processors
 */

use TreehillStudio\ConsentFriend\Processors\ObjectGetListProcessor;

/**
 * Class ConsentfriendPurposesGetListProcessor
 */
class ConsentfriendPurposesGetListProcessor extends ObjectGetListProcessor
{
    public $classKey = 'ConsentfriendPurposes';
    public $objectType = 'consentfriend.purposes';

    /**
     * {@inheritDoc}
     * @return xPDOQuery
     */
    public function prepareQueryBeforeCount(xPDOQuery $c)
    {
        $valuesQuery = $this->getProperty('valuesqry');
        $query = (!$valuesQuery) ? $this->getProperty('query') : '';
        if (!empty($query)) {
            $c->where([
                $this->classKey . '.key:LIKE' => '%' . $query . '%',
                'OR:' . $this->classKey . '.title:LIKE' => '%' . $query . '%'
            ]);
        }

        return $c;
    }

    /**
     * {@inheritDoc}
     * The purposes combo is a multiselect, so no empty entry is added.
     *
     * @param array $list
     * @return array
     */
    public function beforeIteration(array $list)
    {
        return $list;
    }

    /**
     * {@inheritDoc}
     * @param xPDOObject $object
     * @return array
     */
    public function prepareRow(xPDOObject $object)
    {
        $ta = $object->toArray('', false, true);

        // title_formatted is output as HTML in the grid, so the entered values are escaped
        if ($ta['title']) {
            $ta['title_formatted'] = htmlspecialchars($ta['title'], ENT_QUOTES);
            $ta['title_translated'] = ($this->getBooleanProperty('combo', false)) ? $ta['title'] : '';
        } else {
            if ($this->modx->lexicon($this->objectType . '.' . $ta['key'] . '.title') !== $this->objectType . '.' . $ta['key'] . '.title') {
                $ta['title_formatted'] = '<span class="green">' . htmlspecialchars($this->modx->lexicon('consent'.'friend.purposes.' . $ta['key'] . '.title'), ENT_QUOTES) . '</span>';
                $ta['title_translated'] = $this->modx->lexicon($this->objectType . '.' . $ta['key'] . '.title');
            } else {
                $ta['title_formatted'] = '<span class="red">' . htmlspecialchars($this->objectType . '.' . $ta['key'] . '.title', ENT_QUOTES) . '</span>';
                $ta['title_translated'] = ($this->getBooleanProperty('combo', false)) ? '(' . $ta['key'] . ')' : '';
            }
        }
        if (!$ta['description']) {
            $ta['description_translated'] = $this->modx->lexicon($this->objectType . '.' . $ta['key'] . '.description');
        }

        return $ta;
    }
}

return 'ConsentfriendPurposesGetListProcessor';
