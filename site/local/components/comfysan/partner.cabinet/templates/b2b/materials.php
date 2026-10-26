<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) { die(); }
$this->setFrameMode(false);
$cf = $arResult;
$esc = static function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$arrow = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#405e84" aria-hidden="true" focusable="false"><path d="M5 12h14m-5-5 5 5-5 5" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$download = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#405e84" aria-hidden="true" focusable="false"><path d="M12 3v12m-5-5 5 5 5-5M5 16v5h14v-5" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$fileIcon = '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#4c6483" aria-hidden="true" focusable="false"><path d="M6 3h8l4 4v14H6V3Zm8 0v5h4M9 12h6M9 16h6" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$date = static function ($value) { $p = explode('-', $value); return count($p) === 3 ? $p[2].'.'.$p[1].'.'.$p[0] : $value; };
$meta = static function ($file) use ($date) { return strtoupper($file['ext']).' · '.($file['size'] >= 1048576 ? round($file['size'] / 1048576, 1).' МБ' : max(1, round($file['size'] / 1024)).' КБ').' · '.$date($file['updated']); };
$contactLinks = static function ($contact) use ($esc) {
    $phone = \Comfysan\PartnerCabinet::phoneUrl($contact['phone']);
    if ($phone !== '') { echo '<a href="'.$esc($phone).'">'.$esc($contact['phone']).'</a>'; }
    if ($contact['email'] !== '' && filter_var($contact['email'], FILTER_VALIDATE_EMAIL)) { echo '<a href="'.$esc('mailto:'.$contact['email']).'">'.$esc($contact['email']).'</a>'; }
};
?>
<div class="cf-partner" data-comfysan-partner-version="20261020">
<?php if (!$cf['APPROVED']): ?>
    <section class="cf-partner__pending" aria-labelledby="cf-partner-pending-title">
        <span class="cf-partner__eyebrow">COMFYSAN ДЛЯ ПАРТНЁРОВ</span>
        <h2 id="cf-partner-pending-title" class="cf-partner__welcome"><?=$esc($cf['TEXTS']['PENDING_TITLE']);?></h2>
        <p class="cf-partner__intro"><?=$esc($cf['TEXTS']['PENDING_TEXT']);?></p>
        <button type="button" class="btn animate-load cf-partner__button" data-event="jqm" data-param-form_id="ASK" data-name="ask" aria-haspopup="dialog">Запросить доступ</button>
        <div class="cf-partner__contact-links"><?php $contactLinks($cf['CONTACT']); ?></div>
        <a class="cf-partner__text-link" href="/opt/">Об условиях сотрудничества<?=$arrow;?></a>
    </section>
