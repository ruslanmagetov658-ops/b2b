<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) { die(); }
$requestData = $portal['requests'];
$statuses = \Comfysan\PortalRequests::statuses();
$kinds = \Comfysan\PortalRequests::kinds();
?>
<?php if ($requestData !== null): ?>
<section class="cf-b2b__panel">
    <h2><?=$view === 'requests' && $cf['ADMIN'] ? 'Заявки партнёров' : 'Ваши заявки';?></h2>
    <?php if (!$requestData['items']): ?><div class="cf-b2b__empty"><p>Заявок пока нет.</p></div>
    <?php else: ?><ol class="cf-b2b__request-list">
        <?php foreach ($requestData['items'] as $request): ?>
            <li class="cf-b2b__request">
                <div class="cf-b2b__section-heading"><h3><?=$esc(isset($kinds[$request['kind']]) ? $kinds[$request['kind']] : 'Заявка');?></h3><span class="cf-b2b__status"><?=$esc(isset($statuses[$request['status']]) ? $statuses[$request['status']] : $request['status']);?></span></div>
                <p class="cf-b2b__muted"><?=$esc($date($request['created']));?> · № <?=$esc(substr($request['id'], 0, 8));?></p>
                <?php if ($cf['ADMIN']): ?><p>Партнёр #<?=(int)$request['user_id'];?> · <?=$esc($request['company']);?> · <?=$esc($request['user_name']);?></p><?php endif; ?>
                <?php if (isset($request['details']['product'])): ?><p><?=$esc($request['details']['product']);?> · <?=$esc($request['details']['quantity']);?> шт.</p><?php endif; ?>
                <?php if (isset($request['details']['from'])): ?><p>Период: <?=$esc($date($request['details']['from']));?> — <?=$esc($date($request['details']['to']));?></p><?php endif; ?>
                <?php if ($request['details']['comment'] !== ''): ?><p class="cf-b2b__prewrap"><?=$esc($request['details']['comment']);?></p><?php endif; ?>
                <?php if ($request['reply'] !== ''): ?><div class="cf-b2b__reply"><strong>Ответ COMFYSAN</strong><p class="cf-b2b__prewrap"><?=$esc($request['reply']);?></p></div><?php endif; ?>
                <?php if ($cf['ADMIN'] && $view === 'requests'): ?>
                    <form class="cf-b2b__form" method="post" action="<?=$esc($url('requests'));?>">
                        <?php $fields('reply'); ?><input type="hidden" name="request_id" value="<?=$esc($request['id']);?>">
                        <label for="cf-status-<?=$esc($request['id']);?>">Статус</label><select id="cf-status-<?=$esc($request['id']);?>" name="status"><?php foreach ($statuses as $key => $label): ?><option value="<?=$esc($key);?>" <?=$request['status'] === $key ? 'selected' : '';?>><?=$esc($label);?></option><?php endforeach; ?></select>
                        <label for="cf-reply-<?=$esc($request['id']);?>">Ответ партнёру</label><textarea id="cf-reply-<?=$esc($request['id']);?>" name="reply" maxlength="2000" rows="3"><?=$esc($request['reply']);?></textarea><button class="cf-b2b__button" type="submit">Сохранить ответ</button>
                    </form>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol><?php $pager($requestData, $view, array(), 'cf_requests_page'); endif; ?>
</section>
<?php endif; ?>
