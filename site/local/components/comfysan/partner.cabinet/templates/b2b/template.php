<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) { die(); }
$this->setFrameMode(false);
if (!$arResult['APPROVED']) { require __DIR__.'/materials.php'; return; }
$cf = $arResult;
$portal = $cf['PORTAL'];
$view = $portal['view'];
$esc = static function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$url = static function ($section, $params = array()) { return \Comfysan\PartnerPortal::url($section, $params); };
$money = static function ($value, $currency) { return \Comfysan\PartnerPortal::money($value, $currency); };
$date = static function ($value) { return \Comfysan\PartnerPortal::date($value); };
$fields = static function ($action) use ($esc) {
    echo bitrix_sessid_post();
    echo '<input type="hidden" name="cf_action" value="'.$esc($action).'">';
    if ($action === 'request') { echo '<input type="hidden" name="submission_id" value="'.bin2hex(random_bytes(16)).'">'; }
};
$pager = static function ($data, $section, $params = array(), $pageKey = 'cf_page') use ($esc, $url) {
    if (!$data || $data['pages'] <= 1) { return; }
    echo '<nav class="cf-b2b__pager" aria-label="Страницы списка">';
    if ($data['page'] > 1) { echo '<a href="'.$esc($url($section, array_merge($params, array($pageKey => $data['page'] - 1)))).'">← Назад</a>'; }
    echo '<span>Страница '.(int)$data['page'].' из '.(int)$data['pages'].'</span>';
    if ($data['page'] < $data['pages']) { echo '<a href="'.$esc($url($section, array_merge($params, array($pageKey => $data['page'] + 1)))).'">Далее →</a>'; }
    echo '</nav>';
};
$navigation = array('overview' => 'Обзор', 'orders' => 'Мои заказы', 'catalog' => 'Каталог', 'reserves' => 'Резервы', 'documents' => 'Документы', 'materials' => 'Прайсы и материалы', 'requests' => $cf['ADMIN'] ? 'Заявки партнёров' : 'Мои заявки');
?>
<div class="cf-b2b" data-comfysan-portal-version="20261026">
    <nav class="cf-b2b__navigation" aria-label="Партнёрский кабинет">
        <ul>
            <?php foreach ($navigation as $section => $label): ?>
                <li><a href="<?=$esc($url($section));?>" <?=$view === $section ? 'aria-current="page"' : '';?>><?=$esc($label);?></a></li>
            <?php endforeach; ?>
            <li><a href="/personal/private/">Данные профиля</a></li>
            <li><a href="/personal/profiles/">Реквизиты и адреса</a></li>
        </ul>
    </nav>
    <div class="cf-b2b__content">
        <?php if ($portal['message'] !== ''): ?><p class="cf-b2b__notice" role="status"><?=$esc($portal['message']);?></p><?php endif; ?>
        <?php if ($portal['post_error'] !== ''): ?><p class="cf-b2b__notice cf-b2b__notice--error" role="alert"><?=$esc($portal['post_error']);?></p><?php endif; ?>
        <?php foreach ($portal['errors'] as $error): ?><p class="cf-b2b__notice cf-b2b__notice--error" role="alert"><?=$esc($error);?></p><?php endforeach; ?>
        <?php if ($view === 'overview'): ?>
            <header class="cf-b2b__header">
                <span class="cf-b2b__eyebrow">COMFYSAN · <?=$cf['ADMIN'] ? 'АДМИНИСТРАТОР' : 'ПАРТНЁР';?></span>
                <h2><?=$esc($cf['USER_NAME'] !== '' ? $cf['USER_NAME'] : $cf['TEXTS']['WELCOME']);?></h2>
                <?php if ($cf['COMPANY'] !== ''): ?><p><?=$esc($cf['COMPANY']);?></p><?php endif; ?>
                <p>Заказы, продукция и документы для вашей работы с COMFYSAN.</p>
            </header>
            <?php if ($portal['summary'] !== null): ?>
                <dl class="cf-b2b__metrics">
                    <?php foreach (array('total' => array('Все заказы', ''), 'open' => array('В работе', 'open'), 'unpaid' => array('Ожидают оплаты', 'unpaid'), 'completed' => array('Выполнены', 'completed')) as $key => $metric): ?>
                        <div><dt><a href="<?=$esc($url('orders', array('cf_status' => $metric[1])));?>"><?=$esc($metric[0]);?></a></dt><dd><?=(int)$portal['summary'][$key];?></dd></div>
                    <?php endforeach; ?>
                </dl>
            <?php endif; ?>
            <?php if ($portal['orders'] !== null): $ordersData = $portal['orders']; require __DIR__.'/views/orders.php'; endif; ?>
            <?php if ($portal['catalog'] !== null): $catalogData = $portal['catalog']; require __DIR__.'/views/catalog.php'; endif; ?>
            <section class="cf-b2b__panel">
                <h2>Ваш менеджер</h2>
                <p><?=$esc($cf['CONTACT']['name']);?></p>
                <div class="cf-b2b__actions">
                    <?php $phone = \Comfysan\PartnerCabinet::phoneUrl($cf['CONTACT']['phone']); if ($phone !== ''): ?><a href="<?=$esc($phone);?>"><?=$esc($cf['CONTACT']['phone']);?></a><?php endif; ?>
                    <?php if (filter_var($cf['CONTACT']['email'], FILTER_VALIDATE_EMAIL)): ?><a href="<?=$esc('mailto:'.$cf['CONTACT']['email']);?>"><?=$esc($cf['CONTACT']['email']);?></a><?php endif; ?>
                </div>
            </section>
        <?php elseif ($view === 'orders'): ?>
            <?php if ($portal['orders'] !== null): $ordersData = $portal['orders']; require __DIR__.'/views/orders.php'; endif; ?>
        <?php elseif ($view === 'catalog'): ?>
            <?php if ($portal['catalog'] !== null): $catalogData = $portal['catalog']; require __DIR__.'/views/catalog.php'; endif; ?>
        <?php elseif ($view === 'reserves'): require __DIR__.'/views/reserves.php'; ?>
        <?php elseif ($view === 'documents'): require __DIR__.'/views/documents.php'; ?>
        <?php elseif ($view === 'materials'): ?>
            <?php require __DIR__.'/materials.php'; ?>
            <section class="cf-b2b__panel">
                <h2>Запросить персональный прайс</h2>
                <form class="cf-b2b__form" method="post" action="<?=$esc($url('materials'));?>">
                    <?php $fields('request'); ?><input type="hidden" name="request_kind" value="price">
                    <label for="cf-price-comment">Пожелания к прайсу</label><textarea id="cf-price-comment" name="comment" maxlength="2000" rows="3"></textarea>
                    <button class="cf-b2b__button" type="submit">Отправить запрос</button>
                </form>
            </section>
            <?php require __DIR__.'/views/requests.php'; ?>
        <?php elseif ($view === 'requests'): require __DIR__.'/views/requests.php'; endif; ?>
    </div>
</div>
