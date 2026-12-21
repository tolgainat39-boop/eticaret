# Geliştirme raporu

**Durum:** Uygulama geliştirme aşamasında. Şartnamenin nihai kabulü açık.

## Bu teslimde çalışan akışlar

- Sahip, doğrulanmış bir hesaba yönetim rolü atayabilir veya yetkiyi geri alabilir. Rol değişiklikleri aktör, hedef ve önceki/yeni rol ile kaydedilir. Yönetim oturumlarına 2FA, kritik sayfalara parola onayı uygulanır.
- Katalog yetkisi olan hesap kategori açabilir, adını değiştirebilir, ürün ve varyasyon kaydedebilir, ürünü yayınlayabilir veya arşivleyebilir. Stok güncellemeleri varyasyon hareketi oluşturur. Salt okunur rolün yazma isteği reddedilir.
- Ziyaretçi yayındaki ürünleri kategori, ad ve SKU ile bulabilir. Ürün sayfası varyasyon fiyatını ve stok durumunu gösterir.
- Misafir veya üye sepete ekleyebilir, adet güncelleyebilir ve satır çıkarabilir. Üye ve misafir sepeti birleştirilir. Ara toplam güncel fiyat ve satın alınabilir satırlar üzerinden sunucuda hesaplanır.
- Ürün canonical, Open Graph, JSON-LD, XML sitemap ve dinamik robots.txt uçları çalışır. Canlı reklam entegrasyonları ve gelişmiş SEO alanları açıktır.

## Ekran görüntüleri

Chromium'da çalışan uygulamadan, ayrı yerel test veritabanında arayüz üzerinden oluşturulan doğrulama kayıtlarıyla alındı. Bu kayıtlar üretim seed'i, kurulum paketi veya uygulama verisi olarak dağıtılmıyor.

| Ekran | Görsel |
| --- | --- |
| Masaüstü mağaza kataloğu ve SKU araması | [PNG](evidence/01-magaza-katalog.png) |
| Mobil ürün ve varyasyonlar | [PNG](evidence/02-mobil-urun.png) |
| Yönetim kataloğu | [PNG](evidence/03-admin-katalog.png) |
| Ürün düzenleme ve stok hareketi | [PNG](evidence/04-admin-urun.png) |
| Mağaza ayarları | [PNG](evidence/05-magaza-ayarlari.png) |
| Mobil sepet | [PNG](evidence/06-mobil-sepet.png) |

## Doğrulama

PHP 8.4 üzerinde SQLite ve MySQL 8.4 ile ayrı ayrı 13 test ve 166 doğrulama geçti. Üretim varlık derlemesi, Pint, Larastan ve beceri denetimi geçti. Chromium'da 1280 px ve 390 px genişliklerinde yönetim erişimi, iki varyasyonlu ürün oluşturma, stok geçmişi, SKU araması, mobil ürün ve sepet ekleme/güncelleme/çıkarma akışları çalıştırıldı. MySQL 8.4 doğrulaması GitHub Actions iş akışına dahil. CLI kurulum betiği temiz SQLite veritabanında çalıştırıldı. İkinci çalıştırmada APP_KEY değişmedi ve yeni migration uygulanmadı. Tanınmayan veritabanının ön denetimde reddedildiği doğrulandı.

## Açık kabul maddeleri

Aşama A'da modül bağımlılıkları, mağaza dil ve para birimi ayarları ve kilitli web kurulum başlangıcı açık. Aşama B'de kategori hiyerarşisi, marka, dinamik nitelikler, medya, yorumlar ve tema araçları tamamlanacak. Aşama C'de checkout, stok rezervasyonu, sipariş, ödeme, kargo, iade ve kupon kabulü açık. Bildirim, otomasyon, rapor, pazarlama, yapay zekâ, performans, paket ve bağımsız mağaza kabulü sonraki aşamalarda izleniyor.

Canlı ödeme ve posta doğrulaması için yapılandırılmış sağlayıcı test hesapları gerekir. Gerçek Plesk kurulum/güncelleme ve geri yükleme ile iki mağaza izolasyonu henüz doğrulanmadı. Tüm 17 başlığın bağımlılıkları ve kabul kriterleri [ROADMAP.md](../ROADMAP.md) içindedir.
