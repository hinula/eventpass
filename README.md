# EventPass: Etkinlik Yönetimi ve QR Kodlu Bilet Doğrulama

Web Programlama dersi projesi. Arayüz: HTML/JavaScript. Backend: Node.js, Express, SQLite. Dağıtım: Docker.

## Özellikler
- Benzersiz, HMAC imzalı QR bilet
- Kontenjan yönetimi
- Bilet doğrulama API'si (her bilet tek giriş)
- Roller: yönetici, kapı görevlisi, müşteri

## Klasör yapısı
    frontend/index.html   arayüz ve QR okuma
    frontend/api.js       arayüzü backend'e bağlar
    backend/server.js     API uçları
    backend/db.js         veritabanı tabloları
    backend/security.js   imza, şifre özeti, yetki
    backend/package.json  bağımlılıklar
    docker/Dockerfile     imaj tarifi

## Proje gereksinimleri
| Gereksinim | Backend | Frontend |
|---|---|---|
| Benzersiz token/QR | server.js `/api/tickets`, security.js `sign` | index.html QR çizimi |
| Kontenjan yönetimi | server.js `/api/tickets`, db.js `remaining` | etkinlik kartları |
| Bilet doğrulama API'si | server.js `/api/verify` | kapı kontrol ekranı, api.js |

## Kurulum
Önce `.env.example` dosyasını `.env` adıyla kopyalayıp değerleri değiştirin. İnternet bağlantısı gerekir.

**Docker ile:** Docker Desktop açıkken `baslat.bat` dosyasına çift tıklayın veya `docker compose up --build` yazın.

**Koddan (Node.js 24):** `cd backend`, `npm install`, ardından `npm start`.

Adres: http://localhost:3000

## Giriş
Yönetici: `busenur` veya `hiranur`. Görevli: `gorevli`. Şifreler `.env` içindedir. Müşteriler siteden kayıt olur.

## API
| Yöntem | Adres | Yetki | Görev |
|---|---|---|---|
| POST | /api/register, /api/login | herkes | kayıt, giriş |
| GET | /api/events | herkes | etkinlik listesi |
| POST, DELETE | /api/events | yönetici | ekleme, silme |
| POST | /api/tickets | müşteri | bilet alma |
| GET | /api/tickets | müşteri, yönetici | bilet listesi |
| POST | /api/verify | görevli, yönetici | OK, USED, INVALID |

## Kodun anlatımı
**Genel akış:** Tarayıcı (frontend) isteği `api.js` ile gönderir, `server.js` kontrol eder, SQLite veriyi saklar.

1. **Giriş:** Şifre scrypt ile özetlenip karşılaştırılır. Doğruysa imzalı, 2 saatlik oturum token'ı verilir. Her korumalı istekte `auth` rolü kontrol eder.
2. **Bilet alma:** Transaction başlar, `remaining > 0` ise koltuk düşülür, imzalı token üretilir, bilet kaydedilir. Hata olursa hepsi geri alınır.
3. **QR:** Token tarayıcıda QR koda çevrilir.
4. **Doğrulama:** Önce imza kontrol edilir. Sonra tek sorguyla bilet `ACTIVE` durumundan `USED` durumuna geçirilir; bu yüzden aynı bilet iki kez giremez.

**Demo sırası:** Yönetici 1 kişilik etkinlik açar, müşteri bilet alır, ikinci müşteri "dolu" uyarısı görür, görevli okutur (OK), tekrar okutur (USED), uydurma token girer (INVALID).

## Diğer dosyalar
| Dosya | Görevi |
|---|---|
| baslat.bat | Windows'ta tek tıkla başlatır |
| docker-compose.yml | portu, ayarları ve kalıcı veriyi tanımlar |
| docker/Dockerfile | uygulamanın Docker imajını kurar |
| .env.example | gizli anahtar ve şifre şablonu |
| .gitignore, .dockerignore | gizli ve gereksiz dosyaları dışarıda tutar |

## Bilinen sınırlar
Şifre sıfırlama yoktur. Telefondan kamera kullanımı HTTPS gerektirir.

## Ekip
Frontend: (isim). Backend: (isim).
