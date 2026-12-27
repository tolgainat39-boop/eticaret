# Modüler e-ticaret altyapısı

PHP 8.4 ve Laravel 13 tabanlı, mağaza başına ayrı kurulum hedefleyen proje. Geliştirme ve kabul durumu [ROADMAP.md](ROADMAP.md) içinde, bağlayıcı kapsam [ana şartnamede](E-Ticaret-Ana-Proje-Sartnamesi.md) yer alır.

## Yerel başlatma

PHP 8.4, Composer 2, Node.js 24 ve npm gerekir. MySQL 8.4 CI hedefidir. Yerel ilk akış PHP'nin PDO SQLite uzantısıyla da çalışır. MySQL için PDO MySQL uzantısı gerekir. PHP'de ayrıca OpenSSL, mbstring, DOM/XML ve cURL eklentilerini etkinleştirin.

Temiz bir checkout içinde aşağıdaki komutları çalıştırın. İkinci başlatmada mevcut `.env` ve uygulama anahtarını koruyun.

```bash
composer install
npm ci
npm run build
(umask 077; test ! -e .env && cp .env.example .env)
php artisan key:generate
touch database/database.sqlite
```

Yerel `.env` değerlerini aşağıdaki gibi ayarlayın. `DB_DATABASE` değerini örnekteki yorumla birlikte kopyalamayın.

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=sqlite
DB_DATABASE=/tam/proje/yolu/database/database.sqlite
MAIL_MAILER=log
SESSION_SECURE_COOKIE=false
```

```bash
php artisan migrate
php artisan store:create-owner sahibin-adresi@example.org
php artisan serve --host=127.0.0.1
```

`/login` üzerinden sahip hesabıyla giriş yapın. Hesap sayfasından e-posta doğrulaması isteyin. Yerel `log` taşıyıcısı bağlantıyı yalnızca yerel Laravel loguna yazar. İki adımlı doğrulamayı kurup kurtarma kodlarını saklayın ve tekrar giriş yapın. `/admin` üzerinden mağaza adını, herkese açık iletişim e-postasını ve yeni kayıt iznini yönetin. Kayıtların kapatılması mevcut kullanıcıların girişini etkilemez.

Üretim dağıtım gereksinimleri ve bu aşamada henüz doğrulanması gereken işler için [INSTALL.md](INSTALL.md) ve [ROADMAP.md](ROADMAP.md) dosyalarına bakın.

## Kontroller

```bash
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=512M
composer audit --locked
npm audit
npm run build
```

Testler yerelde varsayılan olarak bellek içi SQLite kullanır. GitHub Actions ayrı MySQL 8.4 test veritabanı kullanır. Testleri mağaza veritabanına yönlendirmeyin.

## Mağaza kimliği ve sipariş alma

Yönetim panelinde **Mağaza ayarları** sayfasından firma ve iletişim bilgilerini, logo, kare PNG sekme simgesi, renk paleti ve mağaza koşullarını düzenleyin. Dolu koşul metinleri mağazanın alt bilgisinde yayınlanır.

**Sipariş ayarları** sayfasında sabit kargo bedeli ve isteğe bağlı ücretsiz kargo sınırı tanımlanır. Firma bilgileri ile satış, teslimat, iade ve gizlilik metinleri girildikten sonra kapıda ödeme açılabilir. Siparişler Türkiye içi il ve ilçe alanlarını kullanır. Kargo ve tahsilat durumları yönetim panelinde izinli kullanıcı tarafından kaydedilir. Harici ödeme ve taşıyıcı entegrasyonları ile vergi/fatura kabul durumları [ROADMAP.md](ROADMAP.md) içindedir.

**Katalog → Düzenle → Ürün görsellerini yönet** sayfasında ürün başına sekiz JPG, PNG veya WebP dosyası yüklenebilir. Görselleri açıklayabilir, kapak seçebilir veya aynı ürünün varyasyonuna bağlayabilirsiniz. Ürün yayına alındığında fotoğraflar katalog, ürün detayı ve sepette görünür.

## Havale ve iade

**Yönetim → Sipariş ayarları** altında mağaza sahibi banka kaydından doğruladığı ticari hesabı ekleyebilir. Havale siparişinde alıcı hesabı ve son ödeme zamanı gösterilir. Finans, banka hareketini teyit ettikten sonra sipariş tutarını ve işlem referansını kaydeder. Vadesi geçen ödenmemiş havale stoklarını bırakmak için sunucuda Laravel zamanlayıcısını her dakika çalıştırın.

Teslim edilmiş ve ödenmiş sipariş için müşteri iade talebi açabilir. Sipariş ekibi ürünü teslim alır ve yeniden satışa uygun adedi stoklara ekler. Finans, müşteriye yapılan ödemenin tutarını ve banka veya kasa işlem numarasını kaydeder.

**Katalog → Kategoriler** ekranından üst kategori seçerek alt dallar oluşturabilir ve taşıyabilirsiniz. Katalogda bir üst kategori seçildiğinde alt dalların ürünleri de sonuçlara girer. Fiyat aralığı ve stok birlikte seçildiğinde aynı varyasyonun iki koşulu da karşılaması gerekir.

**Yönetim → Kuponlar** altında sabit tutar, yüzde veya ücretsiz kargo kuponu tanımlanabilir. Hesap başına limitli ya da kişiye atanmış kodlar giriş gerektirir. Ürün indirimi kargo bedeline uygulanmaz. Ücretsiz kargo eşiği indirim öncesi ürün toplamını kullanır.

Kuponu SKU veya kategoriyle sınırlayabilirsiniz. Kategoriler alt kategorilerini kapsar ve hariç kuralları önceliklidir. Alt ve üst tutar sınırları indirim öncesi sepet ürün toplamına uygulanır. Asgari ürün adedi ve ürün indirimi uygun kalemler üzerinden hesaplanır. İlk sipariş kuponu için üye girişi gerekir. Bekleyen sipariş hakkı ayırır ve sipariş iptal edilirse hak yeniden kullanılabilir. **Yönetim → Müşteri grupları** altında üyelikleri düzenleyip kuponu bir gruba bağlayabilirsiniz. Üyelik sipariş sırasında tekrar denetlenir. Etkin bir kuponun düzenleme sayfasından en fazla 100 tek kullanımlık kod üretilebilir. **Kuponlar → Toplu üretilen kuponlar** sayfasından parola onayıyla CSV indirilebilir.

Birlikte kullanım izni olan en fazla beş kupon eklenebilir. Sepette en fazla bir kargo kuponu bulunabilir. Ürün indirimleri girilme sırasıyla uygun kalemlerin kalan bedeline uygulanır.
