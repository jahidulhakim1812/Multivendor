<?php
session_start();

define('BASE', '/e-commerce');   // folder name inside htdocs

$conn = new mysqli('localhost', 'root', '', 'multivendor_shop');
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

$additionalCategories = [
    'Beauty & Personal Care',
    'Sports & Outdoors',
    'Toys & Games',
    'Health & Wellness',
    'Jewelry & Accessories',
    'Automotive',
    'Pet Supplies',
    'Office & Stationery'
];
$existingCategoriesResult = $conn->query("SELECT name FROM categories");
$existingCategories = [];
while ($category = $existingCategoriesResult->fetch_assoc()) {
    $existingCategories[$category['name']] = true;
}
$categoryInsert = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
foreach ($additionalCategories as $categoryName) {
    if (!isset($existingCategories[$categoryName])) {
        $categoryInsert->bind_param('s', $categoryName);
        $categoryInsert->execute();
    }
}

// Add optional homepage merchandising fields to existing installations.
$productColumns = [
    'is_featured' => "ALTER TABLE products ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0",
    'is_flash_sale' => "ALTER TABLE products ADD COLUMN is_flash_sale TINYINT(1) NOT NULL DEFAULT 0",
    'sale_price' => "ALTER TABLE products ADD COLUMN sale_price DECIMAL(10,2) DEFAULT NULL"
];
foreach ($productColumns as $column => $alterSql) {
    $result = $conn->query("SHOW COLUMNS FROM products LIKE '$column'");
    if ($result && $result->num_rows === 0) {
        $conn->query($alterSql);
    }
}

// Escape output (prevents XSS)
function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function taka($amount) {
    return '৳' . number_format((float)$amount, 2);
}

function is_logged_in() {
    return isset($_SESSION['user']);
}

// Allow only one role onto a page
function require_role($role) {
    if (!is_logged_in() || $_SESSION['user']['role'] !== $role) {
        header('Location: ' . BASE . '/login.php');
        exit;
    }

    // Pending vendors cannot keep using protected vendor pages after approval changes.
    if ($role === 'vendor') {
        global $conn;
        $id = (int)$_SESSION['user']['id'];
        $stmt = $conn->prepare("SELECT status FROM users WHERE id = ? AND role = 'vendor'");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $vendor = $stmt->get_result()->fetch_assoc();
        if (!$vendor || $vendor['status'] !== 'approved') {
            unset($_SESSION['user']);
            header('Location: ' . BASE . '/login.php?approval=pending');
            exit;
        }
    }
}

// Handle image upload, returns file name or null
function upload_image($field) {
    if (empty($_FILES[$field]['name'])) return null;
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) return null;
    $newName = uniqid('p_') . '.' . $ext;
    move_uploaded_file($_FILES[$field]['tmp_name'], __DIR__ . '/uploads/' . $newName);
    return $newName;
}
