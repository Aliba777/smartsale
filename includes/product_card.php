<?php
/**
 * SmartSale AI — универсальная функция карточки товара
 * Подключается один раз, используется везде
 */
if (!function_exists('renderProductCard')):
function renderProductCard(array $p, string $badge = ''): string {
    $url      = APP_URL . '/catalog/product.php?id=' . (int)$p['id'];
    $name     = htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8');
    $brand    = htmlspecialchars($p['brand_name'] ?? '', ENT_QUOTES, 'UTF-8');
    $priceCur = number_format((float)$p['price'], 0, '.', ' ') . ' ₸';
    $priceOld = !empty($p['old_price']) ? number_format((float)$p['old_price'], 0, '.', ' ') . ' ₸' : '';
    $rating   = (float)($p['avg_rating']   ?? 0);
    $reviews  = (int)  ($p['review_count'] ?? 0);
    $pid      = (int)$p['id'];

    // Бейдж
    $badgeHtml = '';
    if (!empty($p['old_price']) && (float)$p['old_price'] > (float)$p['price']) {
        $disc = round((1 - (float)$p['price'] / (float)$p['old_price']) * 100);
        $badgeHtml = "<span class=\"pcard__badge pcard__badge--sale\">-{$disc}%</span>";
    } elseif ($badge === 'new') {
        $badgeHtml = '<span class="pcard__badge pcard__badge--new">Жаңа</span>';
    }

    // Звёзды
    $starsHtml = '';
    if ($rating > 0) {
        $full  = (int)floor($rating);
        $half  = ($rating - $full) >= 0.5 ? 1 : 0;
        $empty = 5 - $full - $half;
        $starsHtml .= str_repeat('★', $full);
        if ($half) $starsHtml .= '★';
        $starsHtml .= str_repeat('☆', $empty);
    }
    $ratingHtml = $rating > 0
        ? "<div class=\"pcard__rating\"><span class=\"stars\">{$starsHtml}</span><span>({$reviews})</span></div>"
        : '';

    $oldHtml = $priceOld ? "<span class=\"pcard__price-old\">{$priceOld}</span>" : '';

    // Изображение или плейсхолдер
    if (!empty($p['image_main'])) {
        $src     = htmlspecialchars(APP_URL . '/assets/images/products/' . $p['image_main'], ENT_QUOTES, 'UTF-8');
        $imgHtml = "<img src=\"{$src}\" alt=\"{$name}\" loading=\"lazy\">";
    } else {
        // SVG-плейсхолдер по категории
        $catIcons = [
            2 => '<rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/>',
            3 => '<rect x="2" y="3" width="20" height="14" rx="2"/><line x1="2" y1="20" x2="22" y2="20"/>',
            4 => '<path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>',
            9 => '<rect x="2" y="7" width="20" height="15" rx="2"/><polyline points="17 2 12 7 7 2"/>',
            10=> '<rect x="5" y="2" width="14" height="20" rx="2"/>',
            11=> '<path d="M9 10h.01M12 10h.01M12 14h.01M12 18h.01"/><circle cx="12" cy="10" r="8"/>',
            12=> '<path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/>',
            6 => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
            7 => '<path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.57a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.57a2 2 0 0 0-1.34-2.23z"/>',
            8 => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
            1 => '<rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
        ];
        $catId  = (int)($p['category_id'] ?? 0);
        $svgPath = $catIcons[$catId] ?? '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>';
        $imgHtml = '<div class="pcard__placeholder"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"><' . 'g>' . $svgPath . '</g></svg></div>';
    }

    return <<<HTML
<div class="pcard">
  <div class="pcard__img">
    <a href="{$url}">{$imgHtml}</a>
    {$badgeHtml}
    <button class="pcard__fav" data-action="toggle-fav" data-id="{$pid}" title="Таңдаулыға қосу">
      <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
    </button>
  </div>
  <div class="pcard__body">
    <div class="pcard__brand">{$brand}</div>
    <div class="pcard__name"><a href="{$url}">{$name}</a></div>
    {$ratingHtml}
    <div class="pcard__price">
      <span class="pcard__price-cur">{$priceCur}</span>
      {$oldHtml}
    </div>
    <button class="pcard__btn" data-action="add-to-cart" data-id="{$pid}">Себетке қосу</button>
  </div>
</div>
HTML;
}
endif;
