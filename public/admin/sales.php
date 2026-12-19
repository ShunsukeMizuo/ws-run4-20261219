<?php
declare(strict_types=1);
require __DIR__ . '/../../src/web.php';
requireMember(true);
// 金額は注文時に税込で保存された値を集計する。住所・決済情報などは取得しない。
$rows = query(
    "SELECT DATE_FORMAT(ordered_at, '%Y-%m') AS month,
            COUNT(*) AS orders,
            SUM(subtotal) AS subtotal,
            SUM(discount) AS discount,
            SUM(shipping) AS shipping,
            SUM(cool_fee) AS cool_fee,
            SUM(gift_fee) AS gift_fee
       FROM orders
      GROUP BY month
      ORDER BY month DESC",
)->fetchAll();
pageStart('月別売上');
?>
<a class="back" href="/admin/index.php">← 商品管理</a>
<h1>月別売上</h1>
<p>注文日ごとに集計しています。金額はすべて税込です。</p>
<?php if (!$rows): ?>
<p>注文はまだありません。</p>
<?php else: ?>
<div class="tablewrap">
    <table>
        <thead>
            <tr>
                <th>月</th>
                <th>注文件数</th>
                <th>商品合計</th>
                <th>値引き合計</th>
                <th>送料合計</th>
                <th>クール便料金合計</th>
                <th>包装料合計</th>
                <th>お支払い合計</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row):
                [$year, $month] = explode('-', (string) $row['month']);
                $subtotal = (int) $row['subtotal'];
                $discount = (int) $row['discount'];
                $shipping = (int) $row['shipping'];
                $coolFee = (int) $row['cool_fee'];
                $giftFee = (int) $row['gift_fee'];
            ?>
            <tr>
                <td><?= h($year . '年' . (int) $month . '月') ?></td>
                <td><?= number_format((int) $row['orders']) ?>件</td>
                <td><?= yen($subtotal) ?></td>
                <td>−<?= yen($discount) ?></td>
                <td><?= yen($shipping) ?></td>
                <td><?= yen($coolFee) ?></td>
                <td><?= yen($giftFee) ?></td>
                <td><?= yen(orderTotal($subtotal, $shipping, $giftFee, $discount, $coolFee)) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php pageEnd(); ?>
