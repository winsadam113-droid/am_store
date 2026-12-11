<?php
require_once __DIR__ . '/includes/bootstrap.php';
try { $rows = cart_rows(); } catch (Throwable $ex) { $rows = []; }
$subtotal = 0;
foreach ($rows as $r) $subtotal += (float)$r['product']['price'] * $r['qty'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim((string)($_POST['full_name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $city = trim((string)($_POST['city'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    if (!$rows) $errors[] = 'Your bag is empty.';
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) $errors[] = 'Enter your full name.';
    if (!preg_match('/^[+0-9 ()-]{8,20}$/', $phone)) $errors[] = 'Enter a valid phone number.';
    if (mb_strlen($city) < 2 || mb_strlen($city) > 100) $errors[] = 'Enter your city.';
    if (mb_strlen($address) < 8 || mb_strlen($address) > 500) $errors[] = 'Enter your full delivery address.';
    if (!$errors) {
        try {
            $pdo = db();
            $pdo->beginTransaction();
            $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            $lockedRows = [];
            $total = 0;
            foreach ($rows as $r) {
                $lockSql = $driver === 'sqlite' ? 'SELECT * FROM products WHERE id=? AND active=1' : 'SELECT * FROM products WHERE id=? AND active=1 FOR UPDATE';
                $check = $pdo->prepare($lockSql);
                $check->execute([(int)$r['product']['id']]);
                $current = $check->fetch();
                if (!$current || (int)$current['stock'] < (int)$r['qty']) throw new RuntimeException('Stock changed for ' . $r['product']['name'] . '. Update your bag and try again.');
                $lockedRows[] = ['product'=>$current, 'size'=>$r['size'], 'color'=>$r['color'], 'qty'=>(int)$r['qty']];
                $total += (float)$current['price'] * (int)$r['qty'];
            }
            $stmt = $pdo->prepare("INSERT INTO orders (customer_name,phone,city,address,total,status,payment_method) VALUES (?,?,?,?,?,'Pending','Cash on delivery')");
            $stmt->execute([$name, $phone, $city, $address, $total]);
            $orderId = (int)$pdo->lastInsertId();
            $line = $pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,price,size,color,quantity) VALUES (?,?,?,?,?,?,?)');
            $stock = $pdo->prepare('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?');
            foreach ($lockedRows as $r) {
                $line->execute([$orderId, $r['product']['id'], $r['product']['name'], $r['product']['price'], $r['size'], $r['color'], $r['qty']]);
                $stock->execute([$r['qty'], $r['product']['id'], $r['qty']]);
                if ($stock->rowCount() !== 1) throw new RuntimeException('Stock changed while saving your order. Please try again.');
            }
            $pdo->commit();
            $_SESSION['order_email_sent'] = notify_store_order($orderId, $name, $phone, $city, $address, $lockedRows, $total);
            $_SESSION['cart'] = [];
            $_SESSION['placed_order'] = $orderId;
            go('checkout.php?success=1');
        } catch (Throwable $ex) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $ex instanceof RuntimeException ? $ex->getMessage() : 'Order could not be saved. Check database setup and try again.';
        }
    }
}
if (isset($_GET['success']) && !empty($_SESSION['placed_order'])) {
    $orderId = (int)$_SESSION['placed_order'];
    unset($_SESSION['placed_order']);
    $pageTitle = 'Order received — A.M STORE';
    require __DIR__ . '/includes/header.php';
    ?><section class="page-wrap"><div class="empty"><p class="eyebrow">Order received</p><h1 class="page-title">Thank you.</h1><p>Your order is recorded. Payment is cash on delivery. We’ll call you using the number you provided to confirm your hoodie, size, color, and delivery details before dispatch.</p><?php if (array_key_exists('order_email_sent', $_SESSION)): if ($_SESSION['order_email_sent']): ?><p class="email-confirmation">The store email system accepted the notification.</p><?php else: ?><p class="flash error">Your order is saved, but the store email notification could not be sent yet. The order remains available in the store dashboard.</p><?php endif; unset($_SESSION['order_email_sent']); endif; ?><a class="button black" href="shop.php">Back to the shop</a></div></section><?php require __DIR__ . '/includes/footer.php'; exit;
}
$pageTitle = 'Checkout — A.M STORE';
require __DIR__ . '/includes/header.php';
?><section class="page-wrap"><p class="eyebrow">Almost yours</p><h1 class="page-title">Checkout</h1><?php if ($errors): ?><div class="flash error"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach ?></div><?php endif ?><?php if (!$rows): ?><div class="empty"><p>Your bag is empty.</p><a class="button black" href="shop.php">Browse the collection</a></div><?php else: ?><div class="checkout-layout"><form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><div class="form-field wide"><label for="full_name">Full name</label><input id="full_name" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>" maxlength="120" autocomplete="name" required></div><div class="form-field"><label for="phone">Phone number</label><input id="phone" name="phone" value="<?= e($_POST['phone'] ?? '') ?>" maxlength="20" autocomplete="tel" placeholder="06…" required></div><div class="form-field"><label for="city">City</label><input id="city" name="city" value="<?= e($_POST['city'] ?? '') ?>" maxlength="100" autocomplete="address-level2" required></div><div class="form-field wide"><label for="address">Full delivery address</label><textarea id="address" name="address" maxlength="500" autocomplete="street-address" required><?= e($_POST['address'] ?? '') ?></textarea></div><div class="form-field wide"><label>Payment</label><div class="flash">Cash on delivery — pay when your order arrives. No payment details are collected online.</div></div><button class="button wide" type="submit">Place order · <?= money($subtotal) ?></button></form><aside class="summary"><h2>Your order</h2><?php foreach ($rows as $r): ?><div class="summary-line"><span><?= e($r['product']['name']) ?> × <?= (int)$r['qty'] ?><br><small><?= e($r['size']) ?> / <?= e($r['color']) ?></small></span><strong><?= money($r['product']['price'] * $r['qty']) ?></strong></div><?php endforeach ?><div class="summary-line"><span>Delivery</span><strong>Free</strong></div><div class="summary-line summary-total"><span>Total</span><strong><?= money($subtotal) ?></strong></div></aside></div><?php endif ?></section><?php require __DIR__ . '/includes/footer.php';
