<?php
require_once 'config.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    $pass  = $_POST['password'];
    $role  = $_POST['role'] === 'vendor' ? 'vendor' : 'customer';   // admin cannot be chosen here
    $shop  = trim($_POST['shop_name'] ?? '');

    if ($name === '' || $email === '' || strlen($pass) < 6) {
        $error = 'Fill all fields. Password must be at least 6 characters.';
    } elseif ($role === 'vendor' && $shop === '') {
        $error = 'Vendors must enter a shop name.';
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'This email is already registered.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $status = $role === 'vendor' ? 'pending' : 'approved';   // vendors need admin approval
            $stmt = $conn->prepare("INSERT INTO users (name,email,password,role,shop_name,status) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param('ssssss', $name, $email, $hash, $role, $shop, $status);
            $stmt->execute();
            header('Location: login.php?registered=' . $role);
            exit;
        }
    }
}
include 'includes/header.php';
?>
<form class="box" method="post">
  <h2>Create Account</h2>
  <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
  <label>Full Name</label><input name="name" required>
  <label>Email</label><input type="email" name="email" required>
  <label>Password</label><input type="password" name="password" required>
  <label>Register as</label>
  <select name="role" id="role" onchange="document.getElementById('shopBox').style.display = this.value=='vendor' ? 'block':'none'">
    <option value="customer">Customer</option>
    <option value="vendor">Vendor (seller)</option>
  </select>
  <div id="shopBox" style="display:none">
    <label>Shop Name</label><input name="shop_name">
  </div>
  <br><button class="btn">Register</button>
</form>
<?php include 'includes/footer.php'; ?>