<?php else: ?>
    <section class="cf-partner__hero" aria-labelledby="cf-partner-welcome">
        <div>
            <span class="cf-partner__badge"><?=$cf['ADMIN'] ? 'Доступ администратора' : 'Доступ подтверждён';?></span>
            <h2 id="cf-partner-welcome" class="cf-partner__welcome"><?=$esc($cf['TEXTS']['WELCOME']);?></h2>
            <p class="cf-partner__intro"><?=$esc($cf['TEXTS']['INTRO']);?></p>
            <?php if ($cf['COMPANY'] !== ''): ?><p class="cf-partner__company"><?=$esc($cf['COMPANY']);?></p><?php endif; ?>
        </div>
        <a class="cf-partner__profile" href="/personal/private/">Данные профиля<?=$arrow;?></a>
    </section>
    <?php if ($cf['STATE_ERROR']): ?><p class="cf-partner__notice">Материалы временно недоступны. Пожалуйста, свяжитесь с отделом сотрудничества.</p><?php endif; ?>
    <section class="cf-partner__section" aria-labelledby="cf-partner-materials-title">
        <h2 id="cf-partner-materials-title" class="cf-partner__title"><?=$esc($cf['TEXTS']['MATERIALS_TITLE']);?></h2>
        <div class="cf-partner__downloads">
            <?php foreach ($cf['DOWNLOADS'] as $item): $file = $item['FILE']; ?>
                <article class="cf-partner-material">
                    <span class="cf-partner-material__icon"><?=$fileIcon;?></span>
                    <h3 class="cf-partner-material__title"><?=$esc($item['TITLE']);?></h3>
                    <p class="cf-partner-material__text"><?=$esc($file ? $item['TEXT'] : $item['EMPTY']);?></p>
                    <?php if ($file): ?><p class="cf-partner-material__meta"><?=$esc($meta($file));?></p><a class="cf-partner-material__action" href="<?=$esc($file['url']);?>"><span>Скачать</span><?=$download;?></a>
                    <?php else: ?><a class="cf-partner-material__action" href="#cf-partner-contacts"><span>Связаться с менеджером</span><?=$arrow;?></a><?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <section id="cf-partner-contacts" class="cf-partner__section" aria-labelledby="cf-partner-contacts-title">
        <h2 id="cf-partner-contacts-title" class="cf-partner__title"><?=$esc($cf['TEXTS']['CONTACTS_TITLE']);?></h2>
        <div class="cf-partner__contacts">
            <article class="cf-partner-contact">
                <span class="cf-partner__eyebrow"><?=$cf['PERSONAL_MANAGER'] ? 'ВАШ МЕНЕДЖЕР' : 'СОТРУДНИЧЕСТВО';?></span>
                <h3 class="cf-partner-contact__title"><?=$esc($cf['CONTACT']['name']);?></h3>
                <p class="cf-partner-contact__text">По вопросам продукции, наличия и условий работы.</p>
                <div class="cf-partner__contact-links"><?php $contactLinks($cf['CONTACT']); ?></div>
            </article>
            <article class="cf-partner-contact">
                <span class="cf-partner__eyebrow">ФИНАНСОВЫЕ ВОПРОСЫ</span>
                <h3 class="cf-partner-contact__title"><?=$esc($cf['ACCOUNTING']['name'] !== '' ? $cf['ACCOUNTING']['name'] : 'Бухгалтерия');?></h3>
                <?php if ($cf['ACCOUNTING']['phone'] !== '' || $cf['ACCOUNTING']['email'] !== ''): ?>
                    <p class="cf-partner-contact__text">По вопросам расчётов и закрывающих документов.</p>
                    <div class="cf-partner__contact-links"><?php $contactLinks($cf['ACCOUNTING']); ?></div>
                <?php else: ?><p class="cf-partner-contact__text">Контакты бухгалтерии можно уточнить у Вашего менеджера или в отделе сотрудничества.</p><?php endif; ?>
            </article>
        </div>
    </section>
    <section class="cf-partner__section" aria-labelledby="cf-partner-documents-title">
        <h2 id="cf-partner-documents-title" class="cf-partner__title"><?=$esc($cf['TEXTS']['DOCUMENTS_TITLE']);?></h2>
        <?php if ($cf['DOCUMENTS']): ?><ul class="cf-partner__documents">
            <?php foreach ($cf['DOCUMENTS'] as $file): ?><li><a class="cf-partner-document" href="<?=$esc($file['url']);?>"><span class="cf-partner-document__icon"><?=$fileIcon;?></span><span class="cf-partner-document__copy"><span class="cf-partner-document__title"><?=$esc($file['title']);?></span><span class="cf-partner-document__meta"><?=$esc($meta($file));?></span></span><span class="cf-partner-document__action"><span>Скачать</span><?=$download;?></span></a></li><?php endforeach; ?>
        </ul><?php else: ?><div class="cf-partner__empty"><p>Актуальные документы для сотрудничества можно запросить у менеджера.</p><a class="cf-partner__text-link" href="#cf-partner-contacts">Связаться с менеджером<?=$arrow;?></a></div><?php endif; ?>
    </section>
    <?php if ($cf['NEWS']): ?><section class="cf-partner__section" aria-labelledby="cf-partner-news-title">
        <h2 id="cf-partner-news-title" class="cf-partner__title"><?=$esc($cf['TEXTS']['NEWS_TITLE']);?></h2>
        <div class="cf-partner__news"><?php foreach ($cf['NEWS'] as $news): ?><article class="cf-partner-news"><time class="cf-partner-news__date" datetime="<?=$esc($news['date']);?>"><?=$esc($date($news['date']));?></time><h3 class="cf-partner-news__title"><?=$esc($news['title']);?></h3><p class="cf-partner-news__text"><?=$esc($news['body']);?></p></article><?php endforeach; ?></div>
    </section><?php endif; ?>
    <?php if ($cf['ADMIN']): ?><p class="cf-partner__admin"><a href="/local/tools/comfysan-partner-admin.php">Управление материалами и доступом</a></p><?php endif; ?>
<?php endif; ?>
</div>
