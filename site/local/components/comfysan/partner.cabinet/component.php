<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) { die(); }
require_once $_SERVER['DOCUMENT_ROOT'].'/local/php_interface/comfysan/partner_cabinet.php';
use Comfysan\PartnerCabinet as Cabinet;
Cabinet::privateHeaders();
global $APPLICATION;
if (defined('SITE_ID') && SITE_ID === Cabinet::SITE) { $APPLICATION->SetTitle('Партнёрский кабинет'); }
$identity = Cabinet::identity();
$texts = require __DIR__.'/config.php';
foreach ($texts as $key => $value) {
    if (isset($arParams[$key]) && is_string($arParams[$key]) && trim($arParams[$key]) !== '') { $texts[$key] = trim($arParams[$key]); }
}
$arResult = array('TEXTS' => $texts, 'APPROVED' => defined('SITE_ID') && SITE_ID === Cabinet::SITE && $identity['approved'], 'ADMIN' => $identity['admin'], 'CONTACT' => Cabinet::defaults()['contact']);
if ($arResult['APPROVED']) {
    $stateError = false;
    try { $state = Cabinet::state(); } catch (Throwable $e) { $state = Cabinet::defaults(); $stateError = true; }
    $arResult['STATE_ERROR'] = $stateError;
    $arResult['COMPANY'] = isset($identity['user']['WORK_COMPANY']) ? (string)$identity['user']['WORK_COMPANY'] : '';
    $managerId = isset($state['assignments'][(int)$identity['user']['ID']]) ? $state['assignments'][(int)$identity['user']['ID']] : '';
    $arResult['PERSONAL_MANAGER'] = isset($state['managers'][$managerId]);
    $arResult['CONTACT'] = $arResult['PERSONAL_MANAGER'] ? $state['managers'][$managerId] : $state['contact'];
    $arResult['ACCOUNTING'] = $state['accounting'];
    $files = Cabinet::availableFiles($state, $identity);
    $arResult['DOWNLOADS'] = array(
        array('KEY' => 'stock', 'TITLE' => 'Остатки продукции', 'TEXT' => 'Наличие для планирования Ваших заказов.', 'EMPTY' => 'Уточните актуальное наличие у менеджера.', 'FILE' => isset($files['stock']) ? $files['stock'] : null),
        array('KEY' => 'retail', 'TITLE' => 'Розничный прайс', 'TEXT' => 'Розничные цены на продукцию COMFYSAN.', 'EMPTY' => 'Запросите актуальный прайс у менеджера.', 'FILE' => isset($files['retail']) ? $files['retail'] : (isset($files['price']) ? $files['price'] : null)),
        array('KEY' => 'wholesale', 'TITLE' => 'Оптовый прайс', 'TEXT' => 'Оптовые цены для Вашего бизнеса.', 'EMPTY' => 'Запросите актуальный прайс у менеджера.', 'FILE' => isset($files['wholesale']) ? $files['wholesale'] : (isset($files['price']) ? $files['price'] : null)),
    );
    $arResult['DOCUMENTS'] = array_values(array_filter($files, static function ($file) { return $file['kind'] === 'document'; }));
    $arResult['NEWS'] = array_values(array_filter($state['news'], static function ($news) { return isset($news['published']) && $news['published'] === true; }));
    usort($arResult['NEWS'], static function ($a, $b) { return strcmp($b['date'], $a['date']); });
    $arResult['NEWS'] = array_slice($arResult['NEWS'], 0, 6);
    require_once $_SERVER['DOCUMENT_ROOT'].'/local/php_interface/comfysan/partner_portal.php';
    require __DIR__.'/portal.php';
}
$this->IncludeComponentTemplate();
