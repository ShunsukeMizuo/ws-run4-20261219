<?php
declare(strict_types=1);

require_once __DIR__ . '/part2/WorkshopOrderTestCase.php';
require_once __DIR__ . '/../src/order-detail.php';

// 注文確認ページ：明細を見られるのは注文した本人だけ。配送メモはタグも含めて文字として表示する。
final class OrderDetailAccessTest extends WorkshopOrderTestCase
{
    private const MEMBER_A = ['id' => 1, 'email' => 'member-a@example.test', 'name' => '会員A'];
    private const MEMBER_B = ['id' => 2, 'email' => 'member-b@example.test', 'name' => '会員B'];

    private function orderWithNote(int $member, string $note): array
    {
        $cart = [1 => 1];
        $key = bin2hex(random_bytes(16));
        $id = createOrder($member, $cart, $key, cartSignature(cartRows($cart)), '架空のお届け先', '', $note);
        return query('SELECT * FROM orders WHERE id=?', [$id])->fetch();
    }

    /** 注文確認ページと同じ流れで、表示する配送メモのHTMLを作る。本人でなければ null。 */
    private function noteHtmlFor(array $member, int $orderId): ?string
    {
        $order = loadOrderDetail($member, $orderId);
        $confirmation = $order === null ? null : orderConfirmation((int) $member['id'], $order);
        return $confirmation === null ? null : orderNoteHtml($confirmation['delivery_note']);
    }

    public function testSampleOrderOpensOnlyForItsOwner(): void
    {
        // 見本注文2・3・1002 は会員B・Cの注文。会員Aには見せない。
        foreach ([2, 3, 1002, 4003] as $othersSample) {
            self::assertNull(loadOrderDetail(self::MEMBER_A, $othersSample), "見本注文 $othersSample");
            self::assertNull($this->noteHtmlFor(self::MEMBER_A, $othersSample), "見本注文 $othersSample");
        }
        $own = loadOrderDetail(self::MEMBER_A, 1001);
        self::assertNotNull($own);
        self::assertSame(1, $own['member_id']);
        self::assertNotNull(orderConfirmation(1, $own));
    }

    public function testSampleAccountNeedsMatchingEmail(): void
    {
        $impostor = ['id' => 1, 'email' => 'someone@example.test', 'name' => '別人'];
        self::assertNull(loadOrderDetail($impostor, 1));
    }

    public function testNewOrderOpensOnlyForItsOwner(): void
    {
        $order = $this->orderWithNote(2, '会員Bのメモ');
        $id = (int) $order['id'];
        // 会員Aは、同じ番号の自分の見本注文が出ることはあっても、会員Bの注文の中身は見えない。
        $seenByA = loadOrderDetail(self::MEMBER_A, $id);
        self::assertNotSame(2, $seenByA['member_id'] ?? null);
        self::assertNotSame('会員Bのメモ', $seenByA['note'] ?? null);
        // 見本注文を持たない会員には何も返さない。
        $other = ['id' => 5, 'email' => 'member-5@example.test', 'name' => '会員5'];
        self::assertNull(loadOrderDetail($other, $id));
        self::assertNull(orderConfirmation(1, $order), '注文の持ち主でない会員');
        self::assertNull(orderConfirmation(0, $order), 'ログインしていない');
        self::assertNotNull(orderConfirmation(2, $order));
        self::assertSame(2, (int) loadOrderDetail(self::MEMBER_B, (int) $order['id'])['member_id']);
    }

    public function testSampleNoteTagsAreShownAsText(): void
    {
        self::assertSame('&lt;b&gt;不在時は宅配ボックスへ&lt;/b&gt;', $this->noteHtmlFor(self::MEMBER_B, 2));
        self::assertSame('&lt;b&gt;割れ物注意&lt;/b&gt;でお願いします', $this->noteHtmlFor(self::MEMBER_A, 1001));
    }

    public function testNewOrderNoteIsShownExactlyAsEntered(): void
    {
        $note = '<b>急ぎ</b> &lt;i&gt; <script>alert(1)</script> "引用" & \'x\'';
        $order = $this->orderWithNote(1, $note);
        $html = $this->noteHtmlFor(self::MEMBER_A, (int) $order['id']);

        self::assertSame(
            '&lt;b&gt;急ぎ&lt;/b&gt; &amp;lt;i&amp;gt; &lt;script&gt;alert(1)&lt;/script&gt; &quot;引用&quot; &amp; &#039;x&#039;',
            $html,
        );
        self::assertStringNotContainsString('<', $html);
        self::assertSame($note, html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'), '画面に出る文字が入力と同じ');
    }

    public function testNewOrderIsNotMixedUpWithSampleOrderOfSameNumber(): void
    {
        // 空の表では注文番号が1から振られ、見本注文1・2と同じ番号になる。
        $first = $this->orderWithNote(1, '');
        $second = $this->orderWithNote(2, '<b>不在時は宅配ボックスへ</b>');
        self::assertSame([1, 2], [(int) $first['id'], (int) $second['id']]);

        $own = loadOrderDetail(self::MEMBER_A, 1);
        self::assertSame('', $own['note'], '空欄のメモを見本のメモで置き換えない');
        self::assertSame('架空のお届け先', $own['address']);
        self::assertSame('&lt;b&gt;不在時は宅配ボックスへ&lt;/b&gt;', $this->noteHtmlFor(self::MEMBER_B, 2));
        // 会員Aは、番号が同じでも会員Bの新しい注文2を開けない。
        self::assertNull($this->noteHtmlFor(self::MEMBER_A, 2));
    }
}
