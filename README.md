# EventPass

PHP, MySQL, HTML, CSS ve JavaScript ile hazırlanmış temel etkinlik ve QR bilet yönetim sistemi.

## Gereksinimler
- Docker Desktop
- Git (isteğe bağlı)

## Çalıştırma
Proje kök dizininde:
```bash
docker compose up -d --build
```
- Frontend: http://localhost:3000
- Backend sağlık kontrolü: http://localhost:8080/api/health.php

MySQL portu host makineye açılmaz; yalnızca Docker iç ağından erişilir.

## İlk yönetici hesabı
Önce web arayüzünden normal bir katılımcı hesabı oluşturun. Ardından:
```bash
docker compose exec db mysql -ueventpass_user -pchange_this_db_password eventpass
```
SQL konsolunda e-posta adresini kendi hesabınızla değiştirin:
```sql
UPDATE users SET role='admin' WHERE email='admin@example.com';
```
Görevli hesabı oluşturmak için de önce normal kayıt yapın, sonra:
```sql
UPDATE users SET role='staff' WHERE email='staff@example.com';
```
Bu işlem yalnızca yerel ders/demo kurulumu içindir. Dağıtım öncesi Compose içindeki örnek parolaları güçlü değerlerle değiştirin.

## Temel işlevler
1. Katılımcı kaydı ve girişi
2. Yönetici etkinlik oluşturma ve kontenjan belirleme
3. Bilet başına `random_bytes(32)` ile 256-bit rastgele token
4. Tokenın QR koda dönüştürülmesi (tarayıcı tarafında)
5. Transaction ve `SELECT ... FOR UPDATE` ile eşzamanlı kontenjan kontrolü
6. Görevli/yönetici bilet doğrulaması; kullanılan bilet tekrar kabul edilmez

## Güvenlik notları
- Kayıt API'si yalnızca `customer` rolü oluşturur.
- Yönetici ve görevli rolleri kullanıcı kayıt formundan atanamaz.
- SQL sorguları PDO prepared statements kullanır.
- Parolalar `password_hash()` ile saklanır.
- Oturum çerezi HttpOnly ve SameSite=Lax olarak ayarlanır.
- POST işlemleri CSRF tokenı ister.
- MySQL host portu dışarı açılmamıştır.
- Bu örnek yerel ders projesidir. İnternete açık üretim kullanımı için HTTPS, rate limiting, loglama, yedekleme, e-posta doğrulaması ve güvenli secret yönetimi ayrıca yapılandırılmalıdır.

## Veritabanını sıfırlama
DİKKAT: Aşağıdaki komut yerel veritabanı verilerini siler:
```bash
docker compose down -v
docker compose up -d --build
```
