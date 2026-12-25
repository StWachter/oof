<?php
namespace SiteFeedback\Model;

use xPDO\xPDO;

/**
 * Class Comment
 *
 * @property integer $item
 * @property integer $user_id
 * @property string $author
 * @property string $body
 * @property string $origin modx|cli
 * @property string $createdon
 *
 * @package SiteFeedback\Model
 */
class Comment extends \xPDO\Om\xPDOSimpleObject
{
}
