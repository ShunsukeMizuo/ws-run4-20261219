<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/part2/WorkshopOrderTestCase.php';

// 店の決まり「数量と在庫」：同じ商品は1注文につき10個まで。別の商品はそれぞれ10個まで。
// 上限を超える注文や在庫が足りない注文は受け付けず、在庫も変えない。
final class OrderQuantityTest extends WorkshopOrderTestCase
{
    public static function acceptedCarts(): array
    {
        return [
            'Q1 同じ商品を10個（上限ちょうど）' => [[1 => 10]],
            'Q2 別の商品をそれぞれ10個' => [[1 => 10, 2 => 10]],
            'Q3 在庫と同じ数（生うどん在庫10）' => [[3 => 10]],
        ];
    }

    #[DataProvider('acceptedCarts')]
    public function testOrderWithinLimitIsAccepted(array $cart): void
    {
        $before = $this->stocks($cart);
        $order = $this->placeOrder($cart);

        self::assertSame(1, $this->rowCount('orders'));
        foreach ($cart as $id => $quantity) {
            self::assertSame($before[$id] - $quantity, $this->stocks($cart)[$id], "商品{$id}の在庫");
            self::assertSame(
                $quantity,
                (int) query('SELECT quantity FROM order_items WHERE order_id=? AND product_id=?', [
                    $order['id'],
                    $id,
                ])->fetchColumn(),
            );
        }
    }

    public static function rejectedCarts(): array
    {
        return [
            'R1 同じ商品を11個' => [[1 => 11], []],
            'R2 1つは10個、もう1つが11個' => [[1 => 10, 2 => 11], []],
            'R3 上限内だが在庫が足りない' => [[6 => 6], [6 => 5]],
            'R4 1つは注文できるが、もう1つの在庫が足りない' => [[1 => 2, 6 => 6], [6 => 5]],
        ];
    }

    #[DataProvider('rejectedCarts')]
    public function testOrderOverLimitOrStockIsRejectedWithoutChangingStock(array $cart, array $stock): void
    {
        foreach ($stock as $id => $amount) {
            query('UPDATE products SET stock=? WHERE id=?', [$amount, $id]);
        }
        $before = $this->stocks($cart);

        try {
            $this->placeOrder($cart);
            self::fail('受け付けてはいけない注文が受け付けられました。');
        } catch (DomainException) {
            // 受け付けない注文は、お客さまに伝えられる DomainException で止める。
        }

        self::assertSame($before, $this->stocks($cart), '在庫が変わっていない');
        self::assertSame(0, $this->rowCount('orders'), '注文が残っていない');
        self::assertSame(0, $this->rowCount('order_items'), '明細が残っていない');
        self::assertSame([], glob($this->receipts . '/*') ?: [], '注文控えが残っていない');
    }

    /** @return array<int, int> */
    private function stocks(array $cart): array
    {
        $stocks = [];
        foreach (array_keys($cart) as $id) {
            $stocks[$id] = (int) query('SELECT stock FROM products WHERE id=?', [$id])->fetchColumn();
        }
        return $stocks;
    }

    private function rowCount(string $table): int
    {
        return (int) query("SELECT COUNT(*) FROM $table")->fetchColumn();
    }
}
