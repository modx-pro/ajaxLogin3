<?php

namespace AjaxLogin3;

/**
 * Login завершает успешные действия редиректом. В AJAX-запросе он превращается
 * в это исключение, а адрес уходит в браузер в JSON-ответе.
 */
class RedirectException extends \RuntimeException
{
    /** @var string */
    private $url;

    public function __construct(string $url)
    {
        parent::__construct('Redirect');
        $this->url = $url;
    }

    public function getUrl(): string
    {
        return $this->url;
    }
}
