<?php
define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('BX_COMPOSITE_IGNORE', true);
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/local/php_interface/comfysan/partner_cabinet.php';
\Comfysan\PartnerCabinet::download(isset($_GET['file']) ? $_GET['file'] : '');
