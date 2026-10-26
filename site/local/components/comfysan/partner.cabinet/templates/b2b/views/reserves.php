<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) { die(); }
$selected = null;
if (isset($_GET['cf_product']) && is_scalar($_GET['cf_product']) && (int)$_GET['cf_product'] > 0) {
    try { $selected = \Comfysan\PortalCatalog::find((int)$_GET['cf_product']); }
    catch (\Throwable $e) { echo '<p class="cf-b2b__notice" role="alert">Товар недоступен. Укажите название или артикул в заявке.</p>'; }
}
?>
<section class="cf-b2b__panel">
    <h2>Резервы по заказам</h2>
    <p class="cf-b2b__muted">Сведения о резервировании, сохранённые в заказах сайта. Срок и подтверждение резерва в 1С уточняйте у менеджера.</p>
    <?php if ($portal['reservations'] !== null): $reservations = $portal['reservations']; ?>
        <?php if (!$reservations['items']): ?><div class="cf-b2b__empty"><p>В выбранных заказах сайта зарезервированных позиций не найдено.</p></div>
        <?php else: ?><div class="cf-b2b__table-wrap" tabindex="0" role="region" aria-label="Резервы по заказам"><table class="cf-b2b__table"><thead><tr><th scope="col">Заказ</th><th scope="col">Товар</th><th scope="col">Количество</th></tr></thead><tbody>
            <?php foreach ($reservations['items'] as $item): ?><tr><td><a href="<?=$esc($item['url']);?>">№ <?=$esc($item['order_number']);?></a></td><td><?=$esc($item['name']);?></td><td><?=$esc($item['quantity']);?></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
        <?php $pager($reservations, 'reserves'); ?>
    <?php endif; ?>
</section>
<section class="cf-b2b__panel" id="cf-reserve-form">
    <h2>Заявка на резерв</h2><p>Укажите продукцию и количество. Заявка появится в кабинете администратора; результат её обработки будет доступен в «Моих заявках».</p>
    <form class="cf-b2b__form" method="post" action="<?=$esc($url('reserves'));?>">
        <?php $fields('request'); ?><input type="hidden" name="request_kind" value="reserve">
        <?php if ($selected): ?><input type="hidden" name="product_id" value="<?=(int)$selected['id'];?>"><p><strong><?=$esc($selected['name']);?></strong><?php if ($selected['article'] !== ''): ?> · <?=$esc($selected['article']);?><?php endif; ?></p>
        <?php else: ?><label for="cf-reserve-product">Товар или артикул</label><input id="cf-reserve-product" name="product" maxlength="180" required><?php endif; ?>
        <label for="cf-reserve-quantity">Количество</label><input id="cf-reserve-quantity" name="quantity" type="number" min="0.001" max="999999" step="0.001" value="1" required>
        <label for="cf-reserve-comment">Исполнение, размеры и комментарий</label><textarea id="cf-reserve-comment" name="comment" rows="3" maxlength="2000"></textarea>
        <button class="cf-b2b__button" type="submit">Отправить заявку</button>
    </form>
</section>
<?php require __DIR__.'/requests.php'; ?>
