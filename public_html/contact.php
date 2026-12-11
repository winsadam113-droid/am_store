<?php
require_once __DIR__ . '/includes/bootstrap.php';
$error = '';
$sent = !empty($_SESSION['contact_success']);
unset($_SESSION['contact_success']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim((string)($_POST['name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));
    if (mb_strlen($name) >= 2 && mb_strlen($name) <= 120 && preg_match('/^[+0-9 ()-]{8,20}$/', $phone) && mb_strlen($message) >= 5 && mb_strlen($message) <= 1500) {
        try {
            $stmt = db()->prepare('INSERT INTO contact_messages(name,phone,message) VALUES(?,?,?)');
            $stmt->execute([$name, $phone, $message]);
            $_SESSION['contact_success'] = true;
            go('contact.php');
        } catch (Throwable $ex) {
            $error = 'Message could not be saved. Check the database setup and try again.';
        }
    } else {
        $error = 'Please enter your name, a valid phone number, and a message (5–1500 characters).';
    }
}
$pageTitle = 'Contact — A.M STORE';
require __DIR__ . '/includes/header.php';
?><section class="page-wrap"><p class="eyebrow">We’ll get back to you</p><h1 class="page-title">Talk to us.</h1><p class="page-lede">Questions about fit, stock, or delivery? Leave your number and message.</p><?php if ($sent): ?><div class="flash">Message saved. The store team can follow up using the phone number you provided.</div><?php else: ?><?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif ?><form method="post" class="form-grid" style="max-width:680px"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><div class="form-field"><label for="name">Name</label><input id="name" name="name" required maxlength="120" autocomplete="name" value="<?= e($_POST['name'] ?? '') ?>"></div><div class="form-field"><label for="phone">Phone number</label><input id="phone" name="phone" required maxlength="20" autocomplete="tel" value="<?= e($_POST['phone'] ?? '') ?>"></div><div class="form-field wide"><label for="message">Message</label><textarea id="message" name="message" required maxlength="1500"><?= e($_POST['message'] ?? '') ?></textarea></div><button class="button wide" type="submit">Send message</button></form><?php endif ?></section><?php require __DIR__ . '/includes/footer.php';
