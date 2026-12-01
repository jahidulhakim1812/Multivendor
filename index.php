<?php
require_once 'config.php';

$search = trim($_GET['q'] ?? '');
$cat = (int)($_GET['cat'] ?? 0);
$showAllCategories = ($_GET['categories'] ?? '') === 'all';

$sql = "SELECT p.*, u.shop_name FROM products p
        JOIN users u ON u.id = p.vendor_id
        WHERE u.status = 'approved'";
$params = []; $types = '';
if ($search !== '') { $sql .= " AND p.name LIKE ?"; $params[] = "%$search%"; $types .= 's'; }
if ($cat > 0)       { $sql .= " AND p.category_id = ?"; $params[] = $cat; $types .= 'i'; }
$sql .= " ORDER BY p.id DESC";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$products = $stmt->get_result();
$catsResult = $conn->query("SELECT * FROM categories ORDER BY name");
$cats = [];
while ($c = $catsResult->fetch_assoc()) {
  $cats[] = $c;
}
$visibleCategories = $showAllCategories ? $cats : array_slice($cats, 0, 6);

$productCount = (int)$conn->query(
  "SELECT COUNT(*) AS total FROM products p
   JOIN users u ON u.id = p.vendor_id
   WHERE u.status = 'approved' AND p.stock > 0"
)->fetch_assoc()['total'];

$featuredProducts = [];
$featuredResult = $conn->query(
  "SELECT p.*, u.shop_name FROM products p
   JOIN users u ON u.id = p.vendor_id
   WHERE u.status = 'approved' AND p.stock > 0 AND p.is_featured = 1
   ORDER BY p.id DESC LIMIT 8"
);
while ($row = $featuredResult->fetch_assoc()) $featuredProducts[] = $row;

$flashProducts = [];
$flashResult = $conn->query(
  "SELECT p.*, u.shop_name FROM products p
   JOIN users u ON u.id = p.vendor_id
   WHERE u.status = 'approved' AND p.stock > 0
     AND p.is_flash_sale = 1 AND p.sale_price IS NOT NULL
   ORDER BY p.id DESC LIMIT 8"
);
while ($row = $flashResult->fetch_assoc()) $flashProducts[] = $row;

$popularProducts = [];
$popularResult = $conn->query(
  "SELECT p.*, u.shop_name, COALESCE(SUM(oi.quantity), 0) AS units_sold
   FROM products p
   JOIN users u ON u.id = p.vendor_id
   LEFT JOIN order_items oi ON oi.product_id = p.id
   WHERE u.status = 'approved' AND p.stock > 0
   GROUP BY p.id
   ORDER BY units_sold DESC, p.id DESC LIMIT 8"
);
while ($row = $popularResult->fetch_assoc()) $popularProducts[] = $row;

function renderProductCard($p) {
  $image = $p['image'] ? BASE . '/uploads/' . rawurlencode($p['image']) : '';
  $displayPrice = $p['is_flash_sale'] && $p['sale_price'] ? $p['sale_price'] : $p['price'];
  ?>
  <article class="card product-card">
    <a class="product-image" href="<?= BASE ?>/product.php?id=<?= (int)$p['id'] ?>">
      <?php if ($image): ?>
        <img src="<?= e($image) ?>" alt="<?= e($p['name']) ?>">
      <?php else: ?>
        <span class="placeholder-mark">M</span>
      <?php endif; ?>
      <?php if ((int)$p['stock'] < 1): ?>
        <span class="stock-label">Out of stock</span>
      <?php elseif ($p['is_flash_sale'] && $p['sale_price']): ?>
        <span class="sale-label">Sale</span>
      <?php endif; ?>
      <span class="product-arrow" aria-hidden="true">↗</span>
    </a>
    <div class="product-info">
      <div class="muted">Sold by <?= e($p['shop_name']) ?></div>
      <h3><a href="<?= BASE ?>/product.php?id=<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a></h3>
      <div class="product-footer">
        <div>
          <?php if ($p['is_flash_sale'] && $p['sale_price']): ?>
            <del class="old-price"><?= taka($p['price']) ?></del>
          <?php endif; ?>
          <div class="price"><?= taka($displayPrice) ?></div>
        </div>
        <?php if ((int)$p['stock'] > 0): ?>
          <form method="post" action="<?= BASE ?>/cart.php">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
            <button class="cart-button" type="submit" aria-label="Add <?= e($p['name']) ?> to cart">+</button>
          </form>
        <?php else: ?>
          <span class="stock-unavailable">Unavailable</span>
        <?php endif; ?>
      </div>
    </div>
  </article>
  <?php
}

