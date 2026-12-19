<?php
declare(strict_types=1);

function unitPrice(int $base, string $taxClass): int
{
    return intdiv($base * ($taxClass === '食品' ? 108 : 110), 100);
}

function shippingFee(int $subtotal): int
{
    return $subtotal >= 5000 ? 0 : 880;
}

// のし付きギフト包装は商品の数にかかわらず1注文につき1回、税込330円（税率10%）。
function giftWrapFee(bool $giftWrap): int
{
    return $giftWrap ? 330 : 0;
}

function orderTotal(int $subtotal, int $shipping, int $giftFee): int
{
    return $subtotal + $shipping + $giftFee;
}
