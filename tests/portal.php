<?php
require __DIR__.'/fixtures/bitrix.php';
$_SERVER['DOCUMENT_ROOT'] = sys_get_temp_dir().'/comfysan-tests-'.bin2hex(random_bytes(8));
$_SESSION = array('csrf' => 'test-csrf');
require dirname(__DIR__).'/site/local/php_interface/comfysan/partner_portal.php';
use Comfysan\PartnerCabinet as Cabinet;
use Comfysan\PartnerPortal as Portal;
use Comfysan\PortalRequests as Requests;
use Comfysan\PortalOrders as Orders;
use Comfysan\PortalCatalog as Catalog;
$checks = 0;
function ok($condition, $name) { global $checks; if (!$condition) { throw new RuntimeException('FAIL: '.$name); } $checks++; }
function rejects($callback, $name) { try { $callback(); } catch (Throwable $e) { ok(true, $name); return; } ok(false, $name); }
function currentUser($id) { $GLOBALS['USER']->id = $id; }
try {
    foreach (array(0, 44, 45) as $id) { currentUser($id); rejects(static function () { Portal::access(); }, 'unauthorized/pending/inactive denied'); }
    currentUser(42);
    ok(Portal::access()['approved'], 'approved partner allowed');
    $GLOBALS['test_groups'][42] = array();
    rejects(static function () { Portal::access(); }, 'database membership revocation takes effect');
    $GLOBALS['test_groups'][42] = array(7);
    ok(Orders::summary() === array('total' => 2, 'open' => 1, 'unpaid' => 1, 'completed' => 1), 'summary scoped by user and site');
    ok(count(Orders::listing()['items']) === 2, 'only own site orders returned');
    ok(Orders::listing(9000)['page'] === 1, 'out of range order page clamped');
    rejects(static function () { Orders::ownedOrder(102); }, 'other user order denied');
    rejects(static function () { Orders::ownedOrder(103); }, 'other site order denied');
    rejects(static function () { Orders::ownedOrder(102, 43); }, 'forged recipient denied');
    ok(Orders::reservations()['items'][0]['quantity'] === 2.0, 'reserved quantity read from owned shipment');
    ok(Catalog::listing()['total'] === 4, 'catalog from configured iblock');
    rejects(static function () { Catalog::find(999); }, 'unknown catalog item rejected');
    foreach (array('//evil.test', '/\\evil.test', 'javascript:alert(1)', "/\nevil") as $url) { ok(Portal::localUrl($url) === '/catalog/', 'unsafe URL denied'); }
    ok(Portal::localUrl('/catalog/item/') === '/catalog/item/', 'local product URL retained');
    ok(Portal::view('../../secret') === 'overview', 'view traversal rejected');
    rejects(static function () { Cabinet::change(static function (&$state) { $state['contact']['name'] = 'hacked'; }); }, 'partner cannot change shared settings');
    $input = array('request_kind' => 'reserve', 'submission_id' => str_repeat('a', 32), 'product_id' => 1, 'quantity' => '2,5', 'comment' => '<b>Размер</b>');
    $requestId = Requests::create($input);
    ok(Requests::create($input) === $requestId, 'duplicate submission idempotent');
    ok(Requests::listing()['total'] === 1, 'idempotency persists exactly one request');
    ok(Requests::listing()['items'][0]['details']['quantity'] === 2.5, 'decimal quantity parsed');
    ok(Requests::listing()['items'][0]['details']['comment'] === 'Размер', 'request HTML stripped');
    rejects(static function () use ($input) { $input['quantity'] = '-1'; Requests::create($input); }, 'negative quantity denied');
    rejects(static function () { Requests::create(array('request_kind' => 'reconciliation', 'submission_id' => str_repeat('b', 32), 'date_from' => '2026-02-30', 'date_to' => '2026-03-01')); }, 'invalid date rejected');
    rejects(static function () { Requests::create(array('request_kind' => 'reconciliation', 'submission_id' => str_repeat('b', 32), 'date_from' => '2026-03-02', 'date_to' => '2026-03-01')); }, 'reversed period rejected');
    rejects(static function () use ($requestId) { Requests::update(array('request_id' => $requestId, 'status' => 'done', 'reply' => 'fake')); }, 'partner cannot reply as staff');
    currentUser(43);
    ok(Requests::listing()['total'] === 0, 'request ownership enforced');
    rejects(static function () { Requests::listing(true); }, 'partner cannot read all requests');
    $private = array('recipient_id' => 42, 'kind' => 'personal_document');
    ok(!Cabinet::canReadFile($private, Cabinet::identity()), 'private document hidden from other partner');
    currentUser(42);
    ok(Cabinet::canReadFile($private, Cabinet::identity()), 'private document readable by owner');
    ok(!Cabinet::canReadFile(array('kind' => 'personal_document'), Cabinet::identity()), 'private document with missing owner fails closed');
    currentUser(1);
    ok(Cabinet::canReadFile($private, Cabinet::identity()), 'private document readable by administrator');
    ok(Requests::listing(true)['total'] === 1, 'administrator sees request queue');
    Requests::update(array('request_id' => $requestId, 'status' => 'done', 'reply' => 'Уточнено в 1С.'));
    currentUser(42);
    ok(Requests::listing()['items'][0]['reply'] === 'Уточнено в 1С.', 'staff response visible to owner');
    $guarded = file_get_contents(Cabinet::root().'/portal-requests.php');
    ok(strpos($guarded, Cabinet::GUARD) === 0, 'request storage protected by PHP guard');
    file_put_contents(Cabinet::root().'/portal-requests.php', 'corrupt');
    rejects(static function () { Requests::listing(); }, 'corrupt request store reported');
    ok(file_get_contents(Cabinet::root().'/portal-requests.php') === 'corrupt', 'corrupt data not overwritten by reads');
    echo 'PASS '.$checks." behavioral checks (Bitrix core test doubles; actual core not available).\n";
} finally {
    if (is_dir($_SERVER['DOCUMENT_ROOT'])) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($_SERVER['DOCUMENT_ROOT'], FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($iterator as $file) { if ($file->isDir()) { rmdir($file->getPathname()); } else { unlink($file->getPathname()); } }
        rmdir($_SERVER['DOCUMENT_ROOT']);
    }
}