function renderDemoProductCard($product) {
  ?>
  <article class="card product-card demo-card">
    <div class="product-image">
      <span class="placeholder-mark"><?= e(strtoupper(substr($product['name'], 0, 1))) ?></span>
      <span class="demo-label">Demo</span>
    </div>
    <div class="product-info">
      <div class="muted"><?= e($product['category']) ?> · Sample product</div>
      <h3><?= e($product['name']) ?></h3>
      <div class="product-footer">
        <div>
          <?php if (!empty($product['sale_price'])): ?>
            <del class="old-price"><?= taka($product['price']) ?></del>
            <div class="price"><?= taka($product['sale_price']) ?></div>
          <?php else: ?>
            <div class="price"><?= taka($product['price']) ?></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </article>
  <?php
}

$demoFlashProducts = [
  ['name' => 'Wireless Earbuds', 'category' => 'Electronics', 'price' => 3490, 'sale_price' => 2490],
  ['name' => 'Everyday Tote Bag', 'category' => 'Fashion', 'price' => 1450, 'sale_price' => 990],
  ['name' => 'Modern Desk Lamp', 'category' => 'Home & Living', 'price' => 2200, 'sale_price' => 1750]
];
$demoFeaturedProducts = [
  ['name' => 'Stoneware Coffee Mug', 'category' => 'Home & Living', 'price' => 780],
  ['name' => 'Classic Cotton Shirt', 'category' => 'Fashion', 'price' => 1850],
  ['name' => 'Daily Notes Journal', 'category' => 'Books', 'price' => 520]
];
$demoPopularProducts = [
  ['name' => 'Bluetooth Speaker', 'category' => 'Electronics', 'price' => 2890],
  ['name' => 'Organic Green Tea', 'category' => 'Food', 'price' => 650],
  ['name' => 'Canvas Backpack', 'category' => 'Fashion', 'price' => 2350]
];
$demoLatestProducts = [
  ['name' => 'Minimalist Wall Clock', 'category' => 'Home & Living', 'price' => 1650],
  ['name' => 'Wireless Mouse', 'category' => 'Electronics', 'price' => 1250],
  ['name' => 'Sketchbook Set', 'category' => 'Books', 'price' => 890],
  ['name' => 'Everyday Water Bottle', 'category' => 'Sports & Outdoors', 'price' => 720]
];

