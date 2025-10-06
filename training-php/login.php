<?php
// Hiển thị lỗi để debug (bỏ/giảm khi production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ---------------------
// Cấu hình cookie session an toàn (PHẢI trước session_start())
// ---------------------
ini_set('session.cookie_httponly', 1);          // không cho JS đọc cookie PHPSESSID
ini_set('session.use_strict_mode', 1);          // tránh session fixation
// nếu dùng HTTPS, bật secure:
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', 1);
}
// Set SameSite nếu PHP hỗ trợ (tùy phiên bản). Thử set via header nếu cần.
// session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']); // alternative

// Start session
session_start();

// CSRF helper
require_once __DIR__ . '/models/Csrf.php';

// Models
require_once __DIR__ . '/models/UserModel.php';
require_once __DIR__ . '/models/RedisService.php';

$userModel = new UserModel();

// SIMPLE RATE LIMIT (session-based) - tránh brute-force
$MAX_ATTEMPTS = 5;
$LOCK_SECONDS = 60 * 5; // 5 phút

if (!isset($_SESSION['login_attempts'])) $_SESSION['login_attempts'] = 0;
if (!isset($_SESSION['login_blocked_until'])) $_SESSION['login_blocked_until'] = 0;

$now = time();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {

    // Nếu đang bị block
    if (!empty($_SESSION['login_blocked_until']) && $now < $_SESSION['login_blocked_until']) {
        http_response_code(429);
        $_SESSION['message'] = 'Too many attempts. Try again later.';
        // show login form below
    } else {
        // CSRF check
        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            $_SESSION['message'] = 'Invalid CSRF token';
        } else {
            // Lấy input an toàn
            $username = trim($_POST['username'] ?? '');
            $password = trim($_POST['password'] ?? '');

            // Basic validation
            if ($username === '' || $password === '') {
                $_SESSION['message'] = 'Please enter username and password';
            } else {
                // Authenticate (UserModel::auth nên dùng prepared statements)
                $user = $userModel->auth($username, $password);

                if ($user) {
                    // Reset attempts
                    $_SESSION['login_attempts'] = 0;
                    $_SESSION['login_blocked_until'] = 0;

                    // Login successful
                    // Regenerate session id to prevent fixation
                    session_regenerate_id(true);

                    $_SESSION['id'] = $user[0]['id'] ?? null;
                    $_SESSION['username'] = $username;
                    $_SESSION['message'] = 'Login successful';

                    // store in redis (wrap try/catch)
                    try {
                        $redis = new RedisService();
                        $redis->setJson("session:" . $username, [
                            'id' => $user[0]['id'] ?? null,
                            'username' => $username,
                            'login_at' => time(),
                            'ip' => $_SERVER['REMOTE_ADDR'] ?? ''
                        ], 3600);
                    } catch (Throwable $e) {
                        error_log("Redis error: " . $e->getMessage());
                    }

                    // Return a safe JS response to set localStorage and redirect
                    // Note: we only store username and login_time
                    $safeUsername = json_encode($username, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
                    echo "<script>
                        try {
                            localStorage.setItem('username', $safeUsername);
                            localStorage.setItem('login_time', '" . time() . "');
                            console.log('Saved to localStorage:', localStorage.getItem('username'));
                        } catch(e) { console.warn('localStorage error', e); }
                        window.location.href = 'list_users.php';
                    </script>";
                    exit;
                } else {
                    // Login failed
                    $_SESSION['login_attempts']++;
                    if ($_SESSION['login_attempts'] >= $MAX_ATTEMPTS) {
                        $_SESSION['login_blocked_until'] = $now + $LOCK_SECONDS;
                        $_SESSION['message'] = 'Too many failed attempts, blocked for 5 minutes.';
                    } else {
                        $_SESSION['message'] = 'Login failed';
                    }
                    // Log failure (don't log passwords)
                    error_log("Login failed for username: " . $username . " from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>User form</title>
    <?php include 'views/meta.php'; ?>
    <!-- provide CSRF token for JS/AJAX -->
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
                <?php if (!empty($_SESSION['message'])): ?>
                    <div class="alert alert-info"><?php echo htmlspecialchars($_SESSION['message'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php unset($_SESSION['message']); ?>
                <?php endif; ?>

                <form method="post" class="form-horizontal" role="form" novalidate>
                    <?= Csrf::inputField(); ?> <!-- CSRF TOKEN -->

                    <div class="margin-bottom-25 input-group">
                        <span class="input-group-addon"><i class="glyphicon glyphicon-user"></i></span>
                        <input id="login-username" type="text" class="form-control"
                               name="username" placeholder="username or email" required maxlength="100" autocomplete="username">
                    </div>

                    <div class="margin-bottom-25 input-group">
                        <span class="input-group-addon"><i class="glyphicon glyphicon-lock"></i></span>
                        <input id="login-password" type="password" class="form-control"
                               name="password" placeholder="password" required autocomplete="current-password">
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
