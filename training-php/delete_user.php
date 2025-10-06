<?php
// delete_user.php - secure version
session_start();

require_once __DIR__ . '/models/Csrf.php';
require_once __DIR__ . '/models/UserModel.php';
require_once __DIR__ . '/models/RedisService.php'; // nếu bạn dùng Redis để lưu session

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

// CSRF check
if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid CSRF token');
}

// Get id to delete
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    header('Location: list_users.php?error=invalid_id');
    exit;
}

// Check logged-in user
if (empty($_SESSION['id'])) {
    // not authenticated
    header('Location: login.php');
    exit;
}

$currentUserId = (int)$_SESSION['id'];

// Load current user info and target user info
$userModel = new UserModel();
$current = $userModel->findUserById($currentUserId);
$target  = $userModel->findUserById($id);

// ensure arrays returned in expected shape
$currentType = $current[0]['type'] ?? null;
$targetUser = $target[0] ?? null;

if (!$targetUser) {
    header('Location: list_users.php?error=user_not_found');
    exit;
}

// Authorization policy:
// - allow if current is admin
// - OR allow if current is deleting their own account (optional; here we block self-delete)
$isAdmin = ($currentType === 'admin');

// Prevent user deleting themselves (optional policy) — comment out if you want allow self-delete
if ($currentUserId === $id) {
    // you can allow self-delete if desired, but commonly it's blocked or requires extra confirmation
    header('Location: list_users.php?error=cannot_delete_self');
    exit;
}

if (!$isAdmin) {
    http_response_code(403);
    exit('Forbidden: insufficient permissions');
}

// Proceed to delete
$deleted = $userModel->deleteUserById($id);

// If delete success, also remove server-side session storage for that username (if used)
if ($deleted) {
    // attempt to remove Redis session key if you store it as "session:username"
    try {
        $redis = new RedisService();
        $usernameKey = $targetUser['name'] ?? ($targetUser['username'] ?? null);
        if ($usernameKey) {
            // key example: session:thai
            $redis->del("session:" . $usernameKey);
        }
    } catch (Throwable $e) {
        // log error but do not fail the delete
        error_log("Redis cleanup error on delete user $id: " . $e->getMessage());
    }

    // Audit log
    $actor = $currentUserId;
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    error_log(sprintf("User deleted: id=%d by actor=%d ip=%s at %s", $id, $actor, $ip, date('c')));

    header('Location: list_users.php?msg=deleted');
} else {
    error_log(sprintf("Failed delete_user id=%d attempted by actor=%d at %s", $id, $currentUserId, date('c')));
    header('Location: list_users.php?error=delete_failed');
}

exit;
