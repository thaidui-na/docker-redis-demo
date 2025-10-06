<?php
session_start();

require_once 'models/RedisService.php';

// Xoá session trong Redis (server)
if (isset($_SESSION['username'])) {
    try {
        $redis = new RedisService();
        $key = "session:" . $_SESSION['username'];  // đảm bảo cùng định dạng khi login
        $redis->del($key);
    } catch (Exception $e) {
        error_log("Redis logout error: " . $e->getMessage());
    }
}

// Xoá session PHP
session_unset();
session_destroy();

// Xoá localStorage (client-side)
echo "<script>
    localStorage.removeItem('username');
    localStorage.removeItem('login_time');
    window.location.href = 'login.php';
</script>";
exit;
?>
