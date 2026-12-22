# Geliştirme raporu

## Havale, iade ve marka teslimi

Ticari hesap ayarı, siparişe özgü havale talimatı, stok rezervasyonu süresi, yetkili banka teyidi, kısmi iade, sipariş filtreleri ve CSV çıktısı tamamlandı. Marka yönetimi ve mağaza filtresi eklendi.

Chromium akışı ayrı test mağazasında havale ayarından CSV çıktısı, sevk, teslim ve kısmi iade kaydına kadar geçti. Görsellerde test verisi kullanıldı. Gerçek ödeme yapılmadı.

- [Havale talimatları](evidence/payment-returns/01-havale-talimatlari.png)
- [Yönetim iade ekranı](evidence/payment-returns/02-yonetim-kismi-iade.png)
- [Müşteri iade durumu](evidence/payment-returns/03-musteri-iade-durumu.png)


## Güncel mağaza arayüzü

Ana sayfa, üst menü, ürün liste ve detay sayfaları ve sepet aynı tema paletini kullanır. Yönetimden yüklenen fotoğraflar ürün kartı, galeri, varyasyon, paylaşım ve sepetle bağlantılıdır. Katalogda ürün adı ve SKU araması, kategori, stok ve fiyat sıralaması vardır. Sepet, güncel kargo ücretini ve ücretsiz kargo eşiğini gösterir.

| Ekran | Görsel |
| --- | --- |
| Fotoğraflı ana sayfa | [PNG](evidence/storefront-v3/00-ana-sayfa.png) |
| Katalog filtre ve sıralama | [PNG](evidence/storefront-v3/01-magaza-katalog.png) |
| Mobil ürün detayı | [PNG](evidence/storefront-v3/02-mobil-urun.png) |
| Yönetim ürün görselleri | [PNG](evidence/storefront-v3/04-admin-urun-gorselleri.png) |
| Mobil sepet ve kargo özeti | [PNG](evidence/storefront-v3/06-mobil-sepet.png) |
| Mobil menü | [PNG](evidence/storefront-v3/10-mobil-menu.png) |

Görseller çalışan uygulamadan alındı. Örnek seramik fotoğrafı ekran doğrulaması için üretildi ve ayrı test mağazasına yüklendi.

PHP 8.4 üzerinde SQLite ve MySQL 8.4 ile ayrı ayrı **22 test ve 329 doğrulama** geçti. Pint, Larastan, Vite ve 22 beceri denetimi başarılı. Chromium'da mobil menü, ürün ve sepet ile yönetimden görsel yükleme ve kapıda ödeme/sipariş akışı doğrulandı. Harici entegrasyonlar ve diğer açık iş alanları [yol haritasında](../ROADMAP.md) izleniyor.


## Bir önceki teslim

Mağaza kimliği, firma ve iletişim bilgileri, logo, sekme simgesi, renk paleti, duyuru ve dört politika metni admin panelinden düzenlenebilir. Katalog, iletişim ve yeni ana sayfa aynı mağaza kimliğini kullanır. Metinler gerçek ayarlardan ve katalog kayıtlarından gelir.

Kapıda ödeme yöntemi yönetici tarafından açılabilir. Misafir/üye formu, sabit kargo bedeli ve ücretsiz kargo alt sınırı, stok kontrolü, sipariş kaydı, misafir oturumu ve üye sipariş geçmişi çalışır. Yönetimden sevk, teslim, tahsilat ve sevk öncesi iptal kaydedilir. Eski stok bilgisiyle yapılan katalog kaydı reddedilir.

SQLite ve MySQL 8.4 ayrı ayrı **19 test ve 279 doğrulama** geçti. Pint, Larastan ve üretim Vite derlemesi geçti. Chromium'da yüklenen logo/favikon, renk paleti, şirket bilgileri ve misafir siparişten yetkili sevk/teslim/tahsilata kadar akış çalıştırıldı.

### Yeni ekran görüntüleri

Görseller çalışan uygulamadan alındı. Kullanılan mağaza, ürün ve sipariş kayıtları ayrı yerel test veritabanına aittir.

- [Mağaza ana sayfası](evidence/brand-checkout/00-ana-sayfa.png)
- [Katalog](evidence/brand-checkout/01-magaza-katalog.png)
- [Mobil ürün](evidence/brand-checkout/02-mobil-urun.png)
- [Yönetim kataloğu](evidence/brand-checkout/03-admin-katalog.png)
- [Ürün düzenleme](evidence/brand-checkout/04-admin-urun.png)
- [Mağaza ayarları](evidence/brand-checkout/05-magaza-ayarlari.png)
- [Mobil sepet](evidence/brand-checkout/06-mobil-sepet.png)
- [Firma bilgileri](evidence/brand-checkout/07-firma-bilgileri.png)
- [Mobil sipariş formu](evidence/brand-checkout/08-siparis-formu.png)
- [Sipariş durumu](evidence/brand-checkout/09-siparis-onayi.png)

**Nihai kabul açık.** Kart ve havale adaptörleri, webhook, kısmi iade, gerçek taşıyıcı, faturalama, diğer modüller ve gerçek Plesk doğrulamaları yol haritasında açık.

## Önceki teslim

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
