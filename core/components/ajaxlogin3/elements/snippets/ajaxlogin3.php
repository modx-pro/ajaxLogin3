<?php
/**
 * ajaxLogin3: вход, регистрация и сброс пароля в модальном окне.
 *
 * @var \MODX\Revolution\modX $modx
 * @var array $scriptProperties
 */

if (!$modx->services->has('ajaxlogin3')) {
    $modx->log(\MODX\Revolution\modX::LOG_LEVEL_ERROR, '[ajaxLogin3] Service is not registered, clear the MODX cache');

    return '';
}

return $modx->services->get('ajaxlogin3')->render($scriptProperties);
