<?php
const APP_ENV = 'production';
const DB_HOST = 'localhost';
const DB_NAME = 'am_store';
const DB_USER = 'root';
const DB_PASS = '';
const ORDER_NOTIFICATION_EMAIL = 'winsadam113@gmail.com';

$isHttps = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), geolocation=(), microphone=()');
    if ($isHttps) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    } catch (PDOException $mysqlError) {
        if (APP_ENV === 'production' || !extension_loaded('pdo_sqlite')) throw $mysqlError;
        $storage = dirname(__DIR__) . '/storage';
        if (!is_dir($storage) || !is_writable($storage)) throw $mysqlError;
        $pdo = new PDO('sqlite:' . $storage . '/am_store.sqlite', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        initialize_sqlite_store($pdo);
        return $pdo;
    }
}
function initialize_sqlite_store(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP);
    CREATE TABLE IF NOT EXISTS products (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, category TEXT NOT NULL, price REAL NOT NULL, description TEXT NOT NULL, front_image TEXT NOT NULL, back_image TEXT NOT NULL, sizes TEXT NOT NULL DEFAULT 'M,L,XL', color_options TEXT NOT NULL DEFAULT 'Black,White', stock INTEGER NOT NULL DEFAULT 0, active INTEGER NOT NULL DEFAULT 1, created_at TEXT DEFAULT CURRENT_TIMESTAMP);
    CREATE TABLE IF NOT EXISTS orders (id INTEGER PRIMARY KEY AUTOINCREMENT, customer_name TEXT NOT NULL, phone TEXT NOT NULL, city TEXT NOT NULL, address TEXT NOT NULL, total REAL NOT NULL, status TEXT NOT NULL DEFAULT 'Pending', payment_method TEXT NOT NULL DEFAULT 'Cash on delivery', created_at TEXT DEFAULT CURRENT_TIMESTAMP);
    CREATE TABLE IF NOT EXISTS order_items (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER NOT NULL, product_id INTEGER, product_name TEXT NOT NULL, price REAL NOT NULL, size TEXT NOT NULL, color TEXT NOT NULL, quantity INTEGER NOT NULL, FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE, FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE SET NULL);
    CREATE TABLE IF NOT EXISTS contact_messages (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, phone TEXT NOT NULL, message TEXT NOT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP);");
    if (!(int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn()) {
        $seed = $pdo->prepare('INSERT INTO products(name,category,price,description,front_image,back_image,sizes,color_options,stock) VALUES(?,?,?,?,?,?,?,?,?)');
        $rows = [
            ['Paradise V1 Graphic Hoodie','Hoodies',590,'A quiet front graphic meets a dreamlike back print. An oversized everyday layer with a contrast that feels like its name.','designs/bliss_front.png','designs/bliss_back.png','M,L,XL','Black,White',30],
            ['Hell Graphic Hoodie','Hoodies',590,'A monochrome portrait and red Arabic calligraphy give this oversized hoodie its edge. Original front and back artwork.','designs/hell_front.png','designs/hell_back.png','M,L,XL','Black,White',25],
            ['Paradise V2 Graphic Hoodie','Hoodies',590,'A familiar cartoon world reframed through distressed artwork and red calligraphy, printed across both sides.','designs/paradise_front.png','designs/paradise_back.png','M,L,XL','Black,White',25],
        ];
        foreach ($rows as $row) $seed->execute($row);
    }
}
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function money($value): string { return number_format((float)$value, 0, '.', ',') . ' MAD'; }
function go(string $url): never { header('Location: ' . $url); exit; }
function option_list(?string $value): array {
    return array_values(array_filter(array_map('trim', explode(',', (string)$value)), static fn($item) => $item !== ''));
}
function products(?string $category = null): array {
    $sql = 'SELECT * FROM products WHERE active = 1'; $params = [];
    if ($category && $category !== 'All') { $sql .= ' AND category = ?'; $params[] = $category; }
    $sql .= ' ORDER BY created_at DESC, id DESC';
    $stmt = db()->prepare($sql); $stmt->execute($params); return $stmt->fetchAll();
}
function product(int $id): ?array {
    $stmt = db()->prepare('SELECT * FROM products WHERE id = ? AND active = 1'); $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}
function product_order_count(int $productId): int {
    $stmt = db()->prepare("SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi INNER JOIN orders o ON o.id=oi.order_id WHERE oi.product_id=? AND o.status!='Cancelled'");
    $stmt->execute([$productId]); return (int)$stmt->fetchColumn();
}
function notify_store_order(int $orderId, string $name, string $phone, string $city, string $address, array $rows, float $total): bool {
    if (!filter_var(ORDER_NOTIFICATION_EMAIL, FILTER_VALIDATE_EMAIL)) return false;
    $lines = ['New A.M STORE cash-on-delivery order', 'Order reference: ' . $orderId, '', 'Customer: ' . $name, 'Phone: ' . $phone, 'City: ' . $city, 'Address: ' . $address, '', 'Items:'];
    foreach ($rows as $row) $lines[] = '- ' . $row['product']['name'] . ' | size ' . $row['size'] . ' | ' . $row['color'] . ' | qty ' . $row['qty'] . ' | ' . money((float)$row['product']['price'] * $row['qty']);
    $lines[] = ''; $lines[] = 'Total: ' . money($total); $lines[] = 'Payment: Cash on delivery';
    $sent = @mail(ORDER_NOTIFICATION_EMAIL, 'New A.M STORE order #' . $orderId, implode("\r\n", $lines));
    if (!$sent) error_log('A.M STORE order notification mail() failed for order ' . $orderId . '; configure an authenticated SMTP transport.');
    return $sent;
}
function cart_count(): int { $count = 0; foreach (cart_rows() as $line) $count += (int)$line['qty']; return $count; }
function cart_rows(): array {
    $rows = [];
    foreach ($_SESSION['cart'] ?? [] as $key => $line) {
        if (!is_array($line)) continue;
        $item = product((int)($line['product_id'] ?? 0));
        $size = trim((string)($line['size'] ?? ''));
        $color = trim((string)($line['color'] ?? ''));
        $qty = min(20, max(1, (int)($line['qty'] ?? 0)));
        if ($item && (int)$item['stock'] > 0 && in_array($size, option_list($item['sizes']), true) && in_array($color, option_list($item['color_options']), true)) {
            $rows[] = ['key'=>$key, 'product'=>$item, 'size'=>$size, 'color'=>$color, 'qty'=>min((int)$item['stock'], $qty)];
        }
    }
    return $rows;
}
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_check(): void { if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) { http_response_code(419); exit('Your session expired. Please go back and try again.'); } }
function image_url(string $name): string { return $name !== '' ? e(str_replace('\\', '/', $name)) : 'https://images.unsplash.com/photo-1556821840-3a63f95609a7?auto=format&fit=crop&w=900&q=85'; }
