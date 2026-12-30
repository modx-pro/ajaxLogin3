<?php

namespace AjaxLogin3;

use MODX\Revolution\Error\modError;
use MODX\Revolution\modChunk;
use MODX\Revolution\modResource;
use MODX\Revolution\modSnippet;
use MODX\Revolution\modUser;
use MODX\Revolution\modX;

class AjaxLogin3
{
    public const VERSION = '1.0.0';

    private const SESSION_KEY = 'ajaxLogin3';
    private const SEPARATOR = '<!--ajaxLogin-->';
    /** Сколько наборов параметров (страниц) помнить в одной сессии */
    private const MAX_CONFIGS = 50;
    private const ACTIONS = ['Login', 'Register', 'ForgotPassword'];

    /** @var modX */
    private $modx;
    /** @var string */
    private $assetsUrl;

    public function __construct(modX $modx)
    {
        $this->modx = $modx;
        $this->assetsUrl = $modx->getOption(
            'ajaxlogin3.assets_url',
            null,
            $modx->getOption('assets_url') . 'components/ajaxlogin3/'
        );
        $modx->lexicon->load('ajaxlogin3:default');
    }

    /**
     * Вывод сниппета на странице: кнопка входа с окном либо меню пользователя.
     */
    public function render(array $properties): string
    {
        $context = $this->modx->context->get('key');
        $resourceId = $this->modx->resource ? (int)$this->modx->resource->get('id') : 0;

        if (empty($properties['logoutResourceId'])) {
            $properties['logoutResourceId'] = $resourceId;
        }

        $isAuthenticated = $this->modx->user->isAuthenticated($context);
        $key = $isAuthenticated ? '' : $this->storeConfig($properties, $context, $resourceId);

        $parts = explode(self::SEPARATOR, $this->getChunk(
            $properties['tplAjax'] ?? 'ajaxLogin3Tpl',
            ['key' => $key] + $this->userPlaceholders($properties)
        ));
        if (count($parts) < 2) {
            $this->log('ajaxlogin3_err_separator', $properties['tplAjax'] ?? 'ajaxLogin3Tpl');

            return '';
        }

        $this->registerCss($properties['frontendCss'] ?? '');

        if ($isAuthenticated) {
            if ($this->isLogoutRequest($properties)) {
                $this->runLoginSnippet('Login', $properties);
            }

            return trim($parts[1]);
        }

        if (empty($properties['resetResourceId'])) {
            $this->log('ajaxlogin3_err_not_parameter', 'resetResourceId');
        }

        $this->modx->regClientHTMLBlock($this->getChunk($properties['tplModal'] ?? 'ajaxLogin3ModalTpl', ['key' => $key]));
        $this->modx->regClientHTMLBlock(
            '<script type="application/json" data-ajaxlogin-config>'
            . json_encode([
                'key' => $key,
                'token' => $this->getToken(),
                'actionUrl' => $this->assetsUrl . 'action.php',
                'errorText' => $this->modx->lexicon('ajaxlogin3_err_network'),
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            . '</script>'
        );
        $this->registerJs($properties['frontendJs'] ?? '');

        return trim($parts[0]);
    }

    /**
     * Обработка AJAX-запроса.
     *
     * @return array{success: bool, html?: string, message?: string, redirect?: string, reload?: bool}
     */
    public function handle(): array
    {
        $action = $this->pull('al3_action');
        $key = $this->pull('al3_key');
        $token = $this->pull('al3_token');

        $stored = $_SESSION[self::SESSION_KEY]['configs'][$key] ?? null;
        $sessionToken = $_SESSION[self::SESSION_KEY]['token'] ?? '';
        if ($stored === null || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
            return $this->failure('ajaxlogin3_err_session');
        }
        if (!in_array($action, self::ACTIONS, true)) {
            return $this->failure('ajaxlogin3_err_action');
        }

        $this->restorePage($stored);
        $properties = $stored['properties'];

        // Пользователь уже вошёл в соседней вкладке
        if ($this->isLoggedIn($stored['context'])) {
            return ['success' => true, 'reload' => true];
        }

        // Все редиректы Login превращаются в JSON
        $this->modx->setOption('modResponse.class', AjaxResponse::class);

        // Без loginResourceId остаёмся на той же странице вместе с её параметрами
        $stayOnPage = $action === 'Login' && empty($properties['loginResourceId']);
        if ($stayOnPage) {
            $properties['loginResourceId'] = $stored['resource'];
        }

        $submitted = !empty($_POST);
        if ($submitted && $action === 'Login') {
            // Login читает поле без проверки; адрес возврата из браузера не принимаем
            $_POST['returnUrl'] = '';
        }

        try {
            if ($action === 'Register') {
                $html = $this->register($properties, $submitted);
            } elseif ($action === 'ForgotPassword' && $submitted) {
                $html = $this->forgotPassword($properties);
            } else {
                $html = $this->renderForm($action, $properties);
            }
        } catch (RedirectException $e) {
            if ($stayOnPage && $this->isLoggedIn($stored['context'])) {
                return ['success' => true, 'reload' => true];
            }

            return ['success' => true, 'redirect' => $e->getUrl()];
        }

        if ($html === null || trim($html) === '') {
            return $this->failure('ajaxlogin3_err_form');
        }
        if ($submitted && $this->isLoggedIn($stored['context'])) {
            return ['success' => true, 'reload' => true];
        }

        return ['success' => true, 'html' => $this->parse($html)];
    }

    /**
     * Ответ одинаковый для существующих и несуществующих пользователей,
     * чтобы по форме нельзя было подбирать логины и адреса.
     */
    private function forgotPassword(array $properties): ?string
    {
        $isEmpty = true;
        foreach (['username', 'email'] as $field) {
            if (isset($_POST[$field]) && is_string($_POST[$field]) && trim($_POST[$field]) !== '') {
                $isEmpty = false;
            }
        }
        if ($isEmpty) {
            $_POST = [];
            $this->modx->setPlaceholder('errors', $this->modx->lexicon('ajaxlogin3_forgot_empty'));
        }

        $html = $this->renderForm('ForgotPassword', $properties);

        // В errors попадают только пустая форма и ошибки preHooks (например, капчи)
        if ($html === null || $this->modx->getPlaceholder('errors')) {
            return $html;
        }

        return $this->getChunk($properties['sentTpl'] ?? 'ajaxLogin3ForgotPassSentTpl');
    }

    private function register(array $properties, bool $submitted): ?string
    {
        // Register ждёт в errTpl готовый HTML, а не имя чанка
        unset($properties['errTpl']);
        if ($submitted) {
            $this->dropClientValidators();
        }

        if ($this->runLoginSnippet('Register', $properties) === null) {
            return null;
        }

        $prefix = rtrim((string)($properties['placeholderPrefix'] ?? ''), '.');
        // Register выставляет successMsg только при успешной регистрации
        $done = $submitted && $this->modx->getPlaceholder(($prefix === '' ? '' : $prefix . '.') . 'successMsg') !== null;
        if (!$done) {
            return $this->getChunk($properties['registerTpl'] ?? 'ajaxLogin3RegisterFormTpl');
        }

        return $this->getChunk($properties['registeredTpl'] ?? 'ajaxLogin3RegisteredTpl', [
            'message' => !empty($properties['successMsg'])
                ? $properties['successMsg']
                : $this->modx->lexicon($this->registeredMessageKey($properties)),
        ]);
    }

    private function registeredMessageKey(array $properties): string
    {
        $username = $_POST[$properties['usernameField'] ?? 'username'] ?? '';
        /** @var modUser|null $user */
        $user = is_string($username)
            ? $this->modx->getObject(modUser::class, ['username' => $username])
            : null;

        if ($user && $user->get('active')) {
            return 'ajaxlogin3_registered_active';
        }
        // cachepwd заполняется только при отправке письма активации
        if ($user && $user->get('cachepwd')) {
            return 'ajaxlogin3_registered_email';
        }

        return 'ajaxlogin3_registered_moderated';
    }

    /**
     * Правила из имён полей ("fullname:allowTags") присылает браузер, и их можно
     * подделать. Оставляем только имя поля, правила берутся из параметра &validate.
     */
    private function dropClientValidators(): void
    {
        foreach (array_keys($_POST) as $name) {
            $position = strpos((string)$name, ':');
            if ($position === false) {
                continue;
            }
            $clean = substr($name, 0, $position);
            if ($clean !== '' && !isset($_POST[$clean])) {
                $_POST[$clean] = $_POST[$name];
            }
            unset($_POST[$name]);
        }
    }

    /**
     * Формы входа и сброса выводим сами, как и форму регистрации: Login получает
     * чанки через $modx->getChunk() и не понимает @INLINE, @FILE и Fenom.
     * В режиме embedded он только выставляет плейсхолдеры.
     */
    private function renderForm(string $action, array $properties): ?string
    {
        if ($this->runLoginSnippet($action, $properties) === null) {
            return null;
        }

        $tpl = $action === 'Login'
            ? $properties['loginTpl'] ?? 'ajaxLogin3FormTpl'
            : $properties['tpl'] ?? 'ajaxLogin3ForgotFormTpl';

        return $this->getChunk($tpl, [
            'errors' => (string)$this->modx->getPlaceholder('errors'),
            'loginfp.errors' => (string)$this->modx->getPlaceholder('loginfp.errors'),
        ]);
    }

    /**
     * Запуск сниппета из пакета Login. null, если пакет не установлен.
     */
    private function runLoginSnippet(string $name, array $properties): ?string
    {
        if (!$this->modx->getCount(modSnippet::class, ['name' => $name])) {
            $this->log('ajaxlogin3_err_snippet', $name);

            return null;
        }
        $properties['tplType'] = 'embedded';

        return (string)$this->modx->runSnippet($name, $properties);
    }

    private function storeConfig(array $properties, string $context, int $resourceId): string
    {
        $config = [
            'properties' => $properties,
            'context' => $context,
            'resource' => $resourceId,
            'uri' => (string)($_SERVER['REQUEST_URI'] ?? ''),
            'culture' => (string)$this->modx->getOption('cultureKey', null, 'en'),
        ];
        $key = substr(hash('sha256', serialize($config)), 0, 16);

        // Свежие записи держим в конце, старые отбрасываем
        $configs = $_SESSION[self::SESSION_KEY]['configs'] ?? [];
        unset($configs[$key]);
        $configs[$key] = $config;
        $_SESSION[self::SESSION_KEY]['configs'] = array_slice($configs, -self::MAX_CONFIGS, null, true);

        return $key;
    }

    private function getToken(): string
    {
        if (empty($_SESSION[self::SESSION_KEY]['token'])) {
            $_SESSION[self::SESSION_KEY]['token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY]['token'];
    }

    /**
     * Восстанавливаем контекст, язык и ресурс страницы, на которой открыто окно.
     */
    private function restorePage(array $stored): void
    {
        if ($stored['uri'] !== '') {
            $_SERVER['REQUEST_URI'] = $stored['uri'];
        }
        // В режиме API MODX не создаёт эти сервисы, а сниппеты на них рассчитывают
        $this->modx->getRequest();
        if (!$this->modx->services->has('error')) {
            $this->modx->services->add('error', new modError($this->modx));
        }
        if (!$this->modx->error) {
            $this->modx->error = $this->modx->services->get('error');
        }

        if ($this->modx->context->get('key') !== $stored['context']) {
            $this->modx->switchContext($stored['context']);
        }
        $this->modx->getUser($stored['context']);

        $this->modx->cultureKey = $stored['culture'];
        $this->modx->setOption('cultureKey', $stored['culture']);
        $this->modx->lexicon->load($stored['culture'] . ':ajaxlogin3:default');

        $resource = $this->modx->getObject(modResource::class, $stored['resource']);
        $this->modx->resource = $resource ?: $this->modx->newObject(modResource::class);
        $this->modx->resourceIdentifier = $stored['resource'];
    }

    /**
     * Служебные поля убираем из запроса: иначе Register сохранит их в профиль.
     */
    private function pull(string $name): string
    {
        $value = $_POST[$name] ?? '';
        unset($_POST[$name], $_REQUEST[$name]);

        return is_string($value) ? $value : '';
    }

    private function isLoggedIn(string $context): bool
    {
        return !empty($_SESSION['modx.user.contextTokens'][$context]);
    }

    private function isLogoutRequest(array $properties): bool
    {
        $actionKey = $properties['actionKey'] ?? 'service';

        return ($_REQUEST[$actionKey] ?? '') === ($properties['logoutKey'] ?? 'logout');
    }

    private function userPlaceholders(array $properties): array
    {
        $profile = $this->modx->user->getOne('Profile');
        $username = (string)$this->modx->user->get('username');
        $fullname = $profile ? (string)$profile->get('fullname') : '';

        return [
            'username' => $this->escape($username),
            'fullname' => $this->escape($fullname !== '' ? $fullname : $username),
            'logoutUrl' => $this->escape($this->modx->makeUrl(
                $this->modx->resource ? $this->modx->resource->get('id') : $this->modx->getOption('site_start'),
                '',
                [($properties['actionKey'] ?? 'service') => $properties['logoutKey'] ?? 'logout']
            )),
        ];
    }

    private function escape(string $value): string
    {
        return str_replace(
            ['[', ']', '{', '}'],
            ['&#91;', '&#93;', '&#123;', '&#125;'],
            htmlspecialchars($value, ENT_QUOTES, 'UTF-8', false)
        );
    }

    private function getChunk(string $name, array $placeholders = []): string
    {
        $name = trim($name);
        // pdoTools вместо отсутствующего чанка выводит дамп плейсхолдеров
        if ($name === '' || ($name[0] !== '@' && !$this->chunkExists($name))) {
            $this->log('ajaxlogin3_err_chunk', $name);

            return '';
        }

        // С pdoTools доступны Fenom, @INLINE, @FILE и другие источники чанков
        $output = $this->modx->services->has('pdotools')
            ? (string)$this->modx->services->get('pdotools')->getChunk($name, $placeholders)
            : (string)$this->modx->getChunk($name, $placeholders);

        if (trim($output) === '') {
            $this->log('ajaxlogin3_err_chunk', $name);
        }

        return $output;
    }

    private function chunkExists(string $name): bool
    {
        // Имя может содержать набор параметров: chunk@set
        $name = explode('@', $name)[0];
        $criteria = ctype_digit($name) ? [['name' => $name], ['OR:id:=' => (int)$name]] : ['name' => $name];

        return $this->modx->getCount(modChunk::class, $criteria) > 0;
    }

    /**
     * Разбор тегов MODX, которые обычно обрабатывает сама страница.
     */
    private function parse(string $content): string
    {
        $depth = (int)$this->modx->getOption('parser_max_iterations', null, 10);
        $parser = $this->modx->getParser();
        $parser->processElementTags('', $content, false, false, '[[', ']]', [], $depth);
        $parser->processElementTags('', $content, true, true, '[[', ']]', [], $depth);

        return $content;
    }

    private function registerCss(string $path): void
    {
        if (trim($path) !== '') {
            $this->modx->regClientCSS($this->assetPath($path));
        }
    }

    private function registerJs(string $path): void
    {
        if (trim($path) !== '') {
            $this->modx->regClientScript($this->assetPath($path));
        }
    }

    private function assetPath(string $path): string
    {
        $path = trim($path);
        if (!preg_match('#^(https?:)?/#', $path)) {
            $path = $this->modx->getOption('assets_url') . $path;
        }

        return $path . (strpos($path, '?') === false ? '?v=' . self::VERSION : '');
    }

    private function failure(string $key): array
    {
        return ['success' => false, 'message' => $this->modx->lexicon($key)];
    }

    private function log(string $key, string $details): void
    {
        $this->modx->log(modX::LOG_LEVEL_ERROR, '[ajaxLogin3] ' . $this->modx->lexicon($key) . ' ' . $details);
    }
}
