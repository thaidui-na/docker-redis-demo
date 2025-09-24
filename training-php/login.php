<?php
// Hiển thị lỗi để debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session
session_start();

// CSRF helper (đảm bảo file này tồn tại: training-php/models/Csrf.php)
require_once __DIR__ . '/models/Csrf.php';

// Đảm bảo các file tồn tại trong training-php/models/
require_once __DIR__ . '/models/UserModel.php';
require_once __DIR__ . '/models/RedisService.php';

$userModel = new UserModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    // ✅ Kiểm tra CSRF token
    if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Gọi hàm auth trong UserModel
    $user = $userModel->auth($username, $password);

    if ($user) {
        // Login thành công
        $_SESSION['id'] = $user[0]['id'] ?? null;
        $_SESSION['username'] = $username;                // <-- quan trọng để logout xóa Redis đúng key
        $_SESSION['message'] = 'Login successful';

        // ✅ Lưu vào Redis
        try {
            $redis = new RedisService();
            $redis->setJson("session:" . $username, [
                'id'       => $user[0]['id'] ?? null,
                'username' => $username,
                'login_at' => time(),
                'ip'       => $_SERVER['REMOTE_ADDR'] ?? ''
            ], 3600); // TTL 1h
        } catch (Throwable $e) {
            // Ghi log lỗi Redis nhưng không chặn login
            error_log("Redis error: " . $e->getMessage());
        }

        // ✅ Lưu vào Local Storage (trên trình duyệt) và redirect
        echo "<script>
            localStorage.setItem('username', " . json_encode($username) . ");
            localStorage.setItem('login_time', '" . time() . "');
            window.location.href = 'list_users.php';
        </script>";
        exit;

    } else {
        // Login thất bại
        $_SESSION['message'] = 'Login failed';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>User form</title>
    <?php include 'views/meta.php'; ?>
    <!-- cung cấp CSRF token cho AJAX nếu cần -->
    <meta name="csrf-token" content="<?= htmlspecialchars(Csrf::generate(), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
<?php include 'views/header.php'; ?>

<div class="container">
    <div id="loginbox" style="margin-top:50px;"
         class="mainbox col-md-6 col-md-offset-3 col-sm-8 col-sm-offset-2">
        <div class="panel panel-info">
            <div class="panel-heading">
                <div class="panel-title">Login</div>
                <div style="float:right; font-size: 80%; position: relative; top:-10px">
                    <a href="#">Forgot password?</a>
                </div>
            </div>

            <div style="padding-top:30px" class="panel-body">
                <form method="post" class="form-horizontal" role="form">
                    <?= Csrf::inputField(); ?> <!-- <-- CHÈN CSRF TOKEN Ở ĐÂY -->

                    <div class="margin-bottom-25 input-group">
                        <span class="input-group-addon"><i class="glyphicon glyphicon-user"></i></span>
                        <input id="login-username" type="text" class="form-control"
                               name="username" placeholder="username or email" required>
                    </div>

                    <div class="margin-bottom-25 input-group">
                        <span class="input-group-addon"><i class="glyphicon glyphicon-lock"></i></span>
                        <input id="login-password" type="password" class="form-control"
                               name="password" placeholder="password" required>
                    </div>

                    <div class="margin-bottom-25">
                        <input type="checkbox" tabindex="3" name="remember" id="remember">
                        <label for="remember"> Remember Me</label>
                    </div>

                    <div class="margin-bottom-25 input-group">
                        <div class="col-sm-12 controls">
                            <button type="submit" name="submit" value="submit" class="btn btn-primary">Submit</button>
                            <a id="btn-fblogin" href="#" class="btn btn-primary">Login with Facebook</a>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="col-md-12 control">
                            Don't have an account!
                            <a href="form_user.php">Sign Up Here</a>
                        </div>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>
