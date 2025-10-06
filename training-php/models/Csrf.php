<?php
class Csrf {
    // Thời gian sống mặc định (giây) — 3600 = 1 giờ
    private const DEFAULT_TTL = 3600;

    // Tạo token (lưu ở session). Nếu $regenerate = true sẽ tạo token mới.
    public static function generate(bool $regenerate = false): string {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();

        if ($regenerate || empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }
        return $_SESSION['csrf_token'];
    }

    // Trả về một input hidden để chèn vào form
    public static function inputField(string $name = 'csrf_token'): string {
        $token = self::generate(); // đảm bảo token tồn tại
        return '<input type="hidden" name="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') .
               '" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Kiểm tra token
     * @param string|null $token token từ client
     * @param bool $singleUse nếu true sẽ xoá token sau khi verify thành công
     * @param int|null $maxAge TTL (giây). null => dùng DEFAULT_TTL
     * @return bool
     */
    public static function verify(?string $token, bool $singleUse = true, ?int $maxAge = null): bool {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $expected = $_SESSION['csrf_token'] ?? '';

        if (empty($token) || empty($expected)) return false;

        // TTL check
        $ttl = $maxAge ?? self::DEFAULT_TTL;
        $t0 = $_SESSION['csrf_token_time'] ?? 0;
        if ($ttl > 0 && ($t0 <= 0 || (time() - $t0) > $ttl)) {
            // expired
            unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
            return false;
        }

        $ok = hash_equals($expected, $token);
        if ($ok && $singleUse) {
            // invalidate token after successful use to prevent replay
            unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
        }
        return $ok;
    }
}
