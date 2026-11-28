<?php
declare(strict_types=1);
/** Renders one product card. $p must include category_name (from a JOIN with categories). */
function product_card(array $p): string
{
    $href = url('product/' . $p['slug']);
    $h  = '<article class="card">';
    $h .= '<a href="' . e($href) . '"><img src="' . e(product_image($p['image'])) . '" alt="' . e($p['name']) . '" width="400" height="300" loading="lazy"></a>';
    $h .= '<div class="body"><span class="meta">' . e($p['category_name']) . '</span>';
    $h .= '<h3><a href="' . e($href) . '">' . e($p['name']) . '</a></h3>';
    $h .= '<div class="price">' . e(money((int)$p['price_retail'])) . ' <small>/ ' . e($p['unit']) . '</small></div>';
    if ((int)$p['price_wholesale'] > 0) {
        $h .= '<span class="tag">Wholesale ' . e(money((int)$p['price_wholesale'])) . ' from ' . (int)$p['wholesale_min_qty'] . '</span>';
    }
    if ((int)$p['stock'] > 0) {
        $h .= '<form method="post" action="' . e(url('cart')) . '">' . csrf_field()
            . '<input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="' . (int)$p['id'] . '">'
            . '<input type="hidden" name="qty" value="1"><button class="btn btn-sm" type="submit">Add to cart</button></form>';
    } else {
        $h .= '<span class="meta">Out of stock</span>';
    }
    return $h . '</div></article>';
}
