<?php
declare(strict_types=1);

function orderConfirmation(int $viewerId, array $order): ?array
{
    // 注文確認を見られるのは、その注文をした会員だけ。
    if ($viewerId < 1 || (int) ($order['member_id'] ?? 0) !== $viewerId) {
        return null;
    }

    return [
        'order' => $order,
        'total' => orderTotal(
            (int) $order['subtotal'],
            (int) $order['shipping'],
            (int) ($order['gift_fee'] ?? 0),
            (int) ($order['discount'] ?? 0),
            (int) ($order['cool_fee'] ?? 0),
        ),
        'delivery_note' => $order['note'],
    ];
}
