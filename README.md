# EventPass – GitHub birleştirme paketi

Bu paket backend'i `backend/` klasöründe tutar ve frontend ile birlikte çalışacak kök
`docker-compose.yml` dosyasını içerir.

## GitHub deposunda olması gereken klasör yapısı

```text
eventpass/
├── frontend/                 # Arkadaşının mevcut frontend klasörü
│   ├── index.html
│   └── Dockerfile
├── backend/                  # Bu paketteki backend klasörü
│   ├── app/
│   ├── database/
│   ├── Dockerfile
│   └── ...
├── docker-compose.yml        # Bu paketteki kök dosya
└── README.md
```

## Birleştirme

1. Bu ZIP'i aç.
2. İçindeki `backend` klasörünü GitHub deposunun ana klasörüne koy.
3. İçindeki `docker-compose.yml` dosyasını depo kökündeki mevcut dosyanın yerine koy.
4. Arkadaşının `frontend/` klasörünü olduğu gibi koru.
5. Kök klasörde terminal açıp çalıştır:

```bash
docker compose up -d --build
```

Frontend: http://localhost:3000  
Backend sağlık kontrolü: http://localhost:8080/api/health.php

## Önemli

- Frontend arayüzündeki demo/localStorage işlemleri henüz otomatik olarak API'ye bağlanmış değildir.
  Bunun için `frontend/index.html` içinde giriş, kayıt, etkinlik, bilet ve QR doğrulama işlemlerinin
  gerçek API çağrılarına çevrilmesi gerekir.
- API çağrılarında tarayıcı `fetch` kullanıyorsa `credentials: "include"` eklenmelidir.
- Yerel geliştirme CORS ayarı `http://localhost:3000` ve `http://127.0.0.1:3000` adreslerine izin verir.
- İlk kurulumda veritabanı şeması otomatik oluşturulur. Şema değişikliğinden sonra sıfırdan başlamak
  gerekirse `docker compose down -v` komutu veritabanı verisini siler; dikkatli kullan.
- Örnek veritabanı parolaları yalnızca yerel geliştirme içindir; gerçek sunucuda değiştirilmelidir.
- Kullanıcı kaydı varsayılan olarak `customer` rolü oluşturur. Yetkili kullanıcıyı yerel geliştirmede
  SQL ile `staff` veya `admin` yapabilirsiniz; herkese açık rol yükseltme API'si yoktur.
