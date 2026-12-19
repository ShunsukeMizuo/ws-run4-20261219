<?php
declare(strict_types=1);
require_once __DIR__ . '/../database/review-orders.php';

// 注文の明細を返すのは、ログイン中の会員がその注文をした本人のときだけ。
function loadOrderDetail(array $member, int $orderId): ?array
{
    $memberId = (int) $member['id'];

    // DBに保存された注文は、本人の注文だけを取得する。メモは入力されたまま使う。
    $order = query('SELECT * FROM orders WHERE id=? AND member_id=?', [$orderId, $memberId])->fetch();
    if ($order) {
        $order['customer'] = $member['name'];
        $order['items'] = query('SELECT * FROM order_items WHERE order_id=? ORDER BY product_id', [$orderId])->fetchAll();
        return $order;
    }

    // 見本注文は、見本会員本人が自分の注文を開いたときだけ返す。
    $archive = workshopOrderArchive();
    $isWorkshopMember = ($archive['accounts'][$memberId] ?? null) === $member['email'];
    $sample = $isWorkshopMember ? ($archive['orders'][$orderId] ?? null) : null;
    if ($sample === null || $sample['member_id'] !== $memberId) {
        return null;
    }
    return $sample;
}

// 配送メモは、見本注文でも新しい注文でも、<b> などのタグを含めて入力どおりの文字として出力する。
function orderNoteHtml(string $note): string
{
    return htmlspecialchars($note, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
