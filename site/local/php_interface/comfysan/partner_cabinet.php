<?php
namespace Comfysan;
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) { die(); }

final class PartnerCabinet
{
    const SITE = 's2';
    const GROUP_CODE = 'comfysan_partners_confirmed';
    const STORAGE = '/local/var/comfysan-partner';
    const GUARD = "<?php http_response_code(403); exit; __halt_compiler();\n";
    const MAX_UPLOAD = 26214400;

    public static function root()
    {
        return rtrim($_SERVER['DOCUMENT_ROOT'], '/').self::STORAGE;
    }

    public static function identity()
    {
        global $USER;
        $identity = array('authorized' => false, 'approved' => false, 'admin' => false, 'user' => array());
        if (!is_object($USER) || !$USER->IsAuthorized() || (int)$USER->GetID() < 1) { return $identity; }
        $row = \CUser::GetByID((int)$USER->GetID())->Fetch();
        if (!$row || $row['ACTIVE'] !== 'Y') { return $identity; }
        $identity['authorized'] = true;
        $identity['user'] = $row;
        // Read current active memberships from the database, not the session copy.
        $groups = \CUser::GetUserGroupEx((int)$row['ID']);
        while ($group = $groups->Fetch()) {
            if ((int)$group['GROUP_ID'] === 1) { $identity['admin'] = true; }
            if (isset($group['STRING_ID']) && $group['STRING_ID'] === self::GROUP_CODE) { $identity['approved'] = true; }
        }
        $identity['approved'] = $identity['approved'] || $identity['admin'];
        return $identity;
    }

    public static function privateHeaders()
    {
        if (!headers_sent()) {
            header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: 0');
            header('X-Robots-Tag: noindex, nofollow, noarchive');
            header('X-Content-Type-Options: nosniff');
        }
        if (class_exists('\\Bitrix\\Main\\Data\\StaticHtmlCache') && method_exists('\\Bitrix\\Main\\Data\\StaticHtmlCache', 'getInstance')) {
            \Bitrix\Main\Data\StaticHtmlCache::getInstance()->markNonCacheable();
        }
    }

    public static function defaults()
    {
        return array(
            'version' => 1,
            'contact' => array('name' => 'Отдел сотрудничества', 'phone' => '+7 (495) 970-88-54', 'email' => 'info@comfysan.ru'),
            'accounting' => array('name' => 'Бухгалтерия', 'phone' => '', 'email' => ''),
            'managers' => array(), 'assignments' => array(), 'files' => array(), 'news' => array(),
        );
    }

    public static function state()
    {
        $file = self::root().'/state.php';
        if (!is_file($file)) { return self::defaults(); }
        $bytes = @file_get_contents($file, false, null, 0, 2097153);
        if (!is_string($bytes) || strlen($bytes) > 2097152 || substr($bytes, 0, strlen(self::GUARD)) !== self::GUARD) {
            throw new \RuntimeException('Не удалось прочитать настройки кабинета. Проверьте файл состояния.');
        }
        $data = json_decode(substr($bytes, strlen(self::GUARD)), true);
        if (!is_array($data) || !isset($data['version']) || $data['version'] !== 1) { throw new \RuntimeException('Файл настроек кабинета повреждён.'); }
        foreach (array('contact', 'accounting', 'managers', 'assignments', 'files', 'news') as $key) {
            if (!isset($data[$key]) || !is_array($data[$key])) { throw new \RuntimeException('Неверная структура настроек кабинета.'); }
        }
        return $data;
    }

    private static function requireAdmin()
    {
        $identity = self::identity();
        if (!$identity['admin']) { throw new \RuntimeException('Требуются права администратора.'); }
    }

    private static function makeStorage()
    {
        if (!is_dir(self::root()) && !@mkdir(self::root(), 0700, true) && !is_dir(self::root())) { throw new \RuntimeException('Нет прав на создание папки материалов.'); }
        if (is_link(self::root())) { throw new \RuntimeException('Папка материалов не должна быть символической ссылкой.'); }
    }

