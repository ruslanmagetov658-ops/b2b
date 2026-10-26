<?php
// Internal test server. Authentication is deliberately stubbed here; do not deploy.
ini_set('log_errors', '1');
$sessionDirectory = getenv('CF_TEST_ROOT').'/sessions';
if (!is_dir($sessionDirectory)) { mkdir($sessionDirectory, 0700, true); }
session_save_path($sessionDirectory);
session_start();
if (!isset($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
require __DIR__.'/bitrix.php';
$USER->id = isset($_SERVER['HTTP_X_FIXTURE_USER']) ? (int)$_SERVER['HTTP_X_FIXTURE_USER'] : 42;
if (isset($_SERVER['HTTP_X_FIXTURE_MODULE_FAILURE'])) { $GLOBALS['test_module_failure'] = $_SERVER['HTTP_X_FIXTURE_MODULE_FAILURE']; }
$root = getenv('CF_TEST_ROOT');
if (!$root || !is_dir($root)) { http_response_code(500); exit('Missing test root'); }
$_SERVER['DOCUMENT_ROOT'] = $root;
$source = dirname(__DIR__, 2).'/site';
require $source.'/local/php_interface/comfysan/partner_portal.php';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/assets/style.css') {
    header('Content-Type: text/css'); readfile($source.'/local/components/comfysan/partner.cabinet/templates/b2b/style.css'); return;
}
if ($path === '/fixture-product.svg') {
    header('Content-Type: image/svg+xml');
    echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 200"><rect width="240" height="200" fill="#f9fafb"/><g stroke="#9aa8b6" stroke-width="8" fill="none" stroke-linecap="round"><path d="M70 25v150m100-150v150M70 45h100M70 75h100M70 105h100M70 135h100M70 165h100"/></g></svg>'; return;
}
if ($path === '/local/tools/comfysan-portal-download.php' || $path === '/local/tools/comfysan-partner-download.php') {
    require $source.'/local/tools/comfysan-portal-download.php'; return;
}
if (strpos($path, '/personal') !== 0) { http_response_code(404); exit('Native Bitrix route not included in fixture'); }
class FixtureComponent {
    public $arResult;
    public function setFrameMode($value) {}
    public function run($source) {
        $arResult =& $this->arResult; $arParams = array();
        require $source.'/local/components/comfysan/partner.cabinet/component.php';
    }
    public function IncludeComponentTemplate() {
        $arResult = $this->arResult;
        $template = dirname(__DIR__, 2).'/site/local/components/comfysan/partner.cabinet/templates/b2b/template.php';
        echo '<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Партнёрский кабинет — проверка</title><link rel="stylesheet" href="/assets/style.css"><style>body{margin:0;background:#fff;font:15px/1.6 Arial,sans-serif;color:#293746}main{max-width:1320px;margin:auto;padding:24px 16px}h1{font-size:28px;font-weight:600}</style></head><body class="site_s2"><main><h1>Партнёрский кабинет</h1>';
        include $template;
        echo '</main></body></html>';
    }
}
(new FixtureComponent())->run($source);
