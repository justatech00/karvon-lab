<?php require 'db.php'; $c = portal_db();
$error = ''; $user = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = isset($_POST['username']) ? $_POST['username'] : '';
    $p = isset($_POST['password']) ? $_POST['password'] : '';
    // VULN (SQL Injection - auth bypass): inputs are concatenated straight
    // into the query. e.g.  username:  ' OR '1'='1' -- -
    $sql = "SELECT username, full_name, company FROM customers
            WHERE username = '$u' AND password = '$p' LIMIT 1";
    $res = @mysqli_query($c, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
        $user = mysqli_fetch_assoc($res);
    } else {
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Customer Portal — Karvon Logistics</title>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<header><div class="brand">KARVON<span>·</span>PORTAL</div></header>

<?php if ($user): ?>
  <div class="dash">
    <h2>Welcome, <?php echo htmlspecialchars($user['full_name']); ?></h2>
    <p>Signed in as <b><?php echo htmlspecialchars($user['username']); ?></b> — <?php echo htmlspecialchars($user['company']); ?></p>
    <div class="card">
      <h3>Account notices</h3>
      <?php
      // Shown to any authenticated customer.
      $notes = mysqli_query($c, "SELECT note FROM portal_notes ORDER BY id");
      while ($n = mysqli_fetch_assoc($notes)) {
          echo '<p>' . htmlspecialchars($n['note']) . '</p>';
      }
      ?>
    </div>
    <div class="card">
      <h3>Your recent shipments</h3>
      <table>
        <tr><th>Reference</th><th>Route</th><th>Status</th></tr>
        <tr><td>KRV-2041</td><td>Tashkent → Almaty</td><td>In transit</td></tr>
        <tr><td>KRV-2038</td><td>Samarkand → Bishkek</td><td>Delivered</td></tr>
      </table>
    </div>
    <p style="margin-top:18px"><a class="logout" href="/">Log out</a></p>
  </div>
<?php else: ?>
  <div class="box">
    <h2>Customer login</h2>
    <p class="sub">Access your Karvon shipments and invoices.</p>
    <?php if ($error): ?><div class="err"><?php echo $error; ?></div><?php endif; ?>
    <form method="post" action="/">
      <label>Username</label>
      <input name="username" autocomplete="off">
      <label>Password</label>
      <input name="password" type="password" autocomplete="off">
      <button>Sign in</button>
    </form>
  </div>
<?php endif; ?>
</body>
</html>
