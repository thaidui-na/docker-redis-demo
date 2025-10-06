<?php
class RedisService {
    private Redis $redis;

    public function __construct() {
        $this->redis = new Redis();
        // Kết nối đến service Redis trong docker-compose
        $this->redis->connect('web-redis', 6379);
    }

    // Lưu dữ liệu dạng JSON
    public function setJson(string $key, array $data, int $ttl = 3600): void {
        $this->redis->setEx($key, $ttl, json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    // Lấy dữ liệu dạng JSON
    public function getJson(string $key): ?array {
        $raw = $this->redis->get($key);
        return $raw ? json_decode($raw, true) : null;
    }
    // ✅ Thêm hàm xóa key
    public function del(string $key): void {
        $this->redis->del($key);
}
}