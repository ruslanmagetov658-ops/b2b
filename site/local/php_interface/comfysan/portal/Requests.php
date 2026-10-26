<?php
namespace Comfysan;
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) { die(); }

final class PortalRequests
{
    const MAX_BYTES = 2097152;

    public static function statuses()
    {
        return array('new' => 'Получена', 'in_work' => 'В работе', 'done' => 'Обработана', 'rejected' => 'Отклонена');
    }

    public static function kinds()
    {
        return array('reserve' => 'Заявка на резерв', 'reconciliation' => 'Акт сверки', 'document' => 'Запрос документа', 'price' => 'Персональный прайс');
    }

    private static function path()
    {
        return PartnerCabinet::root().'/portal-requests.php';
    }

    private static function read()
    {
        $path = self::path();
        if (is_link($path)) { throw new \RuntimeException('Недопустимое расположение журнала заявок.'); }
        if (!is_file($path)) { return array('version' => 1, 'requests' => array()); }
        $bytes = file_get_contents($path, false, null, 0, self::MAX_BYTES + 1);
        if (!is_string($bytes) || strlen($bytes) > self::MAX_BYTES || substr($bytes, 0, strlen(PartnerCabinet::GUARD)) !== PartnerCabinet::GUARD) {
            throw new \RuntimeException('Журнал заявок недоступен.');
        }
        $data = json_decode(substr($bytes, strlen(PartnerCabinet::GUARD)), true);
        if (!is_array($data) || !isset($data['version'], $data['requests']) || $data['version'] !== 1 || !is_array($data['requests'])) {
            throw new \RuntimeException('Журнал заявок повреждён.');
        }
        return $data;
    }

    private static function transaction($callback)
    {
        $root = PartnerCabinet::root();
        if (is_link($root) || (!is_dir($root) && !mkdir($root, 0700, true) && !is_dir($root))) { throw new \RuntimeException('Журнал заявок недоступен для записи.'); }
        $lockPath = $root.'/portal-requests-lock.php';
        if (is_link($lockPath)) { throw new \RuntimeException('Недопустимый файл блокировки.'); }
        $lock = fopen($lockPath, 'c+b');
        if (!$lock || !flock($lock, LOCK_EX)) { if ($lock) { fclose($lock); } throw new \RuntimeException('Не удалось сохранить заявку.'); }
        $temp = '';
        try {
            $data = self::read();
            $result = $callback($data['requests']);
            $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (!is_string($json) || strlen($json) + strlen(PartnerCabinet::GUARD) > self::MAX_BYTES) { throw new \RuntimeException('Журнал заполнен. Свяжитесь с менеджером.'); }
            $temp = $root.'/'.bin2hex(random_bytes(16)).'.php';
            $bytes = PartnerCabinet::GUARD.$json;
            if (file_put_contents($temp, $bytes, LOCK_EX) !== strlen($bytes)) { throw new \RuntimeException('Не удалось сохранить заявку.'); }
            chmod($temp, 0600);
            if (!rename($temp, self::path())) { throw new \RuntimeException('Не удалось сохранить заявку.'); }
            $temp = '';
            return $result;
        } finally {
            if ($temp !== '') { @unlink($temp); }
            flock($lock, LOCK_UN); fclose($lock);
        }
    }