    private static function writeAll($stream, $bytes)
    {
        $offset = 0;
        while ($offset < strlen($bytes)) {
            $count = fwrite($stream, substr($bytes, $offset));
            if ($count === false || $count === 0) { throw new \RuntimeException('Не удалось записать файл.'); }
            $offset += $count;
        }
    }

    public static function change($callback)
    {
        self::requireAdmin();
        self::writeState($callback);
    }

    private static function writeState($callback)
    {
        self::makeStorage();
        $lock = @fopen(self::root().'/state-lock.php', 'c+b');
        if (!$lock || !flock($lock, LOCK_EX)) { if ($lock) { fclose($lock); } throw new \RuntimeException('Не удалось заблокировать настройки для записи.'); }
        $temporary = '';
        try {
            $state = self::state();
            $callback($state);
            $json = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (!is_string($json) || strlen($json) > 2000000) { throw new \RuntimeException('Не удалось сохранить настройки кабинета.'); }
            $temporary = self::root().'/'.bin2hex(random_bytes(16)).'.php';
            $fp = @fopen($temporary, 'xb');
            if (!$fp) { throw new \RuntimeException('Нет прав на запись настроек кабинета.'); }
            try { self::writeAll($fp, self::GUARD.$json); fflush($fp); } finally { fclose($fp); }
            @chmod($temporary, 0600);
            if (!@rename($temporary, self::root().'/state.php')) { throw new \RuntimeException('Не удалось заменить настройки кабинета.'); }
            $temporary = '';
        } finally {
            if ($temporary !== '') { @unlink($temporary); }
            flock($lock, LOCK_UN); fclose($lock);
        }
    }

    public static function text($value, $limit = 200)
    {
        $value = is_string($value) ? trim(strip_tags($value)) : '';
        if (function_exists('mb_substr')) { return mb_substr($value, 0, $limit, 'UTF-8'); }
        if (!preg_match_all('/./us', $value, $chars)) { return ''; }
        return implode('', array_slice($chars[0], 0, $limit));
    }

    public static function contact($input, $allowEmpty = false)
    {
        $result = array('name' => self::text(isset($input['name']) ? $input['name'] : '', 120), 'phone' => self::text(isset($input['phone']) ? $input['phone'] : '', 80), 'email' => self::text(isset($input['email']) ? $input['email'] : '', 180));
        if (!$allowEmpty && ($result['name'] === '' || ($result['phone'] === '' && $result['email'] === ''))) { throw new \RuntimeException('Укажите название контакта и телефон или email.'); }
        if ($result['email'] !== '' && !filter_var($result['email'], FILTER_VALIDATE_EMAIL)) { throw new \RuntimeException('Проверьте адрес электронной почты.'); }
        return $result;
    }

    public static function phoneUrl($phone)
    {
        $digits = preg_replace('/[^0-9]/', '', (string)$phone);
        return strlen($digits) >= 5 && strlen($digits) <= 20 ? 'tel:'.(substr(trim($phone), 0, 1) === '+' ? '+' : '').$digits : '';
    }

    public static function group()
    {
        $by = 'id'; $order = 'asc';
        $rows = \CGroup::GetList($by, $order, array('STRING_ID' => self::GROUP_CODE), 'N');
        while ($row = $rows->Fetch()) { if ($row['STRING_ID'] === self::GROUP_CODE) { return $row; } }
        return false;
    }

    public static function createGroup()
    {
        self::requireAdmin();
        $existing = self::group();
        if ($existing) {
            if ($existing['ACTIVE'] !== 'Y') { throw new \RuntimeException('Группа уже существует, но отключена. Проверьте её в списке групп Битрикс.'); }
            return (int)$existing['ID'];
        }
        $group = new \CGroup();
        $id = $group->Add(array('ACTIVE' => 'Y', 'C_SORT' => 100, 'NAME' => 'COMFYSAN: подтверждённые партнёры', 'DESCRIPTION' => 'Доступ в партнёрский кабинет s2 после ручного подтверждения дилера.', 'STRING_ID' => self::GROUP_CODE));
        if (!$id) { throw new \RuntimeException('Не удалось создать группу: '.strip_tags($group->LAST_ERROR)); }
        return (int)$id;
    }

