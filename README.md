# EventPass – Etkinlik Yönetimi ve QR Bilet Doğrulama

Web Programlama dersi için hazırlanmış iki kişilik full-stack proje. Frontend HTML/CSS/JavaScript; backend PHP 8.2 REST API; veritabanı MySQL 8; yerel çalışma Docker Compose; frontend yayını Vercel.

## 1. Projenin gereksinimleri

- Katılımcı kayıt/giriş sistemi.
- Yönetici tarafından etkinlik oluşturma ve kontenjan belirleme.
- Katılımcının etkinliğe kayıt olup tekil bilet alması.
- Her bilet için 256-bit kriptografik rastgele token ve QR kod.
- Kontenjan aşımını engelleyen transaction + `SELECT ... FOR UPDATE`.
- Görevli/yönetici için QR tarama ve bilet doğrulama API'sı.
- Kullanılmış biletin tekrar girişte reddedilmesi.

## 2. Yerel ortamda çalıştırma (hocaya canlı demo)

Gereksinim: Docker Desktop çalışır durumda olsun.

1. Proje klasöründe `.env.example` dosyasını `.env` olarak kopyalayın.
2. `.env` içindeki DB parolalarını ve APP_KEY değerini değiştirin. APP_KEY 64 adet hexadecimal karakter olmalıdır.
3. Terminali proje kökünde açın ve çalıştırın:

```bash
docker compose up -d --build
```

4. Açın:
   - Frontend: http://localhost:3000
   - API sağlık kontrolü: http://localhost:8080/api/health.php

İlk kurulumda MySQL şeması otomatik yüklenir. Veritabanı verileri `mysql_data` Docker volume içinde saklanır.

### İlk admin ve görevli hesabı oluşturma

Önce web arayüzünden normal bir katılımcı hesabı oluşturun. Ardından:

```bash
docker compose exec db mysql -ueventpass_user -p eventpass
```

`.env` içindeki DB_PASS değerini girin. SQL konsolunda kendi e-postanızı kullanın:

```sql
UPDATE users SET role='admin' WHERE email='admin@example.com';
UPDATE users SET role='staff' WHERE email='staff@example.com';
```

Rol değişikliğinden sonra ilgili kullanıcı çıkış yapıp tekrar giriş yapmalıdır.

## 3. Vercel'e frontend dağıtımı

Backend PHP olduğu için Vercel'e PHP backend yüklemiyoruz. Vercel yalnızca statik frontend'i yayınlar; PHP API ve MySQL Docker çalışan bir sunucuda kalır.

1. GitHub deposunu Vercel'e import edin.
2. Root Directory olarak `frontend` seçin.
3. Build Command: `npm run build`
4. Output Directory: `dist`
5. Environment Variable ekleyin:
   - `EVENTPASS_API_URL` = `https://API-SUNUCU-ADRESINIZ/api`
6. Deploy edin.

Canlı frontend'den API'ye erişim için backend'in internet üzerinden HTTPS ile erişilebilir olması gerekir. Docker backend'i HTTPS sağlayan bir VPS/reverse proxy üzerinde çalıştırın. Backend `.env` ayarları:

```env
APP_ALLOWED_ORIGINS=https://SIZIN-VERCEL-DOMAININIZ.vercel.app
SESSION_SAMESITE=None
APP_COOKIE_SECURE=true
```

`SESSION_SAMESITE=None` yalnızca HTTPS ile kullanılmalıdır. Tarayıcıların üçüncü taraf çerez kısıtlamaları nedeniyle en sorunsuz canlı kurulum, frontend ve API'yi aynı ana alan adının alt alan adlarında kullanmaktır (ör. `eventpass.ornek.com` ve `api.ornek.com`).

> Yerel Docker demo için `.env.example` içindeki Lax/false ayarları uygundur. Canlı sunucuda örnek APP_KEY ve parolaları kesinlikle kullanmayın.

## 4. API uç noktaları

Tüm yanıtlar JSON biçimindedir. POST istekleri `X-CSRF-Token` başlığı ister. Oturum cookie tabanlıdır.

