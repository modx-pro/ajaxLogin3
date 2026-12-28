<?php
/**
 * Сборка транспортного пакета. Нужен установленный MODX 3:
 *   php _build/build.php /path/to/modx/
 * Готовый архив появится в папке _packages.
 */

use MODX\Revolution\modCategory;
use MODX\Revolution\modChunk;
use MODX\Revolution\modSnippet;
use MODX\Revolution\modX;
use MODX\Revolution\Transport\modPackageBuilder;
use xPDO\Transport\xPDOTransport;

if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}

const PKG_NAME = 'ajaxLogin3';
const PKG_NAMESPACE = 'ajaxlogin3';
const PKG_RELEASE = 'pl';

$root = dirname(__DIR__) . '/';
$core = $root . 'core/components/' . PKG_NAMESPACE . '/';
$assets = $root . 'assets/components/' . PKG_NAMESPACE . '/';

$site = rtrim($argv[1] ?? getenv('MODX_PATH') ?: '', '/') . '/';
if (!is_file($site . 'config.core.php')) {
    fwrite(STDERR, "Usage: php _build/build.php /path/to/modx/\n");
    exit(1);
}
require $site . 'config.core.php';
require MODX_CORE_PATH . 'vendor/autoload.php';

// Версия хранится в одном месте: AjaxLogin3::VERSION
preg_match("/VERSION = '([^']+)'/", file_get_contents($core . 'src/AjaxLogin3.php'), $match);
$version = $match[1];

$modx = modX::getInstance();
$modx->initialize('mgr');
$modx->setLogLevel(modX::LOG_LEVEL_WARN);
$modx->setLogTarget('ECHO');

$builder = new modPackageBuilder($modx);
$builder->createPackage(PKG_NAMESPACE, $version, PKG_RELEASE);
$builder->registerNamespace(
    PKG_NAMESPACE,
    false,
    true,
    '{core_path}components/' . PKG_NAMESPACE . '/',
    '{assets_path}components/' . PKG_NAMESPACE . '/'
);

$category = $modx->newObject(modCategory::class);
$category->set('category', PKG_NAME);

$snippet = $modx->newObject(modSnippet::class);
$snippet->fromArray([
    'name' => PKG_NAME,
    'description' => 'Вход, регистрация и сброс пароля в модальном окне',
    'snippet' => trim(preg_replace('/^<\?php/', '', file_get_contents($core . 'elements/snippets/ajaxlogin3.php'))),
], '', true, true);
$snippet->setProperties(require __DIR__ . '/properties.php');
$snippets = [$snippet];
$category->addMany($snippets, 'Snippets');

$chunks = [];
foreach (glob($core . 'elements/chunks/*.tpl') as $file) {
    $chunk = $modx->newObject(modChunk::class);
    $chunk->fromArray([
        'name' => basename($file, '.tpl'),
        'snippet' => file_get_contents($file),
    ], '', true, true);
    $chunks[] = $chunk;
}
$category->addMany($chunks, 'Chunks');

$vehicle = $builder->createVehicle($category, [
    xPDOTransport::UNIQUE_KEY => 'category',
    xPDOTransport::PRESERVE_KEYS => false,
    xPDOTransport::UPDATE_OBJECT => true,
    xPDOTransport::RELATED_OBJECTS => true,
    xPDOTransport::RELATED_OBJECT_ATTRIBUTES => [
        'Snippets' => [
            xPDOTransport::UNIQUE_KEY => 'name',
            xPDOTransport::PRESERVE_KEYS => false,
            xPDOTransport::UPDATE_OBJECT => true,
        ],
        // Чанки правят под дизайн сайта, поэтому обновление их не перезаписывает
        'Chunks' => [
            xPDOTransport::UNIQUE_KEY => 'name',
            xPDOTransport::PRESERVE_KEYS => false,
            xPDOTransport::UPDATE_OBJECT => false,
        ],
    ],
]);
$vehicle->resolve('file', [
    'source' => rtrim($assets, '/'),
    'target' => "return MODX_ASSETS_PATH . 'components/';",
]);
$vehicle->resolve('file', [
    'source' => rtrim($core, '/'),
    'target' => "return MODX_CORE_PATH . 'components/';",
]);
$builder->putVehicle($vehicle);

$builder->setPackageAttributes([
    'license' => file_get_contents($core . 'docs/license.txt'),
    'readme' => file_get_contents($core . 'docs/readme.txt'),
    'changelog' => file_get_contents($core . 'docs/changelog.txt'),
    'requires' => [
        'php' => '>=7.4',
        'modx' => '>=3.0.0',
        'login' => '>=1.9.15',
    ],
]);

if (!$builder->pack()) {
    fwrite(STDERR, "Build failed\n");
    exit(1);
}

$archive = $builder->getSignature() . '.transport.zip';
if (!is_dir($root . '_packages')) {
    mkdir($root . '_packages');
}
copy(MODX_CORE_PATH . 'packages/' . $archive, $root . '_packages/' . $archive);
echo '_packages/' . $archive . PHP_EOL;
