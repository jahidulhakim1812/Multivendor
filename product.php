<?php
require_once 'config.php';
$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT p.*, u.shop_name, c.name AS cat_name FROM products p
    JOIN users u ON u.id = p.vendor_id JOIN categories c ON c.id = p.category_id WHERE p.id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();
include 'includes/header.php';
if (!$p) { echo '<p>Product not found.</p>'; include 'includes/footer.php'; exit; }
?>
<div class="detail">
  <img src="<?= $p['image'] ? 'uploads/' . e($p['image']) : 'https://via.placeholder.com/500x400?text=No+Image' ?>" alt="">
  <div>
    <h1><?= e($p['name']) ?></h1>
    <p class="muted">Category: <?= e($p['cat_name']) ?> | Sold by <b><?= e($p['shop_name']) ?></b></p>
    <div class="price" style="font-size:26px"><?= taka($p['sale_price'] ?: $p['price']) ?></div>
    <p><?= nl2br(e($p['description'])) ?></p>
    <p>Stock: <?= (int)$p['stock'] ?></p>
    <?php if ($p['stock'] > 0): ?>
    <form method="post" action="cart.php">
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
      <button class="btn">Add to Cart</button>
    </form>
    <?php else: ?><p style="color:red">Out of stock</p><?php endif; ?>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
