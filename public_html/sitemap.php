<?php
require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
$base = 'https://amstore.ink/';
$urls = ['index.php', 'shop.php?category=Hoodies', 'about.php', 'contact.php'];
try {
    foreach (products() as $item) $urls[] = 'product.php?id=' . (int)$item['id'];
} catch (Throwable $ex) { }
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach (array_unique($urls) as $url): ?><url><loc><?= e($base . $url) ?></loc></url>
<?php endforeach; ?></urlset>
