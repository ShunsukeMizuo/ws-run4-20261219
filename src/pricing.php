<?php
declare(strict_types=1);

// 送料無料になる、クーポン値引き後の税込の商品合計。
const FREE_SHIPPING_THRESHOLD = 5000;
// 年末クーポン：お酒を除いた商品の税込合計から10%を値引きする。
const COUPON_SANUKI10 = 'SANUKI10';

function unitPrice(int $base, string $taxClass): int
{
    return intdiv($base * ($taxClass === '食品' ? 108 : 110), 100);
}

// $subtotal はクーポン値引き後の税込の商品合計。送料・包装料・クール便料金は含めない。
function shippingFee(int $subtotal): int
{
    return $subtotal >= FREE_SHIPPING_THRESHOLD ? 0 : 880;
}

// のし付きギフト包装は商品の数にかかわらず1注文につき1回、税込330円（税率10%）。
function giftWrapFee(bool $giftWrap): int
{
    return $giftWrap ? 330 : 0;
}

// クール便は冷蔵の商品が1点でもあれば、1注文につき1回、税込330円（税率10%）。送料が無料でもかかる。
// $rows は cartRows() の戻り値。
function coolDeliveryFee(array $rows): int
{
    foreach ($rows as $row) {
        if ((int) $row['chilled'] === 1) {
            return 330;
        }
    }
    return 0;
}

// 入力されたクーポンコードを整える。空なら ''、使えないコードなら DomainException。
function normalizeCoupon(string $input): string
{
    $code = strtoupper(trim($input));
    if ($code !== '' && $code !== COUPON_SANUKI10) {
        throw new DomainException('このクーポンは使えません。');
    }
    return $code;
}

// $rows は cartRows() の戻り値。お酒を除いた税込合計の10%、1円未満は切り捨て。
function couponDiscount(array $rows, string $coupon): int
{
    if ($coupon !== COUPON_SANUKI10) {
        return 0;
    }
    $target = 0;
    foreach ($rows as $row) {
        if ($row['tax_class'] !== 'お酒') {
            $target += (int) $row['unit'] * (int) $row['quantity'];
        }
    }
    return intdiv($target, 10);
}

// お支払い金額 = 商品の税込合計 − クーポンの値引き ＋ 送料 ＋ クール便料金 ＋ ギフト包装料
function orderTotal(int $subtotal, int $shipping, int $giftFee, int $discount = 0, int $coolFee = 0): int
{
    return $subtotal - $discount + $shipping + $coolFee + $giftFee;
}
