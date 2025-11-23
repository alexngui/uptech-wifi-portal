<?php
// makehash.php — place in C:\xampp\htdocs\billing_system\ and open http://localhost/billing_system/makehash.php
$password = 'admin@25';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "<p>Plain: <b>$password</b></p>";
echo "<p>Hash: <pre>$hash</pre></p>";
// for convenience, also print SQL you can copy/paste:
echo "<p>SQL (run in phpMyAdmin):</p>";
echo "<pre>UPDATE users SET password_hash = '{$hash}' WHERE username = 'admin';</pre>";
?>