    private static function validDate($input)
    {
        if (!is_string($input)) { throw new \InvalidArgumentException('Укажите даты периода.'); }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $input);
        if (!$date || $date->format('Y-m-d') !== $input) { throw new \InvalidArgumentException('Проверьте даты периода.'); }
        return $input;
    }

    public static function create($input)
    {
        $identity = PartnerPortal::access();
        $kind = isset($input['request_kind']) && is_string($input['request_kind']) ? $input['request_kind'] : '';
        if (!isset(self::kinds()[$kind])) { throw new \InvalidArgumentException('Выберите тип заявки.'); }
        $key = isset($input['submission_id']) && is_string($input['submission_id']) ? $input['submission_id'] : '';
        if (!preg_match('/^[a-f0-9]{32}$/D', $key)) { throw new \InvalidArgumentException('Обновите страницу и отправьте форму снова.'); }
        $details = array('comment' => PartnerCabinet::text(isset($input['comment']) ? $input['comment'] : '', 2000));
        if ($kind === 'reserve') {
            $quantity = isset($input['quantity']) && is_scalar($input['quantity']) ? (string)$input['quantity'] : '';
            if (!preg_match('/^\d{1,6}([.,]\d{1,3})?$/D', $quantity) || (float)str_replace(',', '.', $quantity) <= 0) { throw new \InvalidArgumentException('Укажите положительное количество товара.'); }
            $details['quantity'] = (float)str_replace(',', '.', $quantity);
            $productId = isset($input['product_id']) && is_scalar($input['product_id']) ? (int)$input['product_id'] : 0;
            if ($productId > 0) {
                $product = PortalCatalog::find($productId);
                $details['product_id'] = $product['id']; $details['product'] = $product['name']; $details['article'] = $product['article'];
            } else {
                $details['product'] = PartnerCabinet::text(isset($input['product']) ? $input['product'] : '', 180);
                if ($details['product'] === '') { throw new \InvalidArgumentException('Укажите товар или артикул.'); }
            }
        }
        if ($kind === 'reconciliation') {
            $details['from'] = self::validDate(isset($input['date_from']) ? $input['date_from'] : null);
            $details['to'] = self::validDate(isset($input['date_to']) ? $input['date_to'] : null);
            if ($details['from'] > $details['to']) { throw new \InvalidArgumentException('Начало периода должно быть не позже его окончания.'); }
        }
        if ($kind === 'document' && $details['comment'] === '') { throw new \InvalidArgumentException('Напишите, какой документ требуется.'); }
        $user = $identity['user'];
        $record = array('id' => bin2hex(random_bytes(16)), 'key' => $key, 'user_id' => (int)$user['ID'],
            'user_name' => PartnerCabinet::text(trim((isset($user['NAME']) ? $user['NAME'] : '').' '.(isset($user['LAST_NAME']) ? $user['LAST_NAME'] : '')), 180),
            'company' => PartnerCabinet::text(isset($user['WORK_COMPANY']) ? $user['WORK_COMPANY'] : '', 180),
            'kind' => $kind, 'details' => $details, 'status' => 'new', 'reply' => '', 'created' => date('c'), 'updated' => date('c'));
        return self::transaction(static function (&$requests) use ($record) {
            $recent = 0;
            foreach ($requests as $request) {
                if ((int)$request['user_id'] !== $record['user_id']) { continue; }
                if ($request['key'] === $record['key']) { return $request['id']; }
                if (strtotime($request['created']) >= time() - 60) { $recent++; }
            }
            if ($recent >= 10) { throw new \InvalidArgumentException('Слишком много заявок за минуту. Повторите отправку немного позже.'); }
            $requests[$record['id']] = $record;
            return $record['id'];
        });
    }

    public static function listing($all = false, $page = 1, $kinds = array())
    {
        $identity = PartnerPortal::access();
        if ($all && !$identity['admin']) { throw new \DomainException('Требуются права администратора.'); }
        $data = self::read();
        $rows = array_filter($data['requests'], static function ($row) use ($identity, $all, $kinds) {
            return ($all || (int)$row['user_id'] === (int)$identity['user']['ID']) && (!$kinds || in_array($row['kind'], $kinds, true));
        });
        usort($rows, static function ($a, $b) { return strcmp($b['created'], $a['created']); });
        $pages = max(1, (int)ceil(count($rows) / 20));
        $page = min($pages, PartnerPortal::page($page));
        return array('items' => array_slice($rows, ($page - 1) * 20, 20), 'total' => count($rows), 'page' => $page, 'pages' => $pages);
    }

    public static function update($input)
    {
        $identity = PartnerPortal::access();
        if (!$identity['admin']) { throw new \DomainException('Требуются права администратора.'); }
        $id = isset($input['request_id']) && is_string($input['request_id']) ? $input['request_id'] : '';
        $status = isset($input['status']) && is_string($input['status']) ? $input['status'] : '';
        if (!preg_match('/^[a-f0-9]{32}$/D', $id) || !isset(self::statuses()[$status])) { throw new \InvalidArgumentException('Проверьте заявку и статус.'); }
        $reply = PartnerCabinet::text(isset($input['reply']) ? $input['reply'] : '', 2000);
        if (in_array($status, array('done', 'rejected'), true) && $reply === '') { throw new \InvalidArgumentException('Добавьте ответ партнёру.'); }
        self::transaction(static function (&$requests) use ($id, $status, $reply) {
            if (!isset($requests[$id])) { throw new \InvalidArgumentException('Заявка не найдена.'); }
            $requests[$id]['status'] = $status; $requests[$id]['reply'] = $reply; $requests[$id]['updated'] = date('c');
        });
    }
}
