<?php
require_once '../config.php';
require_role('vendor');
$vid = $_SESSION['user']['id'];

$products = $conn->query("SELECT COUNT(*) c FROM products WHERE vendor_id = $vid")->fetch_assoc()['c'];
$orders   = $conn->query("SELECT COUNT(*) c FROM order_items WHERE vendor_id = $vid")->fetch_assoc()['c'];
$sales    = $conn->query("SELECT COALESCE(SUM(price*quantity),0) s FROM order_items WHERE vendor_id = $vid")->fetch_assoc()['s'];

include '../includes/header.php';
?>
<h1>Vendor Dashboard</h1>
<div class="stats">
  <div class="stat"><b><?= $products ?></b>Products</div>
  <div class="stat"><b><?= $orders ?></b>Orders received</div>
  <div class="stat"><b><?= taka($sales) ?></b>Total sales</div>
</div>
<a class="btn" href="product_form.php">+ Add Product</a>
<a class="btn gray" href="my_products.php">My Products</a>
<a class="btn green" href="orders.php">Orders</a>
<?php include '../includes/footer.php'; ?>
