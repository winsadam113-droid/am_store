<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    if ($action === 'add') {
        $id = (int)($_POST['product_id'] ?? 0);
        $p = product($id);
        $size = is_string($_POST['size'] ?? null) ? trim($_POST['size']) : '';
        $color = is_string($_POST['color'] ?? null) ? trim($_POST['color']) : '';
        $allowedSizes = $p ? option_list($p['sizes']) : [];
        $allowedColors = $p ? option_list($p['color_options']) : [];
        $qty = max(1, min(20, (int)($_POST['quantity'] ?? 1)));
        if (!$p || (int)$p['stock'] < 1 || !in_array($size, $allowedSizes, true) || !in_array($color, $allowedColors, true) || $qty > (int)$p['stock']) {
            $_SESSION['flash'] = 'That option is unavailable. Please check size, color, and stock.';
            go('product.php?id=' . $id);
        }
        $key = $id . '|' . $size . '|' . $color;
        $old = (int)($_SESSION['cart'][$key]['qty'] ?? 0);
        $_SESSION['cart'][$key] = ['product_id'=>$id, 'size'=>$size, 'color'=>$color, 'qty'=>min((int)$p['stock'], 20, $old + $qty)];
        $_SESSION['flash'] = 'Added to your bag.';
        go(isset($_POST['buy_now']) ? 'checkout.php' : 'cart.php');
    }
    if ($action === 'update') {
        foreach (is_array($_POST['qty'] ?? null) ? $_POST['qty'] : [] as $key => $qty) {
            if (!is_string($key) || !isset($_SESSION['cart'][$key]) || !is_array($_SESSION['cart'][$key])) continue;
            $line = $_SESSION['cart'][$key];
            $p = product((int)($line['product_id'] ?? 0));
            if (!$p || (int)$p['stock'] < 1) { unset($_SESSION['cart'][$key]); continue; }
            $_SESSION['cart'][$key]['qty'] = min((int)$p['stock'], 20, max(1, (int)$qty));
        }
        $_SESSION['flash'] = 'Your bag was updated.';
        go('cart.php');
    }
    if ($action === 'remove') {
        $key = is_string($_POST['key'] ?? null) ? $_POST['key'] : '';
        if ($key !== '') unset($_SESSION['cart'][$key]);
        $_SESSION['flash'] = 'Item removed from your bag.';
        go('cart.php');
    }
}

try { $rows = cart_rows(); } catch (Throwable $ex) { $rows = []; $dbMissing = true; }
$subtotal = 0;
foreach ($rows as $r) $subtotal += (float)$r['product']['price'] * $r['qty'];
$pageTitle = 'Your bag — A.M STORE';
require __DIR__ . '/includes/header.php';
if (!empty($_SESSION['flash'])) { echo '<div class="page-wrap" style="padding-bottom:0"><div class="flash">' . e($_SESSION['flash']) . '</div></div>'; unset($_SESSION['flash']); }
?><section class="page-wrap"><p class="eyebrow">Your selection</p><h1 class="page-title">Your bag</h1><?php if (!$rows): ?><div class="empty"><h2>Your bag is waiting.</h2><p>Find a piece that feels like you.</p><a class="button black" href="shop.php">Continue shopping</a></div><?php else: ?><div class="cart-layout"><div><form method="post" action="cart.php"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update"><?php foreach ($rows as $r): ?><div class="cart-row"><img src="<?= image_url($r['product']['front_image']) ?>" alt="<?= e($r['product']['name']) ?>" loading="lazy"><div><h3><?= e($r['product']['name']) ?></h3><p>Size <?= e($r['size']) ?> · <?= e($r['color']) ?> · <?= money($r['product']['price']) ?></p><label>Qty <input type="number" name="qty[<?= e($r['key']) ?>]" value="<?= (int)$r['qty'] ?>" min="1" max="<?= min(20, (int)$r['product']['stock']) ?>"></label><div style="margin-top:9px"><button type="submit" class="remove" form="remove-<?= md5($r['key']) ?>">Remove</button></div></div><strong><?= money($r['product']['price'] * $r['qty']) ?></strong></div><?php endforeach ?><button class="button outline" style="margin-top:18px" type="submit">Update quantities</button></form><?php foreach ($rows as $r): ?><form id="remove-<?= md5($r['key']) ?>" method="post" action="cart.php" style="display:none"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="remove"><input type="hidden" name="key" value="<?= e($r['key']) ?>"></form><?php endforeach ?></div><aside class="summary"><h2>Order summary</h2><div class="summary-line"><span>Subtotal</span><strong><?= money($subtotal) ?></strong></div><div class="summary-line"><span>Delivery</span><strong>Free</strong></div><div class="summary-line summary-total"><span>Total</span><strong><?= money($subtotal) ?></strong></div><a class="button full" href="checkout.php">Continue to checkout</a><a class="button outline full" href="shop.php">Continue shopping</a></aside></div><?php endif ?></section><?php require __DIR__ . '/includes/footer.php';
