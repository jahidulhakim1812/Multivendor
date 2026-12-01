<?php
require_once '../config.php';
require_role('vendor');
$vid = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = in_array($_POST['status'], ['Pending', 'Shipped', 'Delivered']) ? $_POST['status'] : 'Pending';
    $itemId = (int)$_POST['item_id'];
    $stmt = $conn->prepare("UPDATE order_items SET status = ? WHERE id = ? AND vendor_id = ?");
    $stmt->bind_param('sii', $status, $itemId, $vid); $stmt->execute();
    header('Location: orders.php'); exit;
}
$stmt = $conn->prepare("SELECT oi.*, p.name, o.full_name, o.phone, o.address, o.created_at
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    JOIN orders o ON o.id = oi.order_id
    WHERE oi.vendor_id = ? ORDER BY oi.id DESC");
$stmt->bind_param('i', $vid); $stmt->execute();
$rows = $stmt->get_result();
include '../includes/header.php';
?>
<h1>Orders For My Products</h1>
<table>
  <tr><th>Order #</th><th>Product</th><th>Qty</th><th>Total</th><th>Customer</th><th>Status</th></tr>
  <?php while ($r = $rows->fetch_assoc()): ?>
  <tr>
    <td>#<?= $r['order_id'] ?><br><span class="muted"><?= date('d M Y', strtotime($r['created_at'])) ?></span></td>
    <td><?= e($r['name']) ?></td>
    <td><?= $r['quantity'] ?></td>
    <td>$<?= number_format($r['price'] * $r['quantity'], 2) ?></td>
    <td><?= e($r['full_name']) ?><br><span class="muted"><?= e($r['phone']) ?><br><?= e($r['address']) ?></span></td>
    <td>
      <form method="post" style="display:flex;gap:6px">
        <input type="hidden" name="item_id" value="<?= $r['id'] ?>">
        <select name="status">
          <?php foreach (['Pending', 'Shipped', 'Delivered'] as $s): ?>
            <option <?= $r['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn gray">Save</button>
      </form>
    </td>
  </tr>
  <?php endwhile; ?>
</table>
<?php include '../includes/footer.php'; ?>
