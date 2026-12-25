<?php
namespace SiteFeedback\Model;

use xPDO\xPDO;

/**
 * Class Item
 *
 * @property string $title
 * @property string $description
 * @property string $status open|done
 * @property string $type
 * @property string $priority normal|high
 * @property string $source frontend|manager
 * @property string $role admin|editor|guest
 * @property integer $user_id
 * @property string $reporter_name
 * @property array $context
 * @property array $images
 * @property string $createdon
 * @property string $updatedon
 * @property string|null $doneon erledigt am (Sortierung der erledigten)
 *
 * @property \SiteFeedback\Model\Comment[] $Comments
 *
 * @package SiteFeedback\Model
 */
class Item extends \xPDO\Om\xPDOSimpleObject
{
}
