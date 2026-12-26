<?php
// Connect to the blog's own database user (blog_db only).
function blog_db() {
    $retries = 30;
    while ($retries-- > 0) {
        $c = @mysqli_connect('db', 'blog_user', 'blog_pass_4e88', 'blog_db');
        if ($c) return $c;
        sleep(1); // wait for the database container on first boot
    }
    die('Blog database unavailable.');
}
?>
