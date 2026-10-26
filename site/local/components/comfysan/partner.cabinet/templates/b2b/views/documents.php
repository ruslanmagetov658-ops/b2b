<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) { die(); } ?>
<section class="cf-b2b__panel">
    <h2>Персональные документы</h2>
    <?php if (!isset($portal['errors']['documents'])): ?>
        <?php if (!$portal['documents']): ?><div class="cf-b2b__empty"><p>Персональных документов пока нет. Вы можете загрузить файл или запросить документ ниже.</p></div>
        <?php else: ?><ul class="cf-b2b__file-list">
            <?php foreach ($portal['documents'] as $file): ?>
                <li><div><a href="<?=$esc($file['url']);?>"><?=$esc($file['title']);?></a><p class="cf-b2b__muted"><?=$file['kind'] === 'partner_document' ? 'От партнёра' : 'От COMFYSAN';?> · <?=$esc(strtoupper($file['ext']));?> · <?=$esc($date($file['updated']));?><?php if (!empty($file['order_id'])): ?> · заказ #<?=(int)$file['order_id'];?><?php endif; ?><?php if ($cf['ADMIN']): ?> · получатель #<?=(int)$file['recipient_id'];?><?php endif; ?></p></div><a href="<?=$esc($file['url']);?>" aria-label="<?=$esc('Скачать '.$file['title']);?>">Скачать ↓</a></li>
            <?php endforeach; ?>
        </ul><?php endif; ?>
    <?php endif; ?>
    <?php if ($cf['DOCUMENTS']): ?><h3>Общие документы для партнёров</h3><ul class="cf-b2b__file-list"><?php foreach ($cf['DOCUMENTS'] as $file): ?><li><a href="<?=$esc($file['url']);?>"><?=$esc($file['title']);?></a><span class="cf-b2b__muted"><?=$esc(strtoupper($file['ext']));?></span></li><?php endforeach; ?></ul><?php endif; ?>
</section>
<section class="cf-b2b__panel">
    <h2><?=$cf['ADMIN'] ? 'Отправить документ партнёру' : 'Загрузить документ';?></h2>
    <form class="cf-b2b__form" method="post" enctype="multipart/form-data" action="<?=$esc($url('documents'));?>">
        <?php $fields('upload_document'); ?>
        <?php if ($cf['ADMIN']): ?><input type="hidden" name="upload_mode" value="outgoing"><label for="cf-doc-recipient">ID пользователя-получателя</label><input id="cf-doc-recipient" name="recipient_id" type="number" min="1" step="1" required><?php endif; ?>
        <label for="cf-doc-title">Название документа</label><input id="cf-doc-title" name="title" maxlength="180">
        <label for="cf-doc-order">ID заказа, если документ относится к заказу</label><input id="cf-doc-order" name="order_id" type="number" min="1" step="1">
        <label for="cf-doc-file">Файл до 25 МБ</label><input id="cf-doc-file" name="document" type="file" accept=".pdf,.xlsx,.xls,.csv,.doc,.docx,.zip,.7z,.dwg,.dxf,.ifc,.rfa,.rvt,.skp,.obj,.3ds,.stl" required aria-describedby="cf-doc-help">
        <p id="cf-doc-help" class="cf-b2b__muted">Документ будет доступен владельцу аккаунта и администраторам кабинета.</p>
        <button class="cf-b2b__button" type="submit">Загрузить файл</button>
    </form>
</section>
<section class="cf-b2b__panel">
    <h2>Запросить акт сверки</h2>
    <form class="cf-b2b__form" method="post" action="<?=$esc($url('documents'));?>">
        <?php $fields('request'); ?><input type="hidden" name="request_kind" value="reconciliation">
        <label for="cf-period-from">Начало периода</label><input id="cf-period-from" name="date_from" type="date" required>
        <label for="cf-period-to">Конец периода</label><input id="cf-period-to" name="date_to" type="date" required>
        <label for="cf-reconciliation-comment">Комментарий</label><textarea id="cf-reconciliation-comment" name="comment" maxlength="2000" rows="3"></textarea>
        <button class="cf-b2b__button" type="submit">Запросить акт</button>
    </form>
</section>
<section class="cf-b2b__panel">
    <h2>Запросить другой документ</h2>
    <form class="cf-b2b__form" method="post" action="<?=$esc($url('documents'));?>">
        <?php $fields('request'); ?><input type="hidden" name="request_kind" value="document">
        <label for="cf-document-comment">Какой документ требуется</label><textarea id="cf-document-comment" name="comment" maxlength="2000" rows="3" required></textarea>
        <button class="cf-b2b__button" type="submit">Отправить запрос</button>
    </form>
</section>
<?php require __DIR__.'/requests.php'; ?>
