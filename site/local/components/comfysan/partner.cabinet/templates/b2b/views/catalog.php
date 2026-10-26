<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) { die(); } ?>
<section class="cf-b2b__panel" aria-labelledby="cf-catalog-title">
    <div class="cf-b2b__section-heading"><h2 id="cf-catalog-title"><?=$view === 'overview' ? 'Продукция COMFYSAN' : 'Каталог продукции';?></h2><a href="/catalog/">Полный каталог →</a></div>
    <?php if ($view === 'catalog'): ?>
        <form class="cf-b2b__filters" method="get" action="/personal/">
            <input type="hidden" name="cf_view" value="catalog"><label for="cf-product-search">Название или артикул</label>
            <input id="cf-product-search" name="cf_search" type="search" maxlength="100" value="<?=$esc($catalogData['query']);?>">
            <button class="cf-b2b__button cf-b2b__button--secondary" type="submit">Найти</button>
        </form>
    <?php endif; ?>
    <?php if (!$catalogData['items']): ?><div class="cf-b2b__empty"><p>Товары не найдены. Попробуйте другое название или артикул.</p></div>
    <?php else: ?>
        <ul class="cf-b2b__products">
            <?php foreach ($catalogData['items'] as $product): ?>
                <li class="cf-b2b__product">
                    <a class="cf-b2b__product-picture" href="<?=$esc($product['url']);?>" tabindex="-1" aria-hidden="true">
                        <?php if ($product['picture'] !== ''): ?><img src="<?=$esc($product['picture']);?>" alt="" width="240" height="200" loading="lazy">
                        <?php else: ?><span class="cf-b2b__muted">COMFYSAN</span><?php endif; ?>
                    </a>
                    <?php if ($product['article'] !== ''): ?><span class="cf-b2b__eyebrow">АРТ. <?=$esc($product['article']);?></span><?php endif; ?>
                    <h3><a href="<?=$esc($product['url']);?>"><?=$esc($product['name']);?></a></h3>
                    <a class="cf-b2b__product-action" href="<?=$esc($url('reserves', array('cf_product' => $product['id'])));?>#cf-reserve-form">Запросить резерв →</a>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($view === 'catalog'): $pager($catalogData, 'catalog', array('cf_search' => $catalogData['query'])); endif; ?>
    <?php endif; ?>
</section>
