<?php
namespace Comfysan;
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) { die(); }
require_once __DIR__.'/partner_cabinet.php';
require_once __DIR__.'/portal/Orders.php';
require_once __DIR__.'/portal/Catalog.php';
require_once __DIR__.'/portal/Requests.php';

final class PartnerPortal
{
    const CATALOG_IBLOCK = 60;
    const PAGE_SIZE = 12;

    public static function access()
    {
        $identity = PartnerCabinet::identity();
        if (!defined('SITE_ID') || SITE_ID !== PartnerCabinet::SITE || !$identity['approved'] || empty($identity['user']['ID'])) {
            throw new \DomainException('Доступ к партнёрскому кабинету не подтверждён.');
        }
        return $identity;
    }

    public static function module($name)
    {
        if (!\Bitrix\Main\Loader::includeModule($name)) {
            throw new \RuntimeException('Не подключён модуль '.$name.'.');
        }
    }

    public static function view($input)
    {
        $views = array('overview', 'orders', 'catalog', 'reserves', 'documents', 'materials', 'requests');
        return is_string($input) && in_array($input, $views, true) ? $input : 'overview';
    }

    public static function url($view, $params = array())
    {
        return '/personal/?'.http_build_query(array_merge($params, array('cf_view' => self::view($view))), '', '&', PHP_QUERY_RFC3986);
    }

    public static function page($value)
    {
        return is_scalar($value) ? max(1, min(10000, (int)$value)) : 1;
    }

    public static function localUrl($value, $fallback = '/catalog/')
    {
        if (!is_string($value) || !preg_match('~^/(?!/)~', $value) || strpos($value, '\\') !== false || preg_match('/[\x00-\x20\x7f]/', $value)) { return $fallback; }
        return $value;
    }

    public static function money($amount, $currency)
    {
        $currencies = array('RUB' => '₽', 'RUR' => '₽', 'USD' => '$', 'EUR' => '€');
        $currency = preg_match('/^[A-Z]{3}$/D', (string)$currency) ? $currency : '';
        return number_format((float)$amount, 2, ',', ' ').' '.(isset($currencies[$currency]) ? $currencies[$currency] : $currency);
    }

    public static function date($value)
    {
        if (is_object($value) && method_exists($value, 'format')) { return $value->format('d.m.Y'); }
        if (is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $m)) { return $m[3].'.'.$m[2].'.'.$m[1]; }
        return '';
    }

    public static function personalDocuments($state)
    {
        $identity = self::access();
        $files = PartnerCabinet::availableFiles($state, $identity);
        $result = array();
        foreach ($files as $id => $file) {
            if (!in_array($file['kind'], array('personal_document', 'partner_document'), true)) { continue; }
            $file['url'] = '/local/tools/comfysan-portal-download.php?file='.rawurlencode($id);
            $result[] = $file;
        }
        usort($result, static function ($a, $b) { return strcmp($b['updated'], $a['updated']); });
        return $result;
    }

    public static function documentTarget($recipientId, $orderId)
    {
        $user = \CUser::GetByID((int)$recipientId)->Fetch();
        if (!$user || $user['ACTIVE'] !== 'Y') { throw new \InvalidArgumentException('Получатель не найден или отключён.'); }
        if ((int)$orderId > 0) { PortalOrders::ownedOrder((int)$orderId, (int)$recipientId); }
    }
}
