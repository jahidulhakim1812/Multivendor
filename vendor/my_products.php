<?php
require_once '../config.php';
require_role('vendor');
$vid = $_SESSION['user']['id'];

if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ? AND vendor_id = ?");
    $stmt->bind_param('ii', $did, $vid); $stmt->execute();
    header('Location: my_products.php'); exit;
}
$stmt = $conn->prepare("SELECT p.*, c.name AS cat FROM products p JOIN categories c ON c.id = p.category_id WHERE vendor_id = ? ORDER BY p.id DESC");
$stmt->bind_param('i', $vid); $stmt->execute();
$rows = $stmt->get_result();
include '../includes/header.php';
?>
<h1>My Products</h1>
<p><a class="btn" href="product_form.php">+ Add Product</a></p>
<table>
  <tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr>
  <?php while ($r = $rows->fetch_assoc()): ?>
  <tr>
    <td><?php if ($r['image']): ?><img src="../uploads/<?= e($r['image']) ?>" width="50"><?php endif; ?></td>
    <td><?= e($r['name']) ?></td>
    <td><?= e($r['cat']) ?></td>
    <td><?= taka($r['sale_price'] ?: $r['price']) ?></td>
    <td><?= $r['stock'] ?></td>
    <td>
      <a href="product_form.php?id=<?= $r['id'] ?>">Edit</a> |
      <a href="my_products.php?delete=<?= $r['id'] ?>" onclick="return confirm('Delete this product?')">Delete</a>
    </td>
  </tr>
  <?php endwhile; ?>
</table>
<?php include '../includes/footer.php'; ?>
