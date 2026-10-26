<?php
if (!defined('BX_COMPOSITE_IGNORE')) { define('BX_COMPOSITE_IGNORE', true); }
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/header.php';
global $USER;
$cfPartnerSite = defined('SITE_ID') && SITE_ID === 's2';
if ($cfPartnerSite) {
    require_once $_SERVER['DOCUMENT_ROOT'].'/local/php_interface/comfysan/partner_cabinet.php';
    \Comfysan\PartnerCabinet::privateHeaders();
    $APPLICATION->SetTitle('Партнёрский кабинет');
    $APPLICATION->SetPageProperty('title', 'Партнёрский кабинет COMFYSAN');
    $APPLICATION->SetPageProperty('robots', 'noindex, nofollow');
    $APPLICATION->SetPageProperty('HIDE_LEFT_BLOCK', 'Y');
    $APPLICATION->SetPageProperty('viewed_show', 'N');
} else {
    $APPLICATION->SetTitle('Личный кабинет');
}
if (!$USER->IsAuthorized()) {
    LocalRedirect(SITE_DIR.'auth/'.($cfPartnerSite ? '?backurl='.rawurlencode(SITE_DIR.'personal/') : ''));
} else {
    if ($cfPartnerSite && !\Comfysan\PartnerCabinet::identity()['approved']) {
        $APPLICATION->IncludeComponent('comfysan:partner.cabinet', '', array(), false);
        require $_SERVER['DOCUMENT_ROOT'].'/bitrix/footer.php';
        return;
    }
    $cfPersonalParams = array(
		"ACCOUNT_PAYMENT_ELIMINATED_PAY_SYSTEMS" => array(
			0 => "0",
		),
		"ACCOUNT_PAYMENT_PERSON_TYPE" => "1",
		"ACCOUNT_PAYMENT_SELL_SHOW_FIXED_VALUES" => "Y",
		"ACCOUNT_PAYMENT_SELL_TOTAL" => array(
			0 => "100",
			1 => "200",
			2 => "500",
			3 => "1000",
			4 => "5000",
			5 => "",
		),
		"ACCOUNT_PAYMENT_SELL_USER_INPUT" => "Y",
		"ACTIVE_DATE_FORMAT" => "d.m.Y",
		"CACHE_GROUPS" => "Y",
		"CACHE_TIME" => "3600",
		"CACHE_TYPE" => "A",
		"CHECK_RIGHTS_PRIVATE" => "N",
		"COMPATIBLE_LOCATION_MODE_PROFILE" => "N",
		"CUSTOM_PAGES" => "",
		"CUSTOM_SELECT_PROPS" => array(
		),
		"NAV_TEMPLATE" => "",
		"ORDER_HISTORIC_STATUSES" => array(
			0 => "P",
			1 => "F",
		),
		"PATH_TO_BASKET" => "/basket/",
		"PATH_TO_CATALOG" => "/catalog/",
		"PATH_TO_CONTACT" => "/contacts",
		"PATH_TO_PAYMENT" => "/order/payment/",
		"PER_PAGE" => "20",
		"PROP_1" => array(
		),
		"PROP_2" => array(
		),
		"SAVE_IN_SESSION" => "Y",
		"SEF_FOLDER" => "/personal/",
		"SEF_MODE" => "Y",
		"SEND_INFO_PRIVATE" => "N",
		"SET_TITLE" => "Y",
		"SHOW_ACCOUNT_COMPONENT" => "Y",
		"SHOW_ACCOUNT_PAGE" => "Y",
		"SHOW_ACCOUNT_PAY_COMPONENT" => "Y",
		"SHOW_BASKET_PAGE" => "Y",
		"SHOW_CONTACT_PAGE" => "Y",
		"SHOW_ORDER_PAGE" => "Y",
		"SHOW_PRIVATE_PAGE" => "Y",
		"SHOW_PROFILE_PAGE" => "Y",
		"SHOW_SUBSCRIBE_PAGE" => "Y",
		"USER_PROPERTY_PRIVATE" => "",
		"USE_AJAX_LOCATIONS_PROFILE" => "N",
		"COMPONENT_TEMPLATE" => "main",
		"ACCOUNT_PAYMENT_SELL_CURRENCY" => "RUB",
		"COMPOSITE_FRAME_MODE" => "A",
		"COMPOSITE_FRAME_TYPE" => "AUTO",
		"ORDER_HIDE_USER_INFO" => array(
			0 => "0",
		),
		"ORDER_RESTRICT_CHANGE_PAYSYSTEM" => array(
			0 => "0",
		),
		"ORDER_DEFAULT_SORT" => "STATUS",
		"ALLOW_INNER" => "N",
		"ONLY_INNER_FULL" => "N",
		"ORDERS_PER_PAGE" => "20",
		"PROFILES_PER_PAGE" => "20",
		"MAIN_CHAIN_NAME" => "Мой кабинет",
		"SEF_URL_TEMPLATES" => array(
			"index" => "index.php",
			"orders" => "orders/",
			"account" => "account/",
			"subscribe" => "subscribe/",
			"profile" => "profiles/",
			"profile_detail" => "profiles/#ID#",
			"private" => "private/",
			"order_detail" => "order/#ID#/",
			"order_cancel" => "cancel/#ID#",
		)
    );
    if ($cfPartnerSite) {
        $cfPersonalParams['CACHE_TYPE'] = 'N';
        $cfPersonalParams['CACHE_TIME'] = '0';
        $cfPersonalParams['MAIN_CHAIN_NAME'] = 'Партнёрский кабинет';
        $cfPersonalParams['COMPOSITE_FRAME_MODE'] = 'N';
    }
    $APPLICATION->IncludeComponent('bitrix:sale.personal.section', 'main', $cfPersonalParams, false);
}
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/footer.php';
