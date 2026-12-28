# EventPass: Etkinlik Yönetimi ve QR Bilet Doğrulama
 
Web Programlama dersi projesi.
 
**Teknolojiler:** HTML, Tailwind CSS, JavaScript, PHP 8.3 (Apache), MySQL 8.4, Docker, Vercel.
 
## Özellikler
- **Katılımcı:** kayıt, giriş, etkinlik listesi, bilet alma, QR kodlu bilet
- **Yönetici:** etkinlik oluşturma, istatistikler, bilet kayıtları, bilet doğrulama
- **Kapı görevlisi:** kamerayla veya token girerek doğrulama
 
## Klasör yapısı
    frontend/index.html    arayüz
    frontend/config.js     API adresi
    frontend/vercel.json   Vercel yönlendirmesi
    backend/api/           PHP API uçları
    backend/lib/           veritabanı, oturum, güvenlik
    backend/Dockerfile     Docker imajı
    docker-compose.yml     uygulama ve veritabanı
    baslat.bat             Windows'ta tek tıkla başlatma
    .env.example           ayar şablonu
 
## Kurulum ve çalıştırma
**Gerekenler:** Docker Desktop ve internet bağlantısı.
 
1. Docker Desktop'ı açın.
2. **Windows:** `baslat.bat` dosyasına çift tıklayın.
   **Diğer sistemler:** `cp .env.example .env` ve ardından `docker compose up --build -d`
3. http://localhost:8080 adresini açın. İlk açılışta bir dakika beklemeniz gerekebilir.
 
`.env` dosyası yoksa `baslat.bat` onu örnekten oluşturur. Gerçek kullanımda içindeki şifreleri değiştirin.
 
| Komut | Görevi |
|---|---|
| `docker compose down` | durdurur |
| `docker compose down -v` | durdurur ve tüm verileri siler |
| `docker compose logs app` | hata kayıtlarını gösterir |
 
## Hesaplar
| Rol | E-posta | Şifre |
|---|---|---|
| Yönetici | admin@eventpass.local | `.env` içindeki ADMIN_PASSWORD |
| Görevli | gorevli@eventpass.local | `.env` içindeki STAFF_PASSWORD |
| Katılımcı | siteden kayıt olunur | en az 10 karakter |
 
## Telefondan erişim (Vercel)
Arayüz Vercel'de, backend ve veritabanı bilgisayardaki Docker'da çalışır. Cloudflare Tunnel ikisini bağlar.
 
1. Uygulama çalışırken: `docker run --rm cloudflare/cloudflared:latest tunnel --url http://host.docker.internal:8080`
2. Çıkan `trycloudflare.com` adresini `frontend/vercel.json` içindeki `destination` alanına yazın (sonunda `/api/:path*` kalmalı).
3. Değişikliği GitHub'a gönderin.
4. Vercel'de depoyu içe aktarın, **Root Directory** olarak `frontend` seçin.
 
Bilgisayar, Docker ve tunnel açık olmalıdır. Tunnel her başlatıldığında adres değişir.
 
## Kullanım sırası
1. Yönetici etkinlik oluşturur ve kontenjan belirler.
2. Katılımcı kayıt olur ve bilet alır.
3. Görevli QR kodu okutur: giriş onaylanır.
4. Aynı bilet tekrar okutulursa reddedilir.
 
## API
| Adres (/api/...) | Yetki |
|---|---|
| auth/me.php, auth/login.php, auth/register.php, events/list.php | herkes |
| auth/logout.php | giriş yapan |
| registrations/create.php, tickets/mine.php | katılımcı |
| events/create.php, admin/tickets.php | yönetici |
| verify-ticket.php | yönetici, görevli |
 
## Teknik anlatım
- **Benzersiz token/QR:** `random_bytes` ile üretilir, HMAC-SHA256 ile imzalanır ve veritabanında benzersizdir. Tarayıcı bunu QR koda çevirir.
- **Kontenjan yönetimi:** `reserved_count < capacity` koşullu güncelleme ve transaction sayesinde son yer iki kişiye satılamaz.
- **Bilet doğrulama API'si:** imza kontrol edilir, bilet tek sorguda `valid` durumundan `used` durumuna geçer.
- **Güvenlik:** şifre özeti, HttpOnly oturum çerezi, CSRF token, rol kontrolü, hazırlanmış SQL sorguları.
 
## Bilinen sınırlar
Şifre sıfırlama yoktur. Kamera yalnızca `localhost` veya HTTPS adresinde çalışır.