    public static function upload($upload, $kind, $title, $recipientId = 0, $orderId = 0)
    {
        $private = in_array($kind, array('personal_document', 'partner_document'), true);
        if ($kind === 'partner_document') {
            $identity = self::identity();
            if (!defined('SITE_ID') || SITE_ID !== self::SITE || !$identity['approved']) { throw new \DomainException('Доступ запрещён.'); }
            $recipientId = (int)$identity['user']['ID'];
        } else { self::requireAdmin(); }
        if (!in_array($kind, array('stock', 'price', 'retail', 'wholesale', 'document', 'personal_document', 'partner_document'), true)) { throw new \InvalidArgumentException('Выберите тип материала.'); }
        if ($private) {
            require_once __DIR__.'/partner_portal.php';
            PartnerPortal::documentTarget((int)$recipientId, (int)$orderId);
        }
        if (!is_array($upload) || !isset($upload['error'], $upload['tmp_name'], $upload['name']) || $upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) { throw new \RuntimeException('Загрузка не завершена. Проверьте файл и ограничение размера на сервере.'); }
        $size = filesize($upload['tmp_name']);
        $name = self::text(basename(str_replace('\\', '/', $upload['name'])), 180);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $allowed = array('xlsx', 'xls', 'csv', 'pdf', 'zip', '7z', 'doc', 'docx', 'dwg', 'dxf', 'ifc', 'rfa', 'rvt', 'skp', 'obj', '3ds', 'stl');
        if ($size < 1 || $size > self::MAX_UPLOAD || !in_array($ext, $allowed, true)) { throw new \RuntimeException('Допустим файл до 25 МБ: таблица, PDF, документ, чертёж, 3D-модель или архив.'); }
        self::makeStorage();
        $container = bin2hex(random_bytes(16)).'.php';
        $path = self::root().'/'.$container;
        $in = @fopen($upload['tmp_name'], 'rb'); $out = @fopen($path, 'xb');
        if (!$in || !$out) { if ($in) { fclose($in); } if ($out) { fclose($out); @unlink($path); } throw new \RuntimeException('Нет прав на сохранение материала.'); }
        try {
            self::writeAll($out, self::GUARD);
            if (stream_copy_to_stream($in, $out) !== $size) { throw new \RuntimeException('Материал записан не полностью.'); }
        } catch (\Throwable $e) { @unlink($path); throw $e; }
        finally { fclose($in); fclose($out); }
        @chmod($path, 0600);
        $id = $kind === 'document' || $private ? 'doc-'.bin2hex(random_bytes(8)) : $kind;
        $record = array('container' => $container, 'kind' => $kind, 'title' => self::text($title, 180), 'name' => $name, 'ext' => $ext, 'size' => $size, 'updated' => date('Y-m-d'));
        if ($private) { $record['recipient_id'] = (int)$recipientId; $record['order_id'] = max(0, (int)$orderId); }
        if ($record['title'] === '') { $record['title'] = $name; }
        $old = null;
        try {
            if ($kind === 'partner_document') {
                self::savePartnerDocument($id, $record);
            } else {
                self::change(static function (&$state) use ($id, $record, &$old) { $old = isset($state['files'][$id]) ? $state['files'][$id] : null; $state['files'][$id] = $record; });
            }
        } catch (\Throwable $e) { @unlink($path); throw $e; }
        if ($old) { self::removeContainer($old); }
        return $id;
    }

    private static function removeContainer($record)
    {
        if (isset($record['container']) && preg_match('/^[a-f0-9]{32}\\.php$/D', $record['container'])) {
            $path = self::root().'/'.$record['container'];
            if (!is_link($path)) { @unlink($path); }
        }
    }

