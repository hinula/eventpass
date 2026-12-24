
# EventPass – Etkinlik Yönetimi ve QR Kodlu Bilet Doğrulama Sistemi

## Proje Hakkında

EventPass, etkinliklerin yönetilmesini, katılımcı kayıtlarının alınmasını ve QR kodlu biletlerin dijital ortamda doğrulanmasını sağlayan web tabanlı bir etkinlik yönetim sistemidir.

Projenin temel amacı, etkinlik kayıt ve giriş süreçlerini kolaylaştırmak, bilet işlemlerini dijitalleştirmek ve güvenli bir doğrulama mekanizması oluşturmaktır.

EventPass ile kullanıcılar etkinlikleri görüntüleyebilir, etkinliklere kayıt olabilir ve kendilerine özel oluşturulan QR kodlu biletleri kullanabilir. Yetkili kişiler ise bu biletleri sistem üzerinden doğrulayabilir.

## Temel Özellikler

- **Etkinlik Yönetimi:** Etkinliklerin oluşturulması ve yönetilmesi.
- **Katılımcı Kaydı:** Kullanıcıların etkinliklere kayıt olabilmesi.
- **Benzersiz Bilet Üretimi:** Her katılımcı için benzersiz bir bilet belirteci (token) oluşturulması.
- **QR Kod Oluşturma:** Bilet bilgilerinin QR kod aracılığıyla temsil edilmesi.
- **Kontenjan Yönetimi:** Etkinlik kapasitesinin kontrol edilmesi ve kontenjan dolduğunda yeni kayıtların engellenmesi.
- **Bilet Doğrulama API'sı:** QR kod üzerinden alınan bilet bilgilerinin sunucu tarafında doğrulanması.
- **Tek Kullanımlık Bilet:** Daha önce kullanılmış biletlerin tekrar kullanılmasının engellenmesi.

## Kullanılan Teknolojiler

| Teknoloji | Kullanım Alanı |
|---|---|
| HTML, CSS, JavaScript | Frontend |
| PHP | Backend |
| MySQL | Veritabanı |
| Docker | Uygulamanın konteyner ortamında çalıştırılması |
| Docker Compose | Servislerin birlikte yönetilmesi |
| Vercel | Frontend dağıtımı |
| Git ve GitHub | Sürüm kontrolü ve kaynak kod yönetimi |

## Sistem Mimarisi

EventPass üç temel bileşenden oluşmaktadır:

1. **Frontend:** Kullanıcıların etkinlikleri görüntülediği, kayıt işlemlerini gerçekleştirdiği ve biletlerini görüntülediği arayüzdür.
2. **Backend:** Kullanıcı isteklerini işleyen, etkinlik ve kontenjan kontrollerini gerçekleştiren, bilet oluşturan ve doğrulayan sunucu tarafıdır.
3. **Veritabanı:** Etkinliklere, katılımcılara ve biletlere ait bilgilerin saklandığı MySQL veritabanıdır.

Frontend, API istekleri aracılığıyla backend ile iletişim kurar. Backend ise gerekli işlemleri gerçekleştirerek veritabanı ile etkileşime geçer.

## Kurulum ve Çalıştırma

Projeyi kendi bilgisayarınızda çalıştırmak için aşağıdaki adımları takip edebilirsiniz.

### Gereksinimler

Kuruluma başlamadan önce aşağıdaki araçların bilgisayarınızda yüklü olması gerekir:

- Git
- Docker Desktop
- Docker Compose

### 1. Projeyi Bilgisayara İndirme

Terminal veya PowerShell üzerinden aşağıdaki komutu çalıştırın:

```bash
git clone https://github.com/hinula/eventpass.git
```

Ardından proje klasörüne geçin:

```bash
cd eventpass
```

### 2. Ortam Değişkenlerini Ayarlama

Projede `.env.example` dosyası bulunuyorsa bu dosyayı örnek alarak `.env` dosyası oluşturun.

