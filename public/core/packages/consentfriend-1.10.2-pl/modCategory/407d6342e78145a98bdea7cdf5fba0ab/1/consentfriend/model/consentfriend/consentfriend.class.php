<?php
/**
 * ConsentFriend
 *
 * Copyright 2020-2026 by Thomas Jakobi <office@treehillstudio.com>
 *
 * @package consentfriend
 * @subpackage classfile
 */

// The dependencies are missing, if Composer failed. An empty class is declared then, so getService doesn't end with a
// fatal error. Check the returned service with instanceof \TreehillStudio\ConsentFriend\ConsentFriend before using it.
if (!file_exists(dirname(dirname(__DIR__)) . '/vendor/autoload.php')) {
    if (isset($GLOBALS['modx'])) {
        $GLOBALS['modx']->log(xPDO::LOG_LEVEL_ERROR, 'The dependencies are not installed. Please reinstall the ConsentFriend package.', '', 'ConsentFriend');
    }

    class ConsentFriend
    {
    }

    // MODX treats the include as failed, if nothing is returned
    return true;
}

require_once dirname(dirname(__DIR__)) . '/vendor/autoload.php';

/**
 * Class ConsentFriend
 */
class ConsentFriend extends \TreehillStudio\ConsentFriend\ConsentFriend
{
}
