<?php
class Csrf {
    // Tạo token (lưu ở session)
    public static function generate(): string {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    // Trả về một input hidden để chèn vào form
    public static function inputField(): string {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(self::generate(), ENT_QUOTES, 'UTF-8') . '">';
    }

    // Kiểm tra token
    public static function verify(?string $token): bool {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $expected = $_SESSION['csrf_token'] ?? '';
        // hash_equals tránh timing attack
        return !empty($token) && hash_equals($expected, $token);
    }
}
