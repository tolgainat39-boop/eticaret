# Proje hafızası

Bağlayıcı kapsam [ana şartname](E-Ticaret-Ana-Proje-Sartnamesi.md), görev ve kanıt [ROADMAP.md](ROADMAP.md), kararlar [ARCHITECTURE.md](ARCHITECTURE.md).

## Güncel durum

- Aşama A açık. Laravel 13 ve Vite kilitleri, MySQL CI tanımı ve mağaza kimlik temeli hazır. İlk sahibi CLI oluşturur. Sahip e-posta doğrulaması ve Fortify 2FA ile yönetim alanına erişir.
- Mağaza adı, iletişim e-postası ve yeni müşteri kaydı admin panelinden yönetilir. Kayıt ayarı hem menüde hem HTTP rotalarında kullanılır. Ayar değişikliği denetim kaydı üretir.
- Rol/izin altyapısı ve sahip yönetimli ekip ekranı hazır. Modül bağımlılıkları ve güvenli web kurulum başlangıcı açık. Canlı SMTP ve Plesk kabulü henüz açık. B–G kapsamı ve testleri ROADMAP.md içinde duruyor.
- Kategori, ürün, varyasyon, stok hareketi, katalog araması, üye/misafir sepeti ve ürün SEO başlangıcı hazır. Kalan kabul ve altı görsel geliştirme raporunda.
- CLI kurulum betiği ve DB ön denetimi hazır. Temiz SQLite kurulumu ve tekrar çalıştırma doğrulandı. Dağıtım paketi için `scripts/build-release.sh` ve `release-package.yml` kullanılır. Gerçek Plesk, web sihirbazı, güncelleme ve Release yayını açık.
- Mağaza profili ve tema ayarları, koşul sayfaları ve kapıda ödeme yolu tamamlandı. Kalan sipariş işi harici ödeme, iade ve kargo adaptörleridir. Son test ve görseller geliştirme raporunda.
- Ürün medyası, varyasyon görselleri, ortak mağaza menüsü ve sepet kargo özeti hazır. Güncel ekran görüntüleri geliştirme raporunda.
- Havale/EFT, süre sonu stok iadesi, müşteri iade talebi ve mali iade kaydı, sipariş CSV çıktısı ve marka filtresi eklendi. Kart ve harici sağlayıcı kabulü açık.
- Kupon altyapısı, müşteri ataması, sınırlar ve sipariş indirimi hazır. Eşzamanlı son kullanım hakkı MySQL ile doğrulandı. SKU ve kategori kapsamı, uygun adet ve üst sepet sınırı eklendi. Kurallar için `ApplyCoupon.php`, yönetim için `CouponAdminController.php`, sepet ve sipariş doğrulaması için `CheckoutTest.php` dosyalarına bak. İlk sipariş kuponu kayıtlı hesabın iptal edilmemiş siparişlerini denetler. Manuel müşteri grupları ve grup kuponları için `CustomerGroupController.php` ve `ApplyCoupon.php` dosyalarına bak. Toplu tek kullanımlık kod üretimi ve parola onaylı CSV için `CouponBatchController.php` dosyasına bak. Kupon filtreleri ve seçili kodları durdurma için `CouponAdminController.php` dosyasına bak. Birleştirilebilir kuponların hesabı `ApplyCoupon.php` içinde, sipariş kayıtları `order_coupons` tablosunda. Hediye çeki bakiye defteri `app/Domain/GiftCards/` altında. Yönetim, sepet ve ödeme entegrasyonu, kural tabanlı segmentler ve gelişmiş kampanyalar açık.
- 22 depo becerisi `.agents/skills/` altında. Yeni görev için yalnız eşleşen beceriyi ve gerekiyorsa onun referansını aç. `python3 .agents/scripts/validate-skills.py` ile paketi doğrula.

## Yeniden giriş noktaları

| İş | Başlangıç dosyası |
| --- | --- |
| Storefront ve admin rotaları | `routes/web.php` |
| Giriş, sıfırlama, doğrulama, 2FA | `app/Providers/FortifyServiceProvider.php`, `config/fortify.php` |
| İlk sahip ve admin ayarları | `app/Console/Commands/CreateOwner.php`, `app/Http/Controllers/StoreSettingsController.php` |
| Katalog ve sepet | `app/Domain/Catalog/`, `app/Domain/Cart/`, `tests/Feature/CatalogAndTeamTest.php`, `tests/Feature/CartTest.php` |
| Profil ve sipariş | `app/Domain/Store/UpdateStoreProfile.php`, `app/Domain/Orders/CashOnDelivery.php`, `tests/Feature/StoreProfileTest.php`, `tests/Feature/CheckoutTest.php` |
| Şema ve test | `database/migrations/2026_01_01_000000_create_store_foundation.php`, `tests/Feature/FoundationTest.php` |
| Ortak arayüz | `resources/views/components/`, `resources/css/app.css` |
| Yerel başlatma ve CI | `README.md`, `.github/workflows/ci.yml` |
