<?php
require_once 'config.php';
require_role('customer');
$uid = $_SESSION['user']['id'];
$stmt = $conn->prepare("SELECT oi.*, o.created_at, p.name, u.shop_name
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    JOIN products p ON p.id = oi.product_id
    JOIN users u ON u.id = oi.vendor_id
    WHERE o.customer_id = ? ORDER BY o.id DESC");
$stmt->bind_param('i', $uid);
$stmt->execute();
$rows = $stmt->get_result();
include 'includes/header.php';
?>
<h1>My Orders</h1>
<?php if (isset($_GET['placed'])): ?><div class="alert success">Order placed successfully! 🎉</div><?php endif; ?>
<table>
  <tr><th>Order #</th><th>Date</th><th>Product</th><th>Shop</th><th>Qty</th><th>Price</th><th>Status</th></tr>
  <?php while ($r = $rows->fetch_assoc()): ?>
  <tr>
    <td>#<?= $r['order_id'] ?></td>
    <td><?= date('d M Y', strtotime($r['created_at'])) ?></td>
    <td><?= e($r['name']) ?></td>
    <td><?= e($r['shop_name']) ?></td>
    <td><?= $r['quantity'] ?></td>
    <td><?= taka($r['price'] * $r['quantity']) ?></td>
    <td><?= e($r['status']) ?></td>
  </tr>
  <?php endwhile; ?>
</table>
<?php if ($rows->num_rows === 0) echo '<p>No orders yet.</p>'; ?>
<?php include 'includes/footer.php'; ?>
