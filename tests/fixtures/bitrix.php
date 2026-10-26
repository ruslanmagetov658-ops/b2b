<?php
// Test doubles for unavailable proprietary Bitrix core; never part of the upload package.
namespace {
    if (!defined('B_PROLOG_INCLUDED')) { define('B_PROLOG_INCLUDED', true); }
    if (!defined('SITE_ID')) { define('SITE_ID', 's2'); }
    if (!defined('LANGUAGE_ID')) { define('LANGUAGE_ID', 'ru'); }
    $GLOBALS['test_module_failure'] = '';
    $GLOBALS['test_users'] = array(
        1 => array('ID' => 1, 'ACTIVE' => 'Y', 'NAME' => 'Администратор', 'LAST_NAME' => '', 'WORK_COMPANY' => 'COMFYSAN', 'EMAIL' => 'admin@example.test'),
        42 => array('ID' => 42, 'ACTIVE' => 'Y', 'NAME' => 'Иван', 'LAST_NAME' => 'Петров', 'WORK_COMPANY' => 'ООО Тестовый партнёр', 'EMAIL' => 'partner@example.test'),
        43 => array('ID' => 43, 'ACTIVE' => 'Y', 'NAME' => 'Другой', 'LAST_NAME' => 'Партнёр', 'WORK_COMPANY' => 'Другая компания', 'EMAIL' => 'other@example.test'),
        44 => array('ID' => 44, 'ACTIVE' => 'Y', 'NAME' => 'Ожидает', 'LAST_NAME' => '', 'WORK_COMPANY' => '', 'EMAIL' => 'pending@example.test'),
        45 => array('ID' => 45, 'ACTIVE' => 'N', 'NAME' => 'Отключён', 'LAST_NAME' => '', 'WORK_COMPANY' => '', 'EMAIL' => 'inactive@example.test'),
    );
    $GLOBALS['test_groups'] = array(1 => array(1), 42 => array(7), 43 => array(7), 44 => array(), 45 => array(7));
    class TestResult {
        private $rows; private $index = 0;
        public $NavPageNomer = 1; public $NavPageCount = 1; public $NavRecordCount = 0;
        public function __construct($rows) { $this->rows = array_values($rows); $this->NavRecordCount = count($rows); }
        public function Fetch() { return isset($this->rows[$this->index]) ? $this->rows[$this->index++] : false; }
        public function fetchAll() { return $this->rows; }
        public function GetNext($a = false, $b = false) { return $this->Fetch(); }
    }
    class CUser {
        public $id;
        public function __construct($id) { $this->id = $id; }
        public function IsAuthorized() { return $this->id > 0; }
        public function GetID() { return $this->id; }
        public static function GetByID($id) { return new TestResult(isset($GLOBALS['test_users'][$id]) ? array($GLOBALS['test_users'][$id]) : array()); }
        public static function GetUserGroupEx($id) {
            return new TestResult(array_map(static function ($group) { return array('GROUP_ID' => $group, 'STRING_ID' => $group === 7 ? 'comfysan_partners_confirmed' : 'administrators'); }, isset($GLOBALS['test_groups'][$id]) ? $GLOBALS['test_groups'][$id] : array()));
        }
    }
    class TestApplication { public function SetTitle($title) {} }
    $USER = new CUser(42); $APPLICATION = new TestApplication();
    $GLOBALS['test_orders'] = array(
        array('ID' => 100, 'USER_ID' => 42, 'LID' => 's2', 'ACCOUNT_NUMBER' => 'CF-100', 'DATE_INSERT' => new \DateTimeImmutable('2026-10-20'), 'STATUS_ID' => 'N', 'PRICE' => 18900, 'CURRENCY' => 'RUB', 'PAYED' => 'N', 'DEDUCTED' => 'N', 'CANCELED' => 'N'),
        array('ID' => 101, 'USER_ID' => 42, 'LID' => 's2', 'ACCOUNT_NUMBER' => 'CF-101', 'DATE_INSERT' => new \DateTimeImmutable('2026-10-21'), 'STATUS_ID' => 'F', 'PRICE' => 26000, 'CURRENCY' => 'RUB', 'PAYED' => 'Y', 'DEDUCTED' => 'Y', 'CANCELED' => 'N'),
        array('ID' => 102, 'USER_ID' => 43, 'LID' => 's2', 'ACCOUNT_NUMBER' => 'OTHER-SECRET-ORDER', 'DATE_INSERT' => new \DateTimeImmutable('2026-10-22'), 'STATUS_ID' => 'N', 'PRICE' => 99, 'CURRENCY' => 'RUB', 'PAYED' => 'N', 'DEDUCTED' => 'N', 'CANCELED' => 'N'),
        array('ID' => 103, 'USER_ID' => 42, 'LID' => 's1', 'ACCOUNT_NUMBER' => 'OTHER-SITE-ORDER', 'DATE_INSERT' => new \DateTimeImmutable('2026-10-22'), 'STATUS_ID' => 'N', 'PRICE' => 99, 'CURRENCY' => 'RUB', 'PAYED' => 'N', 'DEDUCTED' => 'N', 'CANCELED' => 'N'),
    );
    class TestShipmentItem { public function getReservedQuantity() { return 2; } public function getField($key) { return 501; } }
    class TestShipment { public function getField($key) { return 'N'; } public function getShipmentItemCollection() { return array(new TestShipmentItem()); } }
    class TestBasketItem { public function getField($key) { return 'Полотенцесушитель тестовый'; } }
    class TestBasket { public function getItemById($id) { return new TestBasketItem(); } }
    class TestOrder {
        private $row;
        public function __construct($row) { $this->row = $row; }
        public function getUserId() { return $this->row['USER_ID']; }
        public function getSiteId() { return $this->row['LID']; }
        public function getShipmentCollection() { return array(new TestShipment()); }
        public function getBasket() { return new TestBasket(); }
    }
    class CIBlockElement {
        public static function GetList($sort, $filter, $group, $nav, $select) {
            if ($filter['IBLOCK_ID'] !== 60 || $filter['CHECK_PERMISSIONS'] !== 'Y' || $filter['ACTIVE'] !== 'Y') { throw new \RuntimeException('Missing catalog permission filter'); }
            $rows = array();
            foreach (array(1 => 'Полотенцесушитель Лесенка 500 × 800', 2 => 'Полотенцесушитель Прямой 400 × 600', 3 => 'Полотенцесушитель электрический', 4 => 'Комплект подключения') as $id => $name) {
                if (isset($filter['ID']) && (int)$filter['ID'] !== $id) { continue; }
                if (isset($filter[0][0]['%NAME']) && stripos($name, $filter[0][0]['%NAME']) === false && stripos('CF-00'.$id, $filter[0][0]['%NAME']) === false) { continue; }
                $rows[] = array('ID' => $id, 'NAME' => $name, 'PREVIEW_PICTURE' => $id, 'DETAIL_PICTURE' => 0, 'DETAIL_PAGE_URL' => '/catalog/test-'.$id.'/', 'PROPERTY_CML2_ARTICLE_VALUE' => 'CF-00'.$id);
            }
            $total = count($rows);
            $result = new TestResult($rows);
            if ($nav) {
                $pages = max(1, (int)ceil($total / $nav['nPageSize'])); $page = min($pages, $nav['iNumPage']);
                $result = new TestResult(array_slice($rows, ($page - 1) * $nav['nPageSize'], $nav['nPageSize']));
                $result->NavPageNomer = $page; $result->NavPageCount = $pages; $result->NavRecordCount = $total;
            }
            return $result;
        }
    }
    class CFile { public static function GetPath($id) { return '/fixture-product.svg'; } }
    function bitrix_sessid_post() { return '<input type="hidden" name="sessid" value="'.htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8').'">'; }
    function check_bitrix_sessid() { return isset($_POST['sessid']) && is_string($_POST['sessid']) && hash_equals($_SESSION['csrf'], $_POST['sessid']); }
    function LocalRedirect($url) { header('Location: '.$url, true, 303); exit; }
    function AddMessage2Log($message, $module) { error_log($module.': '.$message); }
}
namespace Bitrix\Main {
    class Loader { public static function includeModule($name) { return $GLOBALS['test_module_failure'] !== $name; } }
}
namespace Bitrix\Sale\Internals {
    class OrderTable {
        private static function matching($filter) {
            return array_values(array_filter($GLOBALS['test_orders'], static function ($row) use ($filter) {
                foreach ($filter as $key => $value) {
                    $field = ltrim($key, '=!');
                    if ($key[0] === '!') { if ($row[$field] === $value) { return false; } }
                    elseif ($row[$field] !== $value) { return false; }
                }
                return true;
            }));
        }
        public static function getCount($filter) { return count(self::matching($filter)); }
        public static function getList($params) {
            $rows = self::matching($params['filter']);
            usort($rows, static function ($a, $b) { return $b['ID'] - $a['ID']; });
            return new \TestResult(array_slice($rows, $params['offset'], $params['limit']));
        }
    }
    class StatusLangTable { public static function getList($params) { return new \TestResult(array(array('STATUS_ID' => 'N', 'NAME' => 'Принят'), array('STATUS_ID' => 'F', 'NAME' => 'Выполнен'))); } }
}
namespace Bitrix\Sale {
    class Order {
        public static function load($id) { foreach ($GLOBALS['test_orders'] as $row) { if ((int)$row['ID'] === (int)$id) { return new \TestOrder($row); } } return null; }
    }
}
