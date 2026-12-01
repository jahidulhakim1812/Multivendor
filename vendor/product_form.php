<?php
// One page for both ADD and EDIT product
require_once '../config.php';
require_role('vendor');
$vid = $_SESSION['user']['id'];
$id = (int)($_GET['id'] ?? 0);
$p = ['name' => '', 'description' => '', 'price' => '', 'sale_price' => '', 'is_featured' => 0, 'is_flash_sale' => 0, 'stock' => '', 'category_id' => 0, 'image' => ''];

if ($id) {   // editing: make sure the product belongs to this vendor
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND vendor_id = ?");
    $stmt->bind_param('ii', $id, $vid); $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();
    if (!$p) die('Product not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']); $desc = trim($_POST['description']);
    $price = (float)$_POST['price']; $stock = (int)$_POST['stock']; $cat = (int)$_POST['category_id'];
    $salePrice = trim($_POST['sale_price']) === '' ? null : (float)$_POST['sale_price'];
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $isFlashSale = isset($_POST['is_flash_sale']) ? 1 : 0;
    $img = upload_image('image');

    if ($name === '' || $price <= 0 || $cat <= 0) {
        $error = 'Name, category and a valid price are required.';
    } elseif ($salePrice !== null && $salePrice <= 0) {
        $error = 'Flash sale price must be greater than zero.';
    } elseif ($salePrice !== null && $salePrice >= $price) {
        $error = 'Flash sale price must be lower than the regular price.';
    } elseif ($id) {
        $img = $img ?: $p['image'];
        $stmt = $conn->prepare("UPDATE products SET name=?, description=?, price=?, sale_price=?, stock=?, category_id=?, image=?, is_featured=?, is_flash_sale=? WHERE id=? AND vendor_id=?");
        $stmt->bind_param('ssddisiiiii', $name, $desc, $price, $salePrice, $stock, $cat, $img, $isFeatured, $isFlashSale, $id, $vid);
        $stmt->execute();
        header('Location: my_products.php'); exit;
    } else {
        $stmt = $conn->prepare("INSERT INTO products (vendor_id, category_id, name, description, price, sale_price, stock, image, is_featured, is_flash_sale) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('iissddisii', $vid, $cat, $name, $desc, $price, $salePrice, $stock, $img, $isFeatured, $isFlashSale);
        $stmt->execute();
        header('Location: my_products.php'); exit;
    }
}
$cats = $conn->query("SELECT * FROM categories");
include '../includes/header.php';
?>
<form class="box" method="post" enctype="multipart/form-data">
  <h2><?= $id ? 'Edit' : 'Add' ?> Product</h2>
  <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
  <label>Product Name</label><input name="name" value="<?= e($p['name']) ?>" required>
  <label>Category</label>
  <select name="category_id" required>
    <option value="">-- choose --</option>
    <?php while ($c = $cats->fetch_assoc()): ?>
      <option value="<?= $c['id'] ?>" <?= $p['category_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
    <?php endwhile; ?>
  </select>
  <label>Description</label><textarea name="description" rows="4"><?= e($p['description']) ?></textarea>
  <label>Regular Price (Taka)</label><input type="number" step="0.01" min="1" name="price" value="<?= e($p['price']) ?>" required>
  <label>Flash Sale Price (optional)</label><input type="number" step="0.01" min="1" name="sale_price" value="<?= e($p['sale_price']) ?>">
  <label><input type="checkbox" name="is_featured" <?= $p['is_featured'] ? 'checked' : '' ?> style="width:auto"> Mark as favourite product</label>
  <label><input type="checkbox" name="is_flash_sale" <?= $p['is_flash_sale'] ? 'checked' : '' ?> style="width:auto"> Add to flash sale</label>
  <label>Stock</label><input type="number" name="stock" value="<?= e($p['stock']) ?>" required>
  <label>Image <?= $id ? '(leave empty to keep current)' : '' ?></label><input type="file" name="image" accept="image/*">
  <br><button class="btn green">Save Product</button>
</form>
<?php include '../includes/footer.php'; ?>
