<?php
require_once 'config.php';
require_role('customer');
if (empty($_SESSION['cart'])) { header('Location: cart.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    if ($name === '' || $phone === '' || $address === '') {
        $error = 'Please fill in all fields.';
    } else {
        // Load cart products & calculate total
        $items = []; $total = 0;
        foreach ($_SESSION['cart'] as $pid => $qty) {
            $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->bind_param('i', $pid); $stmt->execute();
            $p = $stmt->get_result()->fetch_assoc();
            if (!$p || $p['stock'] < $qty) { $error = 'Not enough stock for: ' . ($p['name'] ?? 'a product'); break; }
            $orderPrice = $p['is_flash_sale'] && $p['sale_price'] ? $p['sale_price'] : $p['price'];
            $items[] = [$p, $qty, $orderPrice]; $total += $orderPrice * $qty;
        }

        if (!$error) {
            $uid = $_SESSION['user']['id'];
            $stmt = $conn->prepare("INSERT INTO orders (customer_id, full_name, phone, address, total) VALUES (?,?,?,?,?)");
            $stmt->bind_param('isssd', $uid, $name, $phone, $address, $total);
            $stmt->execute();
            $orderId = $conn->insert_id;

            foreach ($items as [$p, $qty, $orderPrice]) {
                $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, vendor_id, quantity, price) VALUES (?,?,?,?,?)");
                $stmt->bind_param('iiiid', $orderId, $p['id'], $p['vendor_id'], $qty, $orderPrice);
                $stmt->execute();
                $stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $stmt->bind_param('ii', $qty, $p['id']);
                $stmt->execute();
            }
            $_SESSION['cart'] = [];
            header('Location: my_orders.php?placed=1'); exit;
        }
    }
}
include 'includes/header.php';
?>
<form class="box" method="post">
  <h2>Checkout (Cash on Delivery)</h2>
  <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
  <label>Full Name</label><input name="full_name" value="<?= e($_SESSION['user']['name']) ?>" required>
  <label>Phone</label><input name="phone" required>
  <label>Delivery Address</label><textarea name="address" rows="3" required></textarea>
  <br><button class="btn green">Place Order</button>
</form>
<?php include 'includes/footer.php'; ?>
