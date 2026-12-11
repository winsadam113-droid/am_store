<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (!empty($_SESSION['admin_id'])) go('index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $user = trim((string)($_POST['username'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $now = time();
    $attempts = array_values(array_filter(is_array($_SESSION['admin_login_attempts'] ?? null) ? $_SESSION['admin_login_attempts'] : [], static fn($stamp) => is_int($stamp) && $stamp > $now - 900));
    if (count($attempts) >= 5) {
        $error = 'Too many attempts. Please wait 15 minutes and try again.';
    } else {
        try {
            $stmt = db()->prepare('SELECT id,username,password_hash FROM admins WHERE username=?');
            $stmt->execute([$user]);
            $admin = $stmt->fetch();
            if ($admin && password_verify($pass, $admin['password_hash'])) {
                unset($_SESSION['admin_login_attempts']);
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$admin['id'];
                $_SESSION['admin_name'] = $admin['username'];
                go('index.php');
            }
            $attempts[] = $now;
            $_SESSION['admin_login_attempts'] = $attempts;
            $error = 'Username or password was not recognized.';
        } catch (Throwable $ex) {
            $error = 'Database unavailable. Import database.sql and check includes/bootstrap.php.';
        }
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Admin login — A.M STORE</title><link rel="stylesheet" href="../css/style.css"></head><body><main class="page-wrap"><div class="admin-shell" style="max-width:480px"><a class="wordmark" href="../index.php">A.M<span>.</span> <small>STORE</small></a><h1 class="page-title" style="margin-top:35px">Admin login</h1><p class="page-lede">Manage products and customer orders.</p><?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif ?><form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><div class="form-field wide"><label for="username">Username</label><input id="username" name="username" required autocomplete="username"></div><div class="form-field wide"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password"></div><button class="button wide" type="submit">Sign in</button></form><p style="font-size:12px;margin-top:20px"><a href="setup.php">First time? Create the administrator account</a></p></div></main></body></html>