| Method | Endpoint | Yetki | Açıklama |
|---|---|---|---|
| GET | `/api/health.php` | Herkes | API/DB sağlık kontrolü |
| GET | `/api/auth/me.php` | Herkes | Oturum ve CSRF tokenı |
| POST | `/api/auth/register.php` | Herkes | Katılımcı kaydı |
| POST | `/api/auth/login.php` | Herkes | Giriş |
| POST | `/api/auth/logout.php` | Giriş | Çıkış |
| GET | `/api/events/list.php` | Herkes | Etkinlikleri listele |
| POST | `/api/events/create.php` | Admin | Etkinlik oluştur |
| POST | `/api/registrations/create.php` | Katılımcı | Etkinliğe kayıt ve bilet üretimi |
| GET | `/api/tickets/mine.php` | Giriş | Kullanıcının biletleri |
| POST | `/api/verify-ticket.php` | Staff/Admin | QR token doğrulama ve giriş kaydı |
| GET | `/api/admin/tickets.php` | Admin | Tüm biletleri listele |

### QR doğrulama örneği

```http
POST /api/verify-ticket.php
Content-Type: application/json
X-CSRF-Token: <auth/me.php veya login yanıtındaki csrf>

{"token":"64-karakterlik-hex-token"}
```

Başarılı yanıt: `200`; bulunamayan bilet: `404`; daha önce kullanılmış/iptal edilmiş bilet: `409`; yetkisiz kullanıcı: `401/403`.

## 5. Güvenlik ve teknik tasarım

- Parolalar `password_hash()` ile hashlenir; düz metin parola tutulmaz.
- SQL sorguları PDO prepared statement kullanır.
- Kayıt formu kullanıcıya `admin` veya `staff` rolü veremez.
- Admin ve staff uç noktaları backend'de rol kontrolünden geçer; frontend'de paneli gizlemek tek başına güvenlik sayılmaz.
- CSRF tokenı ve HttpOnly session cookie kullanılır.
- Girişte 15 dakikalık pencerede 5 başarısız deneme sınırı uygulanır.
- Bilet tokenı `random_bytes(32)` ile üretilir (256-bit).
- Veritabanında tokenın SHA-256 özeti ve AES-256-GCM ile şifrelenmiş kopyası tutulur; QR tokenı düz metin olarak DB'ye yazılmaz.
- Kapasite rezervasyonu transaction ve `SELECT ... FOR UPDATE` ile seri hale getirilir.
- Doğrulama sırasında bilet satırı kilitlenir; `valid` durumundan `used` durumuna yalnızca bir kez geçebilir.
- MySQL portu host makineye açılmaz; yalnızca Docker iç ağındadır.
- QR kamera erişimi HTTPS veya localhost gerektirir.

Bu proje ders ve demo amaçlıdır. Gerçek etkinliklerde kullanmadan önce e-posta doğrulaması, daha kapsamlı rate limiting, log izleme, yedekleme, güvenlik testi ve yönetilen secret altyapısı eklenmelidir.

## 6. Veritabanını sıfırlama

DİKKAT: Bu komut yerel veritabanı kayıtlarını siler.

```bash
docker compose down -v
docker compose up -d --build
```

## 7. Sunumda gösterilecek demo akışı

1. Admin hesabıyla giriş yap ve kontenjanı 2 olan bir etkinlik oluştur.
2. Katılımcı hesabıyla giriş yap ve etkinliğe kayıt ol.
3. Biletlerim bölümünde QR kodun üretildiğini göster.
4. Aynı etkinliğe ikinci katılımcıyı kaydet; kontenjanın 0 kaldığını göster.
5. Görevli hesabıyla telefondan veya bilgisayardan giriş yap; QR tarayıcıyı aç.
6. İlk bileti okut; başarılı giriş mesajını göster.
7. Aynı QR'ı tekrar okut; sistemin 409 ile reddettiğini göster.
8. Sunumda `registrations/create.php`, `verify-ticket.php` ve `schema.sql` dosyalarını açıp transaction, token ve rol kontrolünü açıkla.
