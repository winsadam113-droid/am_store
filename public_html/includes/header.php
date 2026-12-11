<?php
require_once __DIR__ . '/bootstrap.php';
$pageTitle = $pageTitle ?? 'A.M STORE — Wear your identity';
$pageDescription = $pageDescription ?? 'A.M STORE — Moroccan streetwear with oversized silhouettes and original graphic hoodies.';
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$scriptFile = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
$isAdminPage = preg_match('~/admin/~', $scriptName) || preg_match('~/admin/~', $scriptFile) || preg_match('~^admin/~', $scriptName);
$rootPrefix = $isAdminPage ? '..' : '.';
$host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
$requestPath = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$canonicalQuery = '';
if (basename($scriptName) === 'product.php' && isset($_GET['id'])) $canonicalQuery = '?id=' . (int)$_GET['id'];
if (basename($scriptName) === 'shop.php' && isset($_GET['category']) && is_string($_GET['category'])) $canonicalQuery = '?category=' . rawurlencode($_GET['category']);
$canonical = $host ? (($isHttps ? 'https' : 'http') . '://' . $host . $requestPath . $canonicalQuery) : ($requestPath . $canonicalQuery);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#111111"><meta name="description" content="<?= e($pageDescription) ?>"><meta name="robots" content="<?= $isAdminPage ? 'noindex,nofollow' : 'index,follow' ?>"><link rel="canonical" href="<?= e($canonical) ?>"><meta property="og:type" content="website"><meta property="og:title" content="<?= e($pageTitle) ?>"><meta property="og:description" content="<?= e($pageDescription) ?>"><title><?= e($pageTitle) ?></title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Oswald:wght@500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?= e($rootPrefix) ?>/css/style.css"></head><body><div class="announcement">Free delivery on every order <span>·</span> Across Morocco</div><header class="site-header"><a class="wordmark" href="<?= e($rootPrefix) ?>/index.php" aria-label="A.M Store home">A.M<span>.</span> <small>STORE</small></a><button class="menu-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="main-nav">☰</button><nav class="main-nav" id="main-nav"><a href="<?= e($rootPrefix) ?>/index.php">Home</a><a href="<?= e($rootPrefix) ?>/shop.php">Shop</a><a href="<?= e($rootPrefix) ?>/shop.php?category=Hoodies">Collections</a><a href="<?= e($rootPrefix) ?>/about.php">About</a><a href="<?= e($rootPrefix) ?>/contact.php">Contact</a></nav><a class="cart-link" href="<?= e($rootPrefix) ?>/cart.php" aria-label="Shopping bag">BAG <span class="cart-count"><?= cart_count() ?></span></a></header><main>