include 'includes/header.php';
?>
<main class="home-page">
  <section class="hero">
    <div class="hero-copy">
      <span class="eyebrow">Discover something new</span>
      <h1>Shop smarter.<br><span>Live better.</span></h1>
      <p>Explore curated products from trusted independent sellers, all in one place.</p>
      <form class="hero-search" method="get">
        <label class="sr-only" for="hero-search">Search products</label>
        <input id="hero-search" type="text" name="q" placeholder="What are you looking for?" value="<?= e($search) ?>">
        <button type="submit" aria-label="Search">
          <span>Search</span>
          <b aria-hidden="true">→</b>
        </button>
      </form>
    </div>
    <div class="hero-art" aria-hidden="true">
      <div class="hero-orbit orbit-one"></div>
      <div class="hero-orbit orbit-two"></div>
      <div class="hero-badge">
        <span>Fresh picks</span>
        <strong><?= $productCount ?>+</strong>
        <small>products to explore</small>
      </div>
      <div class="hero-bag">M</div>
    </div>
  </section>

  <section class="category-section" id="category-section" aria-labelledby="category-title">
    <div class="section-heading">
      <div>
        <span class="eyebrow">Browse collections</span>
        <h2 id="category-title">Shop by category</h2>
      </div>
      <a class="text-link" href="<?= BASE ?>/index.php<?= $showAllCategories ? '' : '?categories=all' ?>">
        <?= $showAllCategories ? 'Show fewer' : 'View all categories' ?> <span>→</span>
      </a>
    </div>
    <div class="category-grid">
      <?php foreach ($visibleCategories as $index => $c): ?>
        <a class="category-card category-<?= ($index % 5) + 1 ?> <?= $index < 2 ? 'category-featured' : 'category-small' ?>" href="<?= BASE ?>/index.php?cat=<?= (int)$c['id'] ?>">
          <span class="category-icon" aria-hidden="true">
            <?= ['Electronics' => '▣', 'Fashion' => '◆', 'Food' => '●', 'Home & Living' => '⌂', 'Books' => '≡'][$c['name']] ?? '◇' ?>
          </span>
          <span><?= e($c['name']) ?></span>
          <b aria-hidden="true">→</b>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if ($search === '' && $cat === 0): ?>
  <section class="products-section sale-section" id="flash-sale" aria-labelledby="flash-title">
    <div class="section-heading">
      <div>
        <span class="eyebrow">Limited-time deals</span>
        <h2 id="flash-title">Flash sale</h2>
      </div>
    </div>
    <div class="grid product-grid">
      <?php if ($flashProducts): ?>
        <?php foreach ($flashProducts as $p) renderProductCard($p); ?>
      <?php else: ?>
        <?php foreach ($demoFlashProducts as $p) renderDemoProductCard($p); ?>
      <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($search === '' && $cat === 0): ?>
  <section class="products-section" id="favourites" aria-labelledby="featured-title">
    <div class="section-heading">
      <div>
        <span class="eyebrow">Customer favourites</span>
        <h2 id="featured-title">Favourite products</h2>
      </div>
    </div>
    <div class="grid product-grid">
      <?php if ($featuredProducts): ?>
        <?php foreach ($featuredProducts as $p) renderProductCard($p); ?>
      <?php else: ?>
        <?php foreach ($demoFeaturedProducts as $p) renderDemoProductCard($p); ?>
      <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($search === '' && $cat === 0): ?>
  <section class="products-section" id="popular" aria-labelledby="popular-title">
    <div class="section-heading">
      <div>
        <span class="eyebrow">Trending now</span>
        <h2 id="popular-title">Popular products</h2>
      </div>
    </div>
    <div class="grid product-grid">
      <?php if ($popularProducts): ?>
        <?php foreach ($popularProducts as $p) renderProductCard($p); ?>
      <?php else: ?>
        <?php foreach ($demoPopularProducts as $p) renderDemoProductCard($p); ?>
      <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="products-section" id="latest-products" aria-labelledby="products-title">
    <div class="section-heading">
      <div>
        <span class="eyebrow"><?= $search !== '' ? 'Search results' : ($cat > 0 ? 'Category selection' : 'Just for you') ?></span>
        <h2 id="products-title"><?= $search !== '' ? 'Results for "' . e($search) . '"' : 'Latest products' ?></h2>
      </div>
    </div>

    <form class="filters" method="get" aria-label="Filter products">
      <?php if ($search !== ''): ?>
        <input type="hidden" name="q" value="<?= e($search) ?>">
      <?php endif; ?>
      <label for="category-filter" class="sr-only">Category</label>
      <select id="category-filter" name="cat">
        <option value="0">All categories</option>
        <?php foreach ($cats as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if ($search === ''): ?>
        <label for="search-filter" class="sr-only">Search products</label>
        <input id="search-filter" type="text" name="q" placeholder="Search products...">
      <?php endif; ?>
      <button class="btn filter-btn" type="submit">Apply</button>
    </form>

    <div class="grid product-grid">
    <?php if ($products->num_rows > 0): ?>
    <?php while ($p = $products->fetch_assoc()): ?>
      <?php renderProductCard($p); ?>
    <?php endwhile; ?>
    <?php elseif ($search === '' && $cat === 0): ?>
      <?php foreach ($demoLatestProducts as $p) renderDemoProductCard($p); ?>
    <?php else: ?>
      <div class="empty-state">
        <span>M</span>
        <h3>No products found</h3>
        <p>Try a different search or category.</p>
        <a class="btn" href="<?= BASE ?>/index.php">Browse all products</a>
      </div>
    <?php endif; ?>
    </div>
  </section>
</main>
<?php include 'includes/footer.php'; ?>
