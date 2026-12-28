<?php

use MODX\Revolution\modX;

define('MODX_API_MODE', true);
require_once dirname(__DIR__, 3) . '/index.php';

/** @var modX $modx */
$modx->setLogLevel(modX::LOG_LEVEL_ERROR);
$modx->setLogTarget('FILE');

$status = 200;
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !$modx->services->has('ajaxlogin3')) {
    $status = 405;
    $result = ['success' => false, 'message' => 'Method not allowed'];
} else {
    try {
        $result = $modx->services->get('ajaxlogin3')->handle();
    } catch (\Throwable $e) {
        $modx->log(modX::LOG_LEVEL_ERROR, '[ajaxLogin3] ' . $e->getMessage(), '', '', $e->getFile(), $e->getLine());
        $status = 500;
        $result = ['success' => false, 'message' => $modx->lexicon('ajaxlogin3_err_network')];
    }
}

// Случайный вывод хуков не должен ломать JSON
while (ob_get_level()) {
    ob_end_clean();
}

http_response_code($status);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
@session_write_close();