    public static function removeFile($id)
    {
        $removed = null;
        self::change(static function (&$state) use ($id, &$removed) {
            if (!isset($state['files'][$id])) { throw new \RuntimeException('Материал не найден.'); }
            $removed = $state['files'][$id]; unset($state['files'][$id]);
        });
        self::removeContainer($removed);
    }

    public static function openFile($record)
    {
        if (!is_array($record) || !isset($record['size']) || !is_int($record['size']) || $record['size'] < 1) { return false; }
        foreach (array('container', 'name', 'ext', 'title', 'kind', 'updated') as $key) { if (!isset($record[$key]) || !is_string($record[$key])) { return false; } }
        if (!preg_match('/^[a-f0-9]{32}\\.php$/D', $record['container'])) { return false; }
        $path = self::root().'/'.$record['container'];
        if (is_link($path) || !is_file($path) || realpath(dirname($path)) !== realpath(self::root())) { return false; }
        $stream = @fopen($path, 'rb');
        if (!$stream) { return false; }
        $stat = fstat($stream);
        if (fread($stream, strlen(self::GUARD)) !== self::GUARD || !$stat || $stat['size'] - strlen(self::GUARD) !== (int)$record['size']) { fclose($stream); return false; }
        return $stream;
    }

    public static function canReadFile($record, $identity)
    {
        if (!is_array($record) || !$identity['approved']) { return false; }
        if (isset($record['recipient_id'])) {
            return (int)$record['recipient_id'] > 0 && ($identity['admin'] || (int)$record['recipient_id'] === (int)$identity['user']['ID']);
        }
        return !isset($record['kind']) || !in_array($record['kind'], array('personal_document', 'partner_document'), true);
    }

    private static function savePartnerDocument($id, $record)
    {
        $identity = self::identity();
        if (!$identity['approved'] || (int)$record['recipient_id'] !== (int)$identity['user']['ID'] || $record['kind'] !== 'partner_document') { throw new \DomainException('Доступ запрещён.'); }
        self::writeState(static function (&$state) use ($id, $record) { $state['files'][$id] = $record; });
    }

    public static function availableFiles($state, $identity = null)
    {
        if ($identity === null) { $identity = self::identity(); }
        $result = array();
        foreach ($state['files'] as $id => $record) {
            if (!is_string($id) || !preg_match('/^[a-z][a-z0-9-]{0,50}$/D', $id)) { continue; }
            if (!self::canReadFile($record, $identity)) { continue; }
            $stream = self::openFile($record);
            if (!$stream) { continue; }
            fclose($stream);
            $result[$id] = $record;
            $result[$id]['url'] = '/local/tools/comfysan-partner-download.php?file='.rawurlencode($id);
        }
        return $result;
    }

    public static function download($id)
    {
        self::privateHeaders();
        $identity = self::identity();
        if (!defined('SITE_ID') || SITE_ID !== self::SITE || !$identity['approved']) { http_response_code(403); exit('Доступ запрещён'); }
        if (!in_array($_SERVER['REQUEST_METHOD'], array('GET', 'HEAD'), true)) { http_response_code(405); header('Allow: GET, HEAD'); exit; }
        if (!is_string($id) || !preg_match('/^[a-z][a-z0-9-]{0,50}$/D', $id)) { http_response_code(404); exit('Файл не найден'); }
        try { $state = self::state(); } catch (\Throwable $e) { http_response_code(503); exit('Материалы временно недоступны'); }
        $record = isset($state['files'][$id]) ? $state['files'][$id] : null;
        if (!self::canReadFile($record, $identity)) { http_response_code(404); exit('Файл не найден'); }
        $stream = self::openFile($record);
        if (!$stream) { http_response_code(404); exit('Файл не найден'); }
        $ext = preg_match('/^[a-z0-9]{1,8}$/D', $record['ext']) ? $record['ext'] : 'bin';
        while (ob_get_level() > 0) { ob_end_clean(); }
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="comfysan-'.$id.'.'.$ext.'"; filename*=UTF-8\'\''.rawurlencode($record['name']));
        header('Content-Length: '.(int)$record['size']);
        if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') { fpassthru($stream); }
        fclose($stream); exit;
    }
}
