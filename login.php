<?php
require_once 'config.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param('s', $_POST['email']);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();

    if (!$u || !password_verify($_POST['password'], $u['password'])) {
        $error = 'Wrong email or password.';
    } elseif ($u['status'] !== 'approved') {
        $error = 'Your vendor account is waiting for admin approval.';
    } else {
        $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'role' => $u['role']];
        if ($u['role'] === 'admin')       header('Location: admin/dashboard.php');
        elseif ($u['role'] === 'vendor')  header('Location: vendor/dashboard.php');
        else                              header('Location: index.php');
        exit;
    }
}
include 'includes/header.php';
?>
<form class="box" method="post">
  <h2>Login</h2>
  <?php if (isset($_GET['registered'])): ?>
    <div class="alert success">
      Account created!
      <?= $_GET['registered'] === 'vendor' ? 'Please wait for admin approval before logging in.' : 'You can log in now.' ?>
    </div>
  <?php endif; ?>
    <?php if (isset($_GET['approval']) && $_GET['approval'] === 'pending'): ?>
      <div class="alert error">Your vendor account is waiting for super-admin approval.</div>
    <?php endif; ?>
  <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
  <label>Email</label><input type="email" name="email" required>
  <label>Password</label><input type="password" name="password" required>
  <br><button class="btn">Login</button>
  <p class="muted">No account? <a href="register.php">Register here</a></p>
</form>
<?php include 'includes/footer.php'; ?>
