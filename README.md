# EventPass Backend

PHP 8.2 + Apache + MySQL 8 + Docker Compose.

## Çalıştırma
Docker Desktop açıkken proje klasöründe:
```bash
docker compose up -d --build
```
Uygulama: http://localhost:8080  
Kontrol: http://localhost:8080/api/health.php

Durdurma: `docker compose down`  
Veritabanını sıfırlama: `docker compose down -v` ardından tekrar `docker compose up -d --build`. Bu işlem yerel DB verilerini siler.

## API uçları
- `POST /api/auth/register.php` — `{ "name":"Deniz", "email":"deniz@example.com", "password":"Ornek1234" }`
- `POST /api/auth/login.php` — `{ "email":"deniz@example.com", "password":"Ornek1234" }`
- `POST /api/auth/logout.php`
- `GET /api/events/list.php`
- `POST /api/events/create.php` — organizer/admin
- `POST /api/registrations/create.php` — `{ "event_id":1 }`, giriş gerekli
- `GET /api/tickets/mine.php` — giriş gerekli
- `POST /api/verify-ticket.php` — `{ "token":"64-karakter-hex-token" }`, organizer/admin

Frontend fetch isteklerinde session cookie için `credentials: "include"` kullanın. Örnek:
```js
const r = await fetch("http://localhost:8080/api/events/list.php", {credentials:"include"});
const data = await r.json();
```
Kayıt cevabındaki `ticket.token` değerini QR kodun içeriği olarak kullanın. QR içine kişisel bilgi koymayın.

## Yerel organizatör hesabı
Önce normal kayıt endpoint'i ile kullanıcı oluşturun. Ardından yerel DB'de:
```sql
UPDATE users SET role='organizer' WHERE email='organizer@example.com';
```
Bu yalnızca geliştirme/test içindir; herkese açık rol değiştirme endpoint'i eklemeyin.

## Teknik notlar
Parolalar `password_hash` ile saklanır; SQL sorguları PDO prepared statements kullanır. Token `random_bytes(32)` ile üretilir. Kontenjan işlemi transaction + `SELECT FOR UPDATE` ile korunur. Bilet doğrulama sırasında bilet satırı kilitlenir ve ikinci okutma reddedilir.

Bu ders projesi başlangıç paketidir. Canlı kullanım öncesi HTTPS, CSRF koruması, rate limiting, güçlü gizli bilgiler ve daha kapsamlı hata/log yönetimi eklenmelidir.
