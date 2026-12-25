<?php
// Konteyner açılırken çalışır: tabloları ve yetkili hesapları oluşturur
foreach (['TOKEN_SECRET', 'ADMIN_PASSWORD', 'STAFF_PASSWORD'] as $k)
    if (!getenv($k)) exit("Eksik ortam değişkeni: $k\n");
require __DIR__ . '/bootstrap.php';
restore_exception_handler();
for ($i = 0; ; $i++) {
    try { db(); break; } catch (PDOException $e) { if ($i > 30) throw $e; sleep(2); }
}
db()->exec("CREATE TABLE IF NOT EXISTS users(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, role ENUM('admin','staff','customer') NOT NULL)");
db()->exec("CREATE TABLE IF NOT EXISTS events(id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(180) NOT NULL, description TEXT,
  location VARCHAR(180) NOT NULL, event_date DATETIME NOT NULL, capacity INT NOT NULL, reserved_count INT NOT NULL DEFAULT 0)");
db()->exec("CREATE TABLE IF NOT EXISTS tickets(id INT AUTO_INCREMENT PRIMARY KEY, token VARCHAR(100) NOT NULL UNIQUE,
  user_id INT NOT NULL, event_id INT NOT NULL, status ENUM('valid','used') NOT NULL DEFAULT 'valid', used_at DATETIME NULL,
  UNIQUE(user_id, event_id), FOREIGN KEY(user_id) REFERENCES users(id), FOREIGN KEY(event_id) REFERENCES events(id))");
foreach ([['Yönetici', 'admin@eventpass.local', 'admin', 'ADMIN_PASSWORD'], ['Kapı Görevlisi', 'gorevli@eventpass.local', 'staff', 'STAFF_PASSWORD']] as [$n, $e, $r, $env])
    query('INSERT INTO users(name,email,role,password_hash) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash)',
        [$n, $e, $r, password_hash(getenv($env), PASSWORD_DEFAULT)]);
echo "Veritabanı hazır.\n";
