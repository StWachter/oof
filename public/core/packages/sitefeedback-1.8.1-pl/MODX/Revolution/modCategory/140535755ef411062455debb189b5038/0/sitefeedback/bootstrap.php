<?php
/**
 * SiteFeedback – wird von MODX beim Start für den Namespace geladen.
 *
 * @var \MODX\Revolution\modX $modx
 * @var array $namespace
 */

\MODX\Revolution\modX::getLoader()->addPsr4('SiteFeedback\\', $namespace['path'] . 'src/');
$modx->addPackage('SiteFeedback\Model', $namespace['path'] . 'src/', null, 'SiteFeedback\\');
