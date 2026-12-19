<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/pricing.php';
use PHPUnit\Framework\TestCase;

final class PricingTest extends TestCase
{
    public function testFoodUnitPrice(): void
    {
        self::assertSame(1080, unitPrice(1000, '食品'));
    }

    public function testCraftUnitPrice(): void
    {
        self::assertSame(2750, unitPrice(2500, '雑貨'));
    }

    public function testRegularShipping(): void
    {
        self::assertSame(880, shippingFee(1080));
    }

    public function testCouponCodeIsNormalized(): void
    {
        self::assertSame('SANUKI10', normalizeCoupon(' sanuki10 '));
        self::assertSame('', normalizeCoupon(''));
    }

    public function testUnknownCouponIsRejected(): void
    {
        $this->expectException(DomainException::class);
        normalizeCoupon('SANUKI20');
    }

    public function testCouponSkipsAlcohol(): void
    {
        $sake = ['tax_class' => 'お酒', 'unit' => 2200, 'quantity' => 2];
        $noodles = ['tax_class' => '食品', 'unit' => 1080, 'quantity' => 1];
        self::assertSame(0, couponDiscount([$sake], 'SANUKI10'));
        self::assertSame(108, couponDiscount([$sake, $noodles], 'SANUKI10'));
        self::assertSame(0, couponDiscount([$noodles], ''));
    }
}
