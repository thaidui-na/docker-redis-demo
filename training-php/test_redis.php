<?php
$redis = new Redis();
$redis->connect('web-redis', 6379);

// ghi thử
$redis->set('demo:key', 'hello-redis');
// đọc thử
$value = $redis->get('demo:key');

echo "Redis OK. demo:key = " . htmlspecialchars($value);
