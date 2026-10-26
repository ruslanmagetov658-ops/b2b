<?php
require __DIR__.'/bitrix.php';
$_SERVER['DOCUMENT_ROOT'] = getenv('CF_TEST_ROOT');
if (!$_SERVER['DOCUMENT_ROOT'] || !is_dir($_SERVER['DOCUMENT_ROOT'])) { throw new RuntimeException('Missing fixture root'); }
$phpInterface = $_SERVER['DOCUMENT_ROOT'].'/local/php_interface';
if (!is_dir(dirname($phpInterface))) { mkdir(dirname($phpInterface), 0700, true); }
if (!file_exists($phpInterface)) { symlink(dirname(__DIR__, 2).'/site/local/php_interface', $phpInterface); }
$prolog = $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
if (!is_dir(dirname($prolog))) { mkdir(dirname($prolog), 0700, true); }
file_put_contents($prolog, "<?php // Bitrix core is stubbed by the fixture router.\n");
$USER->id = 1;
require dirname(__DIR__, 2).'/site/local/php_interface/comfysan/partner_cabinet.php';
$files = array();
foreach (array(
    'doc-owner' => array('a', 'personal_document', 42, 'Документ первого партнёра', 'OWNER-42-CONTENT'),
    'doc-other' => array('b', 'personal_document', 43, 'Документ второго партнёра', 'OTHER-43-PRIVATE-CONTENT'),
    'doc-common' => array('c', 'document', 0, 'Общие условия сотрудничества', 'SHARED-CONTENT'),
    'stock' => array('d', 'stock', 0, 'Остатки', 'STOCK-CONTENT'),
) as $id => $entry) {
    $files[$id] = array('container' => str_repeat($entry[0], 32).'.php', 'kind' => $entry[1], 'title' => $entry[3], 'name' => $id.'.pdf', 'ext' => 'pdf', 'size' => strlen($entry[4]), 'updated' => '2026-10-26');
    if ($entry[2]) { $files[$id]['recipient_id'] = $entry[2]; $files[$id]['order_id'] = 0; }
}
\Comfysan\PartnerCabinet::change(static function (&$state) use ($files) { $state['files'] = $files; });
foreach ($files as $id => $record) {
    $content = $id === 'doc-owner' ? 'OWNER-42-CONTENT' : ($id === 'doc-other' ? 'OTHER-43-PRIVATE-CONTENT' : ($id === 'stock' ? 'STOCK-CONTENT' : 'SHARED-CONTENT'));
    file_put_contents(\Comfysan\PartnerCabinet::root().'/'.$record['container'], \Comfysan\PartnerCabinet::GUARD.$content);
}
