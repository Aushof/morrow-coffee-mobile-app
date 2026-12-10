
<?php
session_start();

// Kosongkan seluruh data session admin
$_SESSION = [];

// Hapus session dari browser
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Hapus session di server
session_destroy();

// Kembali ke halaman login
header('Location: login.php');
exit;
