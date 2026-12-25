# EventPass: Etkinlik Yönetimi ve QR Bilet Doğrulama
Arayüz: HTML, Tailwind, JavaScript. Backend: PHP 8.3 (Apache). Veritabanı: MySQL 8.4. Docker, Vercel, Railway.

## Özellikler
- **Katılımcı:** kayıt, giriş, etkinlik listesi, bilet alma, QR bilet
- **Yönetici:** etkinlik oluşturma, istatistik, bilet kayıtları, bilet doğrulama
- **Kapı görevlisi:** kamera veya elle token ile doğrulama

## Klasörler
    frontend/   index.html, config.js, vercel.json
    backend/    api/ (uçlar), lib/ (altyapı), Dockerfile, start.sh
    docker-compose.yml, baslat.bat, .env.example

## 1. Bilgisayarda çalıştırma
Gerekenler: Git, Docker Desktop, internet.

1. `git clone DEPO-ADRESI` yazın ve klasöre girin.
2. `.env.example` dosyasını `.env` adıyla kopyalayıp dört değeri de değiştirin.
3. Windows: `baslat.bat`. Diğer sistemler: `docker compose up --build`.
4. http://localhost:8080 adresini açın.

Durdurma: `docker compose down`. Verileri de silme: `docker compose down -v` (DB_PASS değiştirirseniz gerekir).
Hata görmek için: `docker compose logs app`.

## Hesaplar
| Rol | E-posta | Şifre |
|---|---|---|
| Yönetici | admin@eventpass.local | ADMIN_PASSWORD |
| Görevli | gorevli@eventpass.local | STAFF_PASSWORD |
| Katılımcı | siteden kayıt | en az 10 karakter |

## 2. Backend ve veritabanını yayınlama (Railway)
1. railway.com'da GitHub ile giriş yapın. Yeni projede **GitHub Repository** ile bu depoyu seçin.
2. Projeye **Database > MySQL** ekleyin.
3. Uygulama servisinde **Variables** bölümüne şunları girin:

        RAILWAY_DOCKERFILE_PATH=backend/Dockerfile
        PORT=8080
        DB_HOST=${{MySQL.MYSQLHOST}}
        DB_PORT=${{MySQL.MYSQLPORT}}
        DB_NAME=${{MySQL.MYSQLDATABASE}}
        DB_USER=${{MySQL.MYSQLUSER}}
        DB_PASS=${{MySQL.MYSQLPASSWORD}}
        TOKEN_SECRET=uzun-rastgele-bir-yazi
        ADMIN_PASSWORD=guclu-sifre
        STAFF_PASSWORD=guclu-sifre

4. Deploy edin. **Settings > Networking > Generate Domain** ile adres alın (port 8080).

Deneme süresi ve kredisi sınırlıdır; teslimden önce sitenin açık olduğunu kontrol edin.

## 3. Arayüzü yayınlama (Vercel)
1. `frontend/vercel.json` içindeki `BACKEND-ADRESINIZ.up.railway.app` yerine Railway adresini yazıp GitHub'a gönderin.
2. vercel.com'da depoyu içe aktarın.
3. **Root Directory** olarak `frontend` seçin, Framework **Other**, sonra Deploy.

Vercel `/api` isteklerini Railway'e iletir; bu yüzden CORS ayarı gerekmez.

## API
| Adres (/api/...) | Yetki |
|---|---|
| auth/me.php, auth/login.php, auth/register.php, events/list.php | herkes |
| auth/logout.php | giriş yapan |
| registrations/create.php, tickets/mine.php | katılımcı |
| events/create.php, admin/tickets.php | yönetici |
| verify-ticket.php | yönetici, görevli |

## Teknik anlatım
1. **Benzersiz token/QR:** `random_bytes` ile üretilir, HMAC-SHA256 ile imzalanır, veritabanında UNIQUE'tir. Tarayıcı QR koda çevirir.
2. **Kontenjan:** `reserved_count < capacity` koşullu güncelleme ve transaction; son koltuk iki kişiye satılamaz.
3. **Doğrulama API'si:** bilet tek sorguda `valid` durumundan `used` durumuna geçer.
4. **Güvenlik:** şifre özeti, HttpOnly oturum çerezi, CSRF token, rol kontrolü, hazırlanmış SQL sorguları.

**Demo:** yönetici 1 kişilik etkinlik açar, katılımcı bilet alır, ikinci katılımcı "dolu" görür, görevli okutur (onay), tekrar okutur (kullanılmış).
