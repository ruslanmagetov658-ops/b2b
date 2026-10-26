<?php
namespace Comfysan;
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) { die(); }

final class PortalCatalog
{
    private static function baseFilter()
    {
        PartnerPortal::access();
        PartnerPortal::module('iblock');
        return array('IBLOCK_ID' => PartnerPortal::CATALOG_IBLOCK, 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y', 'CHECK_PERMISSIONS' => 'Y', 'MIN_PERMISSION' => 'R');
    }

    private static function normalize($row)
    {
        $picture = !empty($row['PREVIEW_PICTURE']) ? (int)$row['PREVIEW_PICTURE'] : (int)$row['DETAIL_PICTURE'];
        return array(
            'id' => (int)$row['ID'], 'name' => $row['NAME'],
            'article' => isset($row['PROPERTY_CML2_ARTICLE_VALUE']) ? (string)$row['PROPERTY_CML2_ARTICLE_VALUE'] : '',
            'url' => PartnerPortal::localUrl(isset($row['DETAIL_PAGE_URL']) ? $row['DETAIL_PAGE_URL'] : ''),
            'picture' => $picture ? PartnerPortal::localUrl(\CFile::GetPath($picture), '') : '',
        );
    }

    public static function listing($page = 1, $query = '', $size = PartnerPortal::PAGE_SIZE)
    {
        $filter = self::baseFilter();
        $query = PartnerCabinet::text($query, 100);
        if ($query !== '') { $filter[] = array('LOGIC' => 'OR', array('%NAME' => $query), array('%PROPERTY_CML2_ARTICLE' => $query)); }
        $rows = \CIBlockElement::GetList(array('SORT' => 'ASC', 'ID' => 'DESC'), $filter, false,
            array('nPageSize' => max(1, min(24, (int)$size)), 'iNumPage' => PartnerPortal::page($page)),
            array('ID', 'IBLOCK_ID', 'NAME', 'CODE', 'IBLOCK_SECTION_ID', 'DETAIL_PAGE_URL', 'PREVIEW_PICTURE', 'DETAIL_PICTURE', 'PROPERTY_CML2_ARTICLE'));
        $items = array();
        while ($row = $rows->GetNext(false, false)) { $items[] = self::normalize($row); }
        return array('items' => $items, 'page' => max(1, (int)$rows->NavPageNomer), 'pages' => max(1, (int)$rows->NavPageCount), 'total' => (int)$rows->NavRecordCount, 'query' => $query);
    }

    public static function find($id)
    {
        $filter = self::baseFilter();
        $filter['ID'] = (int)$id;
        $row = \CIBlockElement::GetList(array(), $filter, false, false, array('ID', 'IBLOCK_ID', 'NAME', 'DETAIL_PAGE_URL', 'PREVIEW_PICTURE', 'DETAIL_PICTURE', 'PROPERTY_CML2_ARTICLE'))->GetNext(false, false);
        if (!$row) { throw new \InvalidArgumentException('Товар не найден в доступном каталоге.'); }
        return self::normalize($row);
    }
}
