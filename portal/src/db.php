<?php
function portal_db() {
    $retries = 30;
    while ($retries-- > 0) {
        $c = @mysqli_connect('db', 'portal_user', 'portal_pass_7f3a', 'portal_db');
        if ($c) return $c;
        sleep(1);
    }
    die('Portal database unavailable.');
}
?>
