<?php
namespace Comfysan;
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) { die(); }

final class PortalOrders
{
    public static function filter($userId, $status = '')
    {
        if ((int)$userId < 1) { throw new \DomainException('Требуется авторизация.'); }
        $filter = array('=USER_ID' => (int)$userId, '=LID' => PartnerCabinet::SITE);
        if ($status === 'open') { $filter['=CANCELED'] = 'N'; $filter['!STATUS_ID'] = 'F'; }
        if ($status === 'completed') { $filter['=CANCELED'] = 'N'; $filter['=STATUS_ID'] = 'F'; }
        if ($status === 'unpaid') { $filter['=CANCELED'] = 'N'; $filter['=PAYED'] = 'N'; }
        if ($status === 'cancelled') { $filter['=CANCELED'] = 'Y'; }
        return $filter;
    }

    public static function summary()
    {
        $identity = PartnerPortal::access();
        PartnerPortal::module('sale');
        $id = (int)$identity['user']['ID'];
        return array(
            'total' => \Bitrix\Sale\Internals\OrderTable::getCount(self::filter($id)),
            'open' => \Bitrix\Sale\Internals\OrderTable::getCount(self::filter($id, 'open')),
            'unpaid' => \Bitrix\Sale\Internals\OrderTable::getCount(self::filter($id, 'unpaid')),
            'completed' => \Bitrix\Sale\Internals\OrderTable::getCount(self::filter($id, 'completed')),
        );
    }

    public static function listing($page = 1, $status = '', $size = PartnerPortal::PAGE_SIZE)
    {
        $identity = PartnerPortal::access();
        PartnerPortal::module('sale');
        $filter = self::filter((int)$identity['user']['ID'], $status);
        $size = max(1, min(24, (int)$size));
        $total = \Bitrix\Sale\Internals\OrderTable::getCount($filter);
        $pages = max(1, (int)ceil($total / $size));
        $page = min($pages, PartnerPortal::page($page));
        $rows = \Bitrix\Sale\Internals\OrderTable::getList(array(
            'select' => array('ID', 'ACCOUNT_NUMBER', 'DATE_INSERT', 'STATUS_ID', 'PRICE', 'CURRENCY', 'PAYED', 'DEDUCTED', 'CANCELED'),
            'filter' => $filter, 'order' => array('ID' => 'DESC'), 'limit' => $size, 'offset' => ($page - 1) * $size,
        ))->fetchAll();
        $names = array();
        $statuses = \Bitrix\Sale\Internals\StatusLangTable::getList(array('select' => array('STATUS_ID', 'NAME'), 'filter' => array('=LID' => defined('LANGUAGE_ID') ? LANGUAGE_ID : 'ru')));
        while ($row = $statuses->fetch()) { $names[$row['STATUS_ID']] = $row['NAME']; }
        foreach ($rows as &$row) {
            $row['STATUS_NAME'] = $row['CANCELED'] === 'Y' ? 'Отменён' : (isset($names[$row['STATUS_ID']]) ? $names[$row['STATUS_ID']] : $row['STATUS_ID']);
            $row['DETAIL_URL'] = '/personal/order/'.(int)$row['ID'].'/';
        }
        unset($row);
        return array('items' => $rows, 'page' => $page, 'pages' => $pages, 'total' => $total);
    }

    public static function ownedOrder($orderId, $userId = null)
    {
        $identity = PartnerPortal::access();
        PartnerPortal::module('sale');
        if ($userId === null) { $userId = (int)$identity['user']['ID']; }
        if ((int)$userId !== (int)$identity['user']['ID'] && !$identity['admin']) { throw new \DomainException('Заказ недоступен.'); }
        $order = \Bitrix\Sale\Order::load((int)$orderId);
        if (!$order || (int)$order->getUserId() !== (int)$userId || $order->getSiteId() !== PartnerCabinet::SITE) {
            throw new \InvalidArgumentException('Заказ не найден у указанного получателя на этом сайте.');
        }
        return $order;
    }

    public static function reservations($page = 1)
    {
        $orders = self::listing($page, 'open');
        $items = array();
        foreach ($orders['items'] as $row) {
            $order = self::ownedOrder($row['ID']);
            foreach ($order->getShipmentCollection() as $shipment) {
                if ($shipment->getField('DEDUCTED') === 'Y') { continue; }
                foreach ($shipment->getShipmentItemCollection() as $item) {
                    if (!method_exists($item, 'getReservedQuantity')) { throw new \RuntimeException('Версия модуля sale не предоставляет количество резерва.'); }
                    $quantity = (float)$item->getReservedQuantity();
                    if ($quantity <= 0) { continue; }
                    $basket = $order->getBasket()->getItemById((int)$item->getField('BASKET_ID'));
                    $key = $row['ID'].':'.(int)$item->getField('BASKET_ID');
                    if (!isset($items[$key])) {
                        $items[$key] = array('order_id' => $row['ID'], 'order_number' => $row['ACCOUNT_NUMBER'], 'name' => $basket ? $basket->getField('NAME') : 'Товар заказа', 'quantity' => 0, 'url' => $row['DETAIL_URL']);
                    }
                    $items[$key]['quantity'] += $quantity;
                }
            }
        }
        return array('items' => array_values($items), 'page' => $orders['page'], 'pages' => $orders['pages'], 'orders_total' => $orders['total']);
    }
}
