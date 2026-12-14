<?php
$cartData = cart();
$current = $_GET['page'] ?? 'home';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="SUPERSTORE - Modern full-stack online shopping">
  <title><?= e($title ?? 'SUPERSTORE') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="announcement">Free delivery on orders above ₹999 <span>•</span> Easy 7-day returns</div>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="index.php?page=home" aria-label="SUPERSTORE home">
      <span class="brand-mark">S</span>
      <span>SUPERSTORE</span>
    </a>
    <form class="search" action="index.php" method="get">
      <input type="hidden" name="page" value="shop">
      <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Search products, brands and categories">
      <button type="submit" aria-label="Search">⌕</button>
    </form>
    <nav class="header-actions" aria-label="Account actions">
      <?php if (is_logged_in()) { ?>
        <a href="index.php?page=account" class="icon-action"><span>◉</span><small>Account</small></a>
      <?php } else { ?>
        <a href="index.php?page=login" class="icon-action"><span>◉</span><small>Login</small></a>
      <?php } ?>
      <a href="index.php?page=wishlist" class="icon-action"><span>♡</span><small>Wishlist</small></a>
      <a href="index.php?page=cart" class="icon-action cart-link"><span>▢</span><small>Cart</small><b><?= (int)$cartData['count'] ?></b></a>
    </nav>
  </div>
  <nav class="category-nav">
    <div class="container">
      <a class="<?= $current === 'home' ? 'active' : '' ?>" href="index.php?page=home">Home</a>
      <a class="<?= $current === 'shop' ? 'active' : '' ?>" href="index.php?page=shop">Shop</a>
      <a href="index.php?page=shop&category=mobiles">Mobiles</a>
      <a href="index.php?page=shop&category=laptops">Laptops</a>
      <a href="index.php?page=shop&category=mens-clothing">Men</a>
      <a href="index.php?page=shop&category=womens-clothing">Women</a>
      <a href="index.php?page=offers">Offers</a>
      <a href="index.php?page=about">About Us</a>
      <a href="index.php?page=contact">Contact</a>
    </div>
  </nav>
</header>
<main>
