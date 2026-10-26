<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) { die(); } ?>
<section class="cf-b2b__panel" aria-labelledby="cf-orders-title">
    <div class="cf-b2b__section-heading"><h2 id="cf-orders-title"><?=$view === 'overview' ? 'Последние заказы' : 'Мои заказы';?></h2><a href="/basket/">Открыть корзину →</a></div>
    <?php if ($view === 'orders'): ?>
        <form class="cf-b2b__filters" method="get" action="/personal/">
            <input type="hidden" name="cf_view" value="orders">
            <label for="cf-order-status">Показать</label>
            <select id="cf-order-status" name="cf_status">
                <?php foreach (array('' => 'Все заказы', 'open' => 'В работе', 'unpaid' => 'Ожидают оплаты', 'completed' => 'Выполненные', 'cancelled' => 'Отменённые') as $key => $label): ?>
                    <option value="<?=$esc($key);?>" <?=isset($_GET['cf_status']) && $_GET['cf_status'] === $key ? 'selected' : '';?>><?=$esc($label);?></option>
                <?php endforeach; ?>
            </select><button class="cf-b2b__button cf-b2b__button--secondary" type="submit">Показать</button>
        </form>
    <?php endif; ?>
    <?php if (!$ordersData['items']): ?>
        <div class="cf-b2b__empty"><p>Заказов по выбранным условиям пока нет.</p><a href="<?=$esc($url('catalog'));?>">Посмотреть продукцию →</a></div>
    <?php else: ?>
        <div class="cf-b2b__table-wrap" tabindex="0" role="region" aria-label="Список заказов">
            <table class="cf-b2b__table">
                <caption class="cf-b2b__sr-only">Заказы вашего аккаунта на этом сайте</caption>
                <thead><tr><th scope="col">Заказ</th><th scope="col">Дата</th><th scope="col">Статус</th><th scope="col">Сумма</th><th scope="col">Оплата / отгрузка</th></tr></thead>
                <tbody><?php foreach ($ordersData['items'] as $order): ?>
                    <tr><th scope="row"><a href="<?=$esc($order['DETAIL_URL']);?>">№ <?=$esc($order['ACCOUNT_NUMBER']);?></a></th><td><?=$esc($date($order['DATE_INSERT']));?></td><td><span class="cf-b2b__status"><?=$esc($order['STATUS_NAME']);?></span></td><td class="cf-b2b__nowrap"><?=$esc($money($order['PRICE'], $order['CURRENCY']));?></td><td><?=$order['PAYED'] === 'Y' ? 'Оплачен' : 'Не оплачен';?><br><span class="cf-b2b__muted"><?=$order['DEDUCTED'] === 'Y' ? 'Отгружен' : 'Не отгружен';?></span></td></tr>
                <?php endforeach; ?></tbody>
            </table>
        </div>
        <?php if ($view === 'overview'): ?><a class="cf-b2b__more" href="<?=$esc($url('orders'));?>">Вся история заказов →</a>
        <?php else: $pager($ordersData, 'orders', array('cf_status' => isset($_GET['cf_status']) && is_string($_GET['cf_status']) ? $_GET['cf_status'] : '')); endif; ?>
    <?php endif; ?>
</section>
