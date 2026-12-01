<?php
require_once '../config.php';
require_role('admin');

// Approve / reject vendors, delete products
if (isset($_GET['approve'])) {
    $stmt = $conn->prepare("UPDATE users SET status='approved' WHERE id=? AND role='vendor'");
    $stmt->bind_param('i', $_GET['approve']); $stmt->execute();
    header('Location: dashboard.php'); exit;
}
if (isset($_GET['remove_vendor'])) {
    $stmt = $conn->prepare("DELETE FROM users WHERE id=? AND role='vendor'");
    $stmt->bind_param('i', $_GET['remove_vendor']); $stmt->execute();
    header('Location: dashboard.php'); exit;
}
if (isset($_GET['delete_product'])) {
    $stmt = $conn->prepare("DELETE FROM products WHERE id=?");
    $stmt->bind_param('i', $_GET['delete_product']); $stmt->execute();
    header('Location: dashboard.php'); exit;
}

$count = fn($sql) => $conn->query($sql)->fetch_assoc()['c'];
$pendingVendors = $count("SELECT COUNT(*) c FROM users WHERE role='vendor' AND status='pending'");
$vendors   = $conn->query("SELECT * FROM users WHERE role='vendor' ORDER BY status, id DESC");
$products  = $conn->query("SELECT p.*, u.shop_name FROM products p JOIN users u ON u.id=p.vendor_id ORDER BY p.id DESC");
$orders    = $conn->query("SELECT o.*, u.name AS cname FROM orders o JOIN users u ON u.id=o.customer_id ORDER BY o.id DESC");

include '../includes/header.php';
?>
<h1>Admin Dashboard</h1>
<?php if ($pendingVendors > 0): ?>
  <div class="alert success">
    <?= $pendingVendors ?> vendor <?= $pendingVendors === 1 ? 'account needs' : 'accounts need' ?> approval.
  </div>
<?php endif; ?>
<div class="stats">
  <div class="stat"><b><?= $count("SELECT COUNT(*) c FROM users WHERE role='customer'") ?></b>Customers</div>
  <div class="stat"><b><?= $count("SELECT COUNT(*) c FROM users WHERE role='vendor'") ?></b>Vendors</div>
  <div class="stat"><b><?= $count("SELECT COUNT(*) c FROM products") ?></b>Products</div>
  <div class="stat"><b><?= $count("SELECT COUNT(*) c FROM orders") ?></b>Orders</div>
</div>

<h2>Vendors</h2>
<table>
  <tr><th>Name</th><th>Shop</th><th>Email</th><th>Status</th><th>Action</th></tr>
  <?php while ($v = $vendors->fetch_assoc()): ?>
  <tr>
    <td><?= e($v['name']) ?></td><td><?= e($v['shop_name']) ?></td><td><?= e($v['email']) ?></td>
    <td><?= e($v['status']) ?></td>
    <td>
      <?php if ($v['status'] === 'pending'): ?><a class="btn green" href="?approve=<?= $v['id'] ?>">Approve</a><?php endif; ?>
      <a class="btn red" href="?remove_vendor=<?= $v['id'] ?>" onclick="return confirm('Remove vendor and all their products?')">Remove</a>
    </td>
  </tr>
  <?php endwhile; ?>
</table>

<h2 style="margin-top:28px">All Products</h2>
<table>
  <tr><th>Name</th><th>Shop</th><th>Price</th><th>Stock</th><th>Action</th></tr>
  <?php while ($p = $products->fetch_assoc()): ?>
  <tr>
    <td><?= e($p['name']) ?></td><td><?= e($p['shop_name']) ?></td>
    <td><?= taka($p['sale_price'] ?: $p['price']) ?></td><td><?= $p['stock'] ?></td>
    <td><a href="?delete_product=<?= $p['id'] ?>" onclick="return confirm('Delete product?')">Delete</a></td>
  </tr>
  <?php endwhile; ?>
</table>

<h2 style="margin-top:28px">All Orders</h2>
<table>
  <tr><th>Order #</th><th>Customer</th><th>Phone</th><th>Total</th><th>Date</th></tr>
  <?php while ($o = $orders->fetch_assoc()): ?>
  <tr>
    <td>#<?= $o['id'] ?></td><td><?= e($o['cname']) ?></td><td><?= e($o['phone']) ?></td>
    <td><?= taka($o['total']) ?></td><td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
  </tr>
  <?php endwhile; ?>
</table>
<?php include '../includes/footer.php'; ?>
