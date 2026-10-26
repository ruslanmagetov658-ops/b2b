<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) { die(); }
use Comfysan\PartnerPortal as Portal;
use Comfysan\PartnerCabinet as Cabinet;
use Comfysan\PortalOrders;
use Comfysan\PortalCatalog;
use Comfysan\PortalRequests;

$view = Portal::view(isset($_GET['cf_view']) ? $_GET['cf_view'] : 'overview');
$page = Portal::page(isset($_GET['cf_page']) ? $_GET['cf_page'] : 1);
$portal = array('view' => $view, 'errors' => array(), 'summary' => null, 'orders' => null, 'catalog' => null, 'reservations' => null, 'requests' => null, 'documents' => array(), 'message' => '', 'post_error' => '');
$arResult['USER_NAME'] = trim((isset($identity['user']['NAME']) ? $identity['user']['NAME'] : '').' '.(isset($identity['user']['LAST_NAME']) ? $identity['user']['LAST_NAME'] : ''));
$arResult['USER_ID'] = (int)$identity['user']['ID'];

if (isset($_SESSION['CF_PORTAL_FLASH']) && $_SESSION['CF_PORTAL_FLASH']['user_id'] === $arResult['USER_ID']) {
    $portal['message'] = $_SESSION['CF_PORTAL_FLASH']['message'];
    unset($_SESSION['CF_PORTAL_FLASH']);
}
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cf_action'])) {
    try {
        Portal::access();
        if (!check_bitrix_sessid()) { throw new \InvalidArgumentException('Сессия истекла. Обновите страницу и повторите отправку.'); }
        if ($_POST['cf_action'] === 'request') {
            PortalRequests::create($_POST);
            $message = 'Заявка сохранена. Ответ появится в разделе «Заявки».';
        } elseif ($_POST['cf_action'] === 'reply') {
            PortalRequests::update($_POST);
            $message = 'Ответ сохранён.';
        } elseif ($_POST['cf_action'] === 'upload_document') {
            $outgoing = $identity['admin'] && isset($_POST['upload_mode']) && $_POST['upload_mode'] === 'outgoing';
            $recipient = $outgoing && isset($_POST['recipient_id']) && is_scalar($_POST['recipient_id']) ? (int)$_POST['recipient_id'] : $arResult['USER_ID'];
            if ($outgoing && $recipient < 1) { throw new \InvalidArgumentException('Укажите ID получателя.'); }
            $orderId = isset($_POST['order_id']) && is_scalar($_POST['order_id']) ? max(0, (int)$_POST['order_id']) : 0;
            Cabinet::upload(isset($_FILES['document']) ? $_FILES['document'] : null, $outgoing ? 'personal_document' : 'partner_document', isset($_POST['title']) ? $_POST['title'] : '', $recipient, $orderId);
            $message = 'Документ загружен.';
        } else { throw new \InvalidArgumentException('Действие не поддерживается.'); }
        $_SESSION['CF_PORTAL_FLASH'] = array('user_id' => $arResult['USER_ID'], 'message' => $message);
        LocalRedirect(Portal::url($view));
        return;
    } catch (\InvalidArgumentException $e) { $portal['post_error'] = $e->getMessage();
    } catch (\DomainException $e) { $portal['post_error'] = $e->getMessage();
    } catch (\Throwable $e) {
        $portal['post_error'] = 'Не удалось сохранить изменения. Повторите позже или свяжитесь с менеджером.';
        if (function_exists('AddMessage2Log')) { AddMessage2Log($e->getMessage(), 'comfysan.portal'); }
    }
}

$load = static function ($key, $callback, $message) use (&$portal) {
    try { $portal[$key] = $callback(); }
    catch (\Throwable $e) {
        $portal['errors'][$key] = $message;
        if (function_exists('AddMessage2Log')) { AddMessage2Log($e->getMessage(), 'comfysan.portal'); }
    }
};
if ($view === 'overview') {
    $load('summary', static function () { return PortalOrders::summary(); }, 'Сводка заказов временно недоступна.');
}
if (in_array($view, array('overview', 'orders'), true)) {
    $status = isset($_GET['cf_status']) && is_string($_GET['cf_status']) ? $_GET['cf_status'] : '';
    $load('orders', static function () use ($page, $status, $view) { return PortalOrders::listing($page, $status, $view === 'overview' ? 5 : Portal::PAGE_SIZE); }, 'Не удалось получить заказы. Свяжитесь с менеджером.');
}
if (in_array($view, array('overview', 'catalog'), true)) {
    $query = isset($_GET['cf_search']) ? $_GET['cf_search'] : '';
    $load('catalog', static function () use ($page, $query, $view) { return PortalCatalog::listing($page, $query, $view === 'overview' ? 4 : Portal::PAGE_SIZE); }, 'Каталог временно недоступен.');
}
if ($view === 'reserves') {
    $load('reservations', static function () use ($page) { return PortalOrders::reservations($page); }, 'Не удалось получить сведения о резервах по заказам сайта.');
}
if (in_array($view, array('documents', 'requests', 'reserves', 'materials'), true)) {
    $kinds = $view === 'reserves' ? array('reserve') : ($view === 'documents' ? array('document', 'reconciliation') : ($view === 'materials' ? array('price') : array()));
    $all = $view === 'requests' && $identity['admin'];
    $requestsPage = Portal::page(isset($_GET['cf_requests_page']) ? $_GET['cf_requests_page'] : 1);
    $load('requests', static function () use ($all, $requestsPage, $kinds) { return PortalRequests::listing($all, $requestsPage, $kinds); }, 'Журнал заявок временно недоступен.');
}
if ($view === 'documents') {
    $load('documents', static function () use ($state) { return Portal::personalDocuments($state); }, 'Персональные документы временно недоступны.');
}
$arResult['PORTAL'] = $portal;