Veritabanı bağlantı bilgilerini kendi çalışma ortamınıza göre düzenleyin.

Gerçek parolalar, gizli anahtarlar ve erişim bilgileri GitHub üzerinde paylaşılmamalıdır.

### 3. Uygulamayı Başlatma

Projenin ana dizininde aşağıdaki komutu çalıştırın:

```bash
docker compose up --build
```

Bu komut, Docker Compose yapılandırmasında tanımlanan servisleri oluşturur ve uygulamayı çalıştırır.

### 4. Uygulamaya Erişim

Servisler başarıyla başlatıldıktan sonra uygulamaya, `docker-compose.yml` dosyasında tanımlanan portlar üzerinden erişebilirsiniz.

Frontend ve backend adresleri ilgili Docker yapılandırmasında belirtilmiştir.

## Sistem Nasıl Çalışır?

### 1. Etkinlik Kaydı

Kullanıcı, katılmak istediği etkinliği seçerek kayıt formunu doldurur. Kayıt bilgileri backend tarafına iletilir.

### 2. Kontenjan Kontrolü

Backend, kullanıcının kayıt isteğini işlemeden önce etkinliğin mevcut kontenjanını kontrol eder.

Etkinliğin kapasitesi dolmuşsa yeni kayıt isteği kabul edilmez.

### 3. Benzersiz Bilet Oluşturma

Kayıt işlemi başarıyla tamamlandığında kullanıcıya özel benzersiz bir bilet belirteci (token) oluşturulur.

Bu belirteç, ilgili biletin tanımlanması ve QR kodunun oluşturulması için kullanılır.

### 4. QR Kod ile Bilet Doğrulama

Etkinlik girişinde katılımcının QR kodu okutulur. QR koddan elde edilen bilet bilgisi doğrulama API'sına gönderilir.

Backend aşağıdaki kontrolleri gerçekleştirir:

- Biletin sistemde kayıtlı olup olmadığı.
- Biletin geçerli bir etkinliğe ait olup olmadığı.
- Biletin daha önce kullanılıp kullanılmadığı.
- Biletin giriş için geçerli durumda olup olmadığı.

Bilet geçerliyse giriş işlemi onaylanır ve biletin durumu güncellenir. Daha önce kullanılmış bir biletin tekrar kullanılmasına izin verilmez.

## Dağıtım (Deployment)

### Frontend – Vercel

Frontend, GitHub deposunun Vercel'e bağlanmasıyla dağıtılabilir.

Dağıtım sırasında gerekli derleme ayarları ve backend API adresi yapılandırılmalıdır.

### Backend – Docker

Backend ve veritabanı Docker konteynerleri üzerinden çalıştırılabilir.

Uygulamanın internet üzerinden erişilebilir olması için backend'in HTTPS destekleyen, internete açık bir sunucuda barındırılması gerekir.

## Güvenlik Yaklaşımı

EventPass geliştirilirken bilet doğrulama ve veri güvenliği konularına önem verilmektedir.

Sistemde hedeflenen güvenlik önlemleri şunlardır:

- Her bilet için benzersiz token oluşturulması.
- Bilet doğrulama işlemlerinin backend tarafında gerçekleştirilmesi.
- Kontenjan kontrollerinin sunucu tarafında yapılması.
- Aynı biletin birden fazla kez kullanılmasının engellenmesi.
- Veritabanı işlemlerinin kontrollü yürütülmesi.
- Hassas bilgilerin ortam değişkenleri üzerinden yönetilmesi.

## Proje Katkısı

Projeye katkıda bulunmak isteyen geliştiriciler aşağıdaki adımları izleyebilir:

1. Depoyu fork edin.
2. Yeni bir geliştirme dalı oluşturun.
3. Değişikliklerinizi gerçekleştirin.
4. Pull request gönderin.

## Lisans

EventPass, eğitim ve uygulama geliştirme amacıyla hazırlanmış bir projedir.
