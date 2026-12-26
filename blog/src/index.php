<?php require 'db.php'; $c = blog_db();

// Session cookies intentionally readable by JavaScript (NOT HttpOnly), so the
// blog's XSS can steal them via document.cookie. Two separate cookies so each
// XSS has its own flag:
//   session  -> captured by the Stored XSS in comments
//   tracker  -> captured by the Reflected XSS in search
// setrawcookie (not setcookie) so the { } in the flag are not URL-encoded.
setrawcookie('session', 'KARVON{stored_xss_c00kie_st34l}',   ['path' => '/', 'httponly' => false, 'samesite' => 'Lax']);
setrawcookie('tracker', 'KARVON{reflected_xss_c00kie_st34l}', ['path' => '/', 'httponly' => false, 'samesite' => 'Lax']);

// Handle a new comment (stored).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['body'])) {
    $author = isset($_POST['author']) && $_POST['author'] !== '' ? $_POST['author'] : 'Anonymous';
    $body   = $_POST['body'];
    // VULN (Stored XSS): comment is stored verbatim and later rendered raw.
    $a = mysqli_real_escape_string($c, $author);
    $b = mysqli_real_escape_string($c, $body);
    mysqli_query($c, "INSERT INTO comments (author, body) VALUES ('$a', '$b')");
    header('Location: /');
    exit;
}

// Search term, reflected back onto the page.
$q = isset($_GET['q']) ? $_GET['q'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Karvon Logistics — Blog</title>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<header>
  <nav>
    <div class="brand">KARVON·BLOG</div>
    <form method="get" action="/">
      <input name="q" placeholder="Search articles..." value="">
      <button>Search</button>
    </form>
  </nav>
</header>

<div class="wrap">
<?php if ($q !== ''): ?>
  <!-- VULN (Reflected XSS): the raw search term is echoed with no encoding. -->
  <p class="note">Search results for: <?php echo $q; ?> — no articles matched.</p>
<?php endif; ?>

  <div class="post">
    <h2>New Almaty corridor now live</h2>
    <div class="meta">By Karvon Team · November 2024</div>
    <p>We've opened a direct road-freight corridor from Tashkent to Almaty, cutting average transit time to under 48 hours. Containers are tracked end to end on <a href="http://track.karvon.local/">track.karvon.local</a>.</p>
  </div>

  <div class="post">
    <h2>Customs brokerage: what shippers should know</h2>
    <div class="meta">By Karvon Team · October 2024</div>
    <p>Bonded clearance keeps your cargo moving. Our brokers handle documentation across the Central Asian corridors so your shipment doesn't sit at the border.</p>
  </div>

  <div class="comments">
    <h3>Reader comments</h3>
    <?php
    $res = mysqli_query($c, "SELECT author, body, created_at FROM comments ORDER BY id DESC");
    while ($row = mysqli_fetch_assoc($res)):
    ?>
      <div class="comment">
        <!-- VULN (Stored XSS): author and body are printed without encoding. -->
        <b><?php echo $row['author']; ?></b>
        <span class="t"><?php echo $row['created_at']; ?></span>
        <div><?php echo $row['body']; ?></div>
      </div>
    <?php endwhile; ?>

    <form class="add" method="post" action="/">
      <input name="author" placeholder="Your name">
      <textarea name="body" rows="3" placeholder="Leave a comment..." required></textarea>
      <button>Post comment</button>
    </form>
  </div>
</div>
</body>
</html>
