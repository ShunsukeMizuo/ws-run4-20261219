<?php
declare(strict_types=1);
require __DIR__ . '/../src/web.php';
require __DIR__ . '/../src/orders.php';
$_SESSION['cart'] ??= [];
$error = '';
if (isPost()) {
    $id = integer(input($_POST, 'id')) ?? 0;
    $item = product($id);
    $action = input($_POST, 'action');
    $quantity = integer(input($_POST, 'quantity'), 0);
    if ($action === 'coupon') {
        try {
            $_SESSION['coupon'] = normalizeCoupon(input($_POST, 'coupon'));
        } catch (DomainException $e) {
            $error = $e->getMessage();
        }
    } elseif ($action === 'coupon_remove') {
        unset($_SESSION['coupon']);
    } elseif ($action === 'remove') {
        unset($_SESSION['cart'][$id]);
    } elseif (
        !$item ||
        $quantity === null ||
        $quantity < 1 ||
        !in_array($action, ['add', 'set'], true)
    ) {
        $error = '商品と数量を確認してください。';
    } else {
        $new = $action === 'add' ? ($_SESSION['cart'][$id] ?? 0) + $quantity : $quantity;
        if ($new > MAX_QUANTITY_PER_ITEM) {
            $error = '同じ商品は1注文につき' . MAX_QUANTITY_PER_ITEM . '個までです。';
        } elseif ($new > $item['stock']) {
            $error = '在庫を超える数量は指定できません。';
        } else {
            $_SESSION['cart'][$id] = $new;
        }
    }
    if ($error === '') {
        unset($_SESSION['checkout']);
        redirect('/cart.php');
    }
}
$rows = cartRows($_SESSION['cart']);
$coupon = $_SESSION['coupon'] ?? '';
pageStart('カート');
?>
<h1>カート</h1><?php if ($error): ?>
<p class="error" role="alert"><?= h($error) ?></p>
<?php endif; ?>
<?php if (!$rows): ?><p>カートは空です。</p>
<a href="/">商品を探す</a>
<?php else: $subtotal = 0; foreach ($rows as $row):
    $unit = (int) $row['unit'];
    $subtotal += $unit * $row['quantity']; ?>
<article class="cartrow">
    <div class="photo thumb <?= h($row['photo']) ?>"></div>
    <div>
        <a href="/product.php?id=<?= $row['id'] ?>"><?= h($row['name']) ?></a>
        <p><?= yen($unit) ?> / 点</p>
    </div>
    <form class="inline" method="post"><?= csrfField() ?>
        <input type="hidden" name="id" value="<?= $row['id'] ?>">
        <label>数量
            <input type="number" name="quantity" min="1" max="<?= min((int) $row['stock'], MAX_QUANTITY_PER_ITEM) ?>" value="<?= $row['quantity'] ?>" required>
        </label>
        <button name="action" value="set" class="secondary">更新</button>
        <button name="action" value="remove" class="link" formnovalidate>削除</button>
    </form>
</article>
<?php endforeach;
    $discount = couponDiscount($rows, $coupon);
    // 送料無料の判定はクーポン値引き後の税込の商品合計で行う。
    $afterDiscount = $subtotal - $discount;
    $shipping = shippingFee($afterDiscount);
    $coolFee = coolDeliveryFee($rows); ?>
<section class="summary">
    <p>商品合計 <b><?= yen($subtotal) ?></b></p>
    <?php if ($coupon !== ''): ?>
    <p>クーポン（<?= h($coupon) ?>） <b>−<?= yen($discount) ?></b></p>
    <?php if ($discount === 0): ?>
    <p>お酒はクーポンの値引きの対象外です。</p>
    <?php endif; ?>
    <?php endif; ?>
    <p>送料 <b><?= yen($shipping) ?></b></p>
    <?php if ($shipping > 0 && $afterDiscount < FREE_SHIPPING_THRESHOLD): ?>
    <p>あと<?= yen(FREE_SHIPPING_THRESHOLD - $afterDiscount) ?>で送料無料</p>
    <?php endif; ?>
    <?php if ($coolFee > 0): ?>
    <p>クール便（冷蔵の商品を含むため） <b><?= yen($coolFee) ?></b></p>
    <?php endif; ?>
    <p>お支払い合計 <strong><?= yen(orderTotal($subtotal, $shipping, 0, $discount, $coolFee)) ?></strong></p>
    <form class="inline" method="post"><?= csrfField() ?>
        <?php if ($coupon === ''): ?>
        <label>クーポンコード
            <input name="coupon" maxlength="20" autocomplete="off" required>
        </label>
        <button name="action" value="coupon" class="secondary">適用</button>
        <?php else: ?>
        <button name="action" value="coupon_remove" class="link" formnovalidate>クーポンを外す</button>
        <?php endif; ?>
    </form>
    <a class="button" href="/checkout.php">注文手続きへ</a>
</section>
<?php endif; pageEnd(); ?>
