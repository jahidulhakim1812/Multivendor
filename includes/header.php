<?php
require_once __DIR__ . '/../config.php';
$cartCount = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
$user = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>MultiShop</title>
<link rel="stylesheet" href="<?= BASE ?>/assets/style.css">
</head>
<body>
<header class="site-header">
<nav class="nav" aria-label="Main navigation">
  <a class="logo" href="<?= BASE ?>/index.php"><span>M</span> <strong>MultiShop</strong></a>
  <div class="links store-links" aria-label="Shop sections">
    <a class="nav-home" href="<?= BASE ?>/index.php">Home</a>
    <a href="<?= BASE ?>/index.php#category-section">Categories</a>
    <a href="<?= BASE ?>/index.php#flash-sale">Flash sale</a>
    <a href="<?= BASE ?>/index.php#favourites">Favourites</a>
    <a href="<?= BASE ?>/index.php#popular">Popular</a>
    <a href="<?= BASE ?>/index.php#latest-products">Latest products</a>
  </div>
  <div class="links nav-account">
    <?php if (!$user): ?>
      <a href="<?= BASE ?>/login.php">Login</a>
      <a class="nav-cta" href="<?= BASE ?>/register.php">Create account</a>
    <?php else: ?>
      <?php if ($user['role'] === 'customer'): ?>
        <a href="<?= BASE ?>/cart.php">Cart <span class="cart-count"><?= $cartCount ?></span></a>
        <a href="<?= BASE ?>/my_orders.php">My Orders</a>
      <?php elseif ($user['role'] === 'vendor'): ?>
        <a href="<?= BASE ?>/vendor/dashboard.php">Vendor Panel</a>
      <?php else: ?>
        <a href="<?= BASE ?>/admin/dashboard.php">Admin Panel</a>
      <?php endif; ?>
      <a href="<?= BASE ?>/logout.php">Logout</a>
    <?php endif; ?>
  </div>
</nav>
</header>
<div class="container">
