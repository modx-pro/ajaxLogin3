<?php

namespace AjaxLogin3;

use MODX\Revolution\modResponse;

/**
 * Подменяет стандартный ответ MODX на время AJAX-запроса.
 */
class AjaxResponse extends modResponse
{
    public function sendRedirect($url, $options = false, $type = '', $responseCode = '')
    {
        throw new RedirectException(str_replace('&amp;', '&', (string)$url));
    }
}
