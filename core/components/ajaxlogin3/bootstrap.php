<?php

/**
 * Подключается MODX 3 автоматически при инициализации.
 *
 * @var \MODX\Revolution\modX $modx
 * @var array $namespace
 */

use AjaxLogin3\AjaxLogin3;
use MODX\Revolution\modX;

modX::getLoader()->addPsr4('AjaxLogin3\\', $namespace['path'] . 'src/');

if (!$modx->services->has('ajaxlogin3')) {
    $modx->services->add('ajaxlogin3', function () use ($modx) {
        return new AjaxLogin3($modx);
    });
}
