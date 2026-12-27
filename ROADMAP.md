# Geliştirme ve kabul planı

Kaynak [ana şartnamenin](E-Ticaret-Ana-Proje-Sartnamesi.md) 01–17 bölümleridir. Tablodaki kabul özeti, ilgili bölümün tüm maddeleri ve alt başlıklarıyla birlikte uygulanır. Bir bölüm ancak tüm zorunlu kontroller kanıtlandığında kapanır.

| Bölüm | Aşama ve bağımlılık | Teslim ve kabul |
| --- | --- | --- |
| 01 | B–E. Katalog, tema, sepet, izinler | Sayfalar, arama/öneri, filtre/sıralama, koleksiyonlar, tercih ve yaş kontrolü. Mobil/masaüstü aramadan satın alma, kapalı özellikte görünüm ve rota denetimi |
| 02 | B–E. Varyasyon, medya, sipariş ve bildirim | Galeri, seçenek, yorum/moderasyon, öneriler, stok/fiyat uyarısı ve SEO. Varyasyon tutarlılığı, stoksuz satın alma engeli, sunucu fiyatı |
| 03 | C. Kimlik, katalog, stok, kupon | Misafir/üye sepet ve ödeme, adres/sözleşme, ödeme/kargo adaptörleri, durumlar, rezervasyon, takip, iade ve yeniden ödeme. İmza doğrulama, tekrar, eşzamanlılık, geçersiz kupon ve erişim testleri |
| 04 | C–E. Ödeme, kupon, bildirim ve analitik | Paket/kademe, kargo eşiği, sadakat, davet, öneri, zamanlama ve performans. Sınır, çakışma ve tekrar testleri |
| 05 | A–F. İlgili modüller | Yetkili özet ve menüler, katalog/aktarım, sipariş/finans, müşteri/veri talepleri, tasarım/içerik. Kodsuz yönetim, rol engeli, takip edilebilir toplu işlem |
| 06 | E. Sipariş, maliyet, izin ve olaylar | Canlı süre aşımı, kaynak/UTM, satış ve maliyet raporları, filtre/çıktı, atribüsyon. Gerçek siparişle tutarlılık ve tekilleştirme |
| 07 | E. Katalog/içerik, izin ve doğrulanmış ödeme | Meta/canonical, 301, sitemap/robots, paylaşım, yapılandırılmış veri, feed ve reklam sağlayıcıları. İzin reddi, fiyat/stok uyumu ve benzersiz satın alma dönüşümü |
| 08 | D. Sipariş olayları, tercihler, kuyruk | E-posta/SMS/Telegram/WhatsApp, şablon, kurallar, görevler. Gerçek test gönderimi, tekrar deneme, tekilleştirme, yetkili yönetim |
| 09 | A/C/F/G. Kimlik, finans ve operasyon | 2FA, rol ve politika, yükleme/dış kaynak denetimi, maskeli audit, ek doğrulama, sağlık, yedek ve veri hakları. Yetki, güvenli varsayılan, sır sızıntısı ve geri yükleme kontrolleri |
| 10 | F. Katalog, analitik, izin ve kuyruk | İçerik/çeviri, arama/öneri/asistan, tahmin, kota, maliyet ve insan onayı. Kapalı modülde temel akış, açık modülde taslak ve hata/kota görünümü |
| 11 | B–G. Temel mağaza akışları | Medya, cache, CDN, build, indeks, arka plan işleri ve ölçüm. Sorgu, yük, mobil taşma ve erişilebilirlik kontrolleri |
| 12 | A–F. Ayar, izin ve alan sözleşmeleri | Modül merkezi, bağımlılık/yapılandırma kontrolü, tema ayrımı. Aç/kapa, arka uç koruması ve verinin korunması |
| 13 | D. Sepet/sipariş, kupon, SMTP, izin | Altı yönetim menüsü, terk sepet, ödenmemiş sipariş, kural, editör ve raporlar. Tekli/seçili/filtreli gönderim, güvenli bağlantı ve kişisel kupon. Ödeme, iptal, izin iptali, hata, limit ve çakışma testleri |
| 14 | C–D. Fiyat, stok, müşteri ve ödeme | Kupon kapsamı/limit, rezervasyon ve kullanım geçmişi, ayrı hediye çeki defteri. Süre, kimlik, tutar, stok değişimi ve eşzamanlı tüketim testleri |
| 15 | A/G. Çalışma zamanı, kimlik, testli uygulama | Güvenli /install, dört CLI betiği, sürüm paketi, Plesk ve admin güncelleme. Temiz ve tekrarlı kurulum, yükseltme, veri koruma, hata ve geri dönüş |
| 16 | A/G. Ayar, kurulum ve yedek altyapısı | Mağaza başına domain, DB, anahtar, medya, görev, SMTP ve entegrasyon. Domain değişimi ve iki mağazada tema/ürün/ödeme/bildirim/yedek/güncelleme izolasyonu |
| 17 | A–G. Her teslim | Zorunlu belgeler, lock, CI, test ve release. Birim, HTTP, gerçek DB, tarayıcı, erişilebilirlik, yük ve dağıtım kanıtı |

## Uygulama sırası

- [ ] A. Belgeleri oluştur, PHP/Laravel/Vite kilitlerini ve CI'ı kur, DB doğrula, kimlik/2FA ve rolleri uygula, mağaza ve modül ayarlarını tamamla, güvenli kurulum başlangıcını hazırla.
- [ ] B. Katalog/yayın ve stok hareketi, varyasyon/medya, admin CRUD, tema ve içerik temeli, mağaza liste/detay/arama ve müşteri etkileşimleri.
- [ ] C. Fiyatlandırma, kupon ve hediye çeki, sepet birleştirme, checkout, rezervasyon, sipariş/ödeme/kargo, iade ve finans yönetimi.
- [ ] D. Olay ve gönderim altyapısı, pazarlama izinleri, sepet/sipariş kurtarma, kampanya, sadakat ve davet.
- [ ] E. SEO/feed ve reklam, canlı ziyaretçi/rapor, yeniden denenebilir katalog aktarımı.
- [ ] F. Yapay zekâ, gelişmiş tema araçları, performans ölçümü, güvenlik, sağlık ve sistem araçları.
- [ ] G. Paket ve GitHub Release, web/CLI kurulum, yedek/geri yükleme, yükseltme, Plesk ve ikinci mağaza kabulü.

## Yük ve erişilebilirlik kabulü

Test ortamında 10.000 ürün, 50.000 varyasyon, 100.000 sipariş ve 30 eşzamanlı gezinti oturumuyla ana sayfa, kategori, ürün, sepet ve ödeme özeti ölçülür. İlk hedefler sunucu yanıtı p95 için gezinmede 500 ms, sepet/ödeme özetinde 900 ms ve beklenmeyen hata oranı %1 altıdır. Donanımı, veri kümesini, önbellek durumunu, sorgu sayılarını ve tarayıcı koşullarını kaydet. Küçük/büyük liste sorgusu karşılaştırmasında N+1 oluşmamalı. Mobil ve masaüstünde taşma, klavye kullanımı ve kritik erişilebilirlik sorunları denetlenir.

## İlerleme ve test kayıtları

- Başlangıç: `main` dalı `581be75`, şartnamenin 379 satırı ve 17 numaralı bölümü okundu. Kaynak kod, bağımlılık kilidi veya mevcut test bulunmadı.
- A: Üç başlangıç belgesi oluşturuldu. Uygulama ve aşama kabul testleri bekliyor.
- A tamamlanan işler: PHP 8.4, Laravel 13, Composer/npm lock, derlenmiş Blade/Tailwind/Alpine, GitHub Actions MySQL 8.4 iş akışı. Sahip CLI, müşteri kaydı, doğrulama, parola sıfırlama, giriş hız sınırı, sahip 2FA, admin ayarları ve denetim kaydı.
- A testleri: PHP 8.4.27 ile `php artisan test` SQLite ve MySQL 8.4 üzerinde ayrı ayrı 6 test ve 75 doğrulama. `vendor/bin/pint --test`, `vendor/bin/phpstan analyse --no-progress --memory-limit=512M` ve üretim Vite derlemesi geçti. Composer ve npm denetiminde bilinen açık bildirilmedi. Composer doğrulaması lisans alanı eksikliği uyarısıyla geçti.
- §17 becerileri: 22 proje becerisi, proje hafızası, hedefli arama ve hedefli test betikleri eklendi. 22 beceri OpenAI quick_validate ve depo doğrulamasından geçti. Arama betiği hedefli eşleşmeleri döndürdü, hedefli Laravel testi 1 test ve 5 doğrulamayla geçti.
- A tarayıcı smoke: Chromium 375 px müşteri kaydı ve 1440 px sahip 2FA kurulumu, kurtarma koduyla giriş, parola onayı ve ayarın mağaza sayfasına yansıması geçti. İlk denemelerde bulunan 2FA hesap görünümü ve ortak hız sınırı çakışması giderildi.
- GitHub Actions ilk temiz klonda boş tests/Unit dizinini bulamadı. PHPUnit tanımı mevcut Feature dizinine göre düzeltildi.
- A açık kabul: Ayrıntılı rol ve izin matrisi, mağaza dili/para birimi ve modül bağımlılıklarının tamamı, güvenli web kurulum başlangıcı. Gerçek SMTP ve Plesk doğrulaması bekliyor.

### Mağaza, katalog ve sepet teslimi

- **A / 05.1, 09, 12:** Sahip, yönetici, katalog, sipariş, finans, destek, pazarlama, salt okunur ve müşteri rolleri tanımlandı. Mevcut özelliklerin gate denetimi, ekip ekranı, parola onayı, personel 2FA ve rol denetim kaydı hazır. Sipariş/finans/destek/pazarlama hakları ilgili alan rotaları geliştikçe tanımlanacak. Web sihirbazı ve modül bağımlılıkları açık.
- **B / 01, 02, 05.2, 11:** Düz kategori, katalog yönetimi, yayın/arşiv, ürün ve varyasyon fiyatı, SKU, stok/audit, mağaza araması ve kategori filtresi hazır. Hiyerarşi, marka, medya, özel nitelikler ve ileri ürün etkileşimleri açık.
- **C / 03:** Misafir/üye sepeti, sepet birleşimi, fiyat/stok yeniden okuma ve adet işlemleri hazır. Checkout, para transferi/kart/kargo adaptörleri, rezervasyon, sipariş finans kayıtları ve iadeler açık.
- **E / 07:** Ürün canonical, Open Graph, ürün fiyat/stok JSON-LD, ürün sitemap ve robots başlangıcı hazır. Düzenleme ekranı, yönlendirme, indeks ayarı, dil, feed ve reklam sağlayıcıları açık.
- **Doğrulama:** PHP 8.4 SQLite ve MySQL 8.4 ayrı ayrı 13 test/166 doğrulama. Üretim build, Pint, Larastan ve 22 beceri kontrolü geçti. Chromium 1280 px ve 390 px ile katalog yönetimi, stok hareketleri, SKU araması, ürün ve sepet doğrulandı. Altı ekran görüntüsü ve kalan şartname kapsamı [geliştirme raporunda](docs/gelistirme-raporu.md).
- **A/G / 15.3:** PHP 8.4 CLI kurulum betiği, mağaza DB ön denetimi ve eşzamanlı kurulum kilidi eklendi. Temiz yerel veritabanına kurulum geçti, ikinci çalıştırma aynı APP_KEY ile migration yapmadan geçti ve yabancı tablo içeren test veritabanı değiştirilmeden reddedildi. Web sihirbazı, gerçek Plesk, yedek, geri yükleme ve güncelleme kabulü açık.

### Yönetilebilir mağaza kimliği ve kapıda ödeme

- **A/B/F / 01, 05.5, 07, 12:** Yönetimden mağaza adı, sekme başlığı, ana sayfa başlığı/tanıtımı, duyuru, firma unvanı, adres, e-posta, telefon, vergi dairesi, 10 haneli firma VKN, logo, kare PNG sekme simgesi ve üç renk paleti değiştirilebilir. Logo ve simge kaldırılabilir. Satış, teslimat, iade ve gizlilik metinleri kayıt sonrası bağımsız sayfalarda ve mağaza alt bilgisinde yer alır. Sayfa düzenleyici ve tema sürümleri açık.
- **C / 03, 05.3, 09:** Kapıda ödeme mağaza ayarlarından varsayılan kapalı başlar. Firma verileri ve dört politika yoksa etkinleşmez. Misafir ve üye siparişleri, sabit kargo/ücretsiz kargo sınırı, sunucu fiyat ve stok kontrolü, tekil sipariş anahtarı, erişim denetimli takip, yönetimden sevk/teslim/tahsilat ve sevk öncesi stok iadeli iptal çalışır. Ödeme, sevk ve sipariş durumları ayrıdır. Kart/webhook, havale, kısmi iade, vergi motoru, taşıyıcı ve resmi fatura entegrasyonu açık.
- **Doğrulama:** PHP 8.4, SQLite ve MySQL 8.4 ile ayrı ayrı 19 test ve 279 doğrulama. Chromium 1280/390 px üzerinde gerçek form ve kayıtlarla görsel yükleme, tarayıcı başlığı, palet, iletişim, stok, sepet, kapıda ödeme, sevk ve tahsilat kontrol edildi. [Yeni ekran görüntüleri](docs/evidence/brand-checkout/) ve [geliştirme raporu](docs/gelistirme-raporu.md). Canlı ödeme/kargo ve gerçek Plesk kabulü yapılmadı.

### Mağaza gezinmesi, ürün medyası ve sepet

- **B / 01, 02, 05.2:** Katalogda JPG/PNG/WebP yükleme, alt metin, kapak seçimi, varyasyon görseli ve kaldırma eklendi. Taslak ve arşiv ürün medyası anonim erişime kapalı. Galeri, büyütme, dinamik varyasyon fiyatı ve stoku, aynı kategoriden ürün önerisi ve ürün paylaşım görseli hazır. Video ve tam galeri sıralaması açık.
- **B/F / 01, 11:** Fotoğraflı ana sayfa, aktif mobil ve masaüstü menüler, SKU araması, fiyat sıralaması ve stok filtresi hazır.
- **C / 03, 04:** Sepet satırlarında görsel ve ürün bağlantısı, başlıkta oturuma bağlı miktar, adet ayarı, kargo özeti ve ücretsiz kargo eşiğine kalan tutar eklendi. Kargo ve stok denetimi checkout ile aynı kurallara bağlıdır.
- **Doğrulama:** SQLite ve MySQL 8.4 ayrı ayrı 22 test ve 329 doğrulama. Pint, Larastan ve Vite derlemesi başarılı. Chromium'da 1280/390 px ile fotoğraf yükleme, filtre/sıralama, mobil menü, varyasyon, sepet ve kapıda ödeme/sevk/tahsilat doğrulandı. [Geliştirme raporu ve görseller](docs/gelistirme-raporu.md).

### Havale, iade ve katalog markaları

- **C / 03, 05.3, 09:** Mağaza sahibi, doğrulanmış ticari hesabı havale/EFT için kaydedebilir. Sipariş anındaki talimatlar şifreli saklanır. Geçerli tutar ve tekil banka referansı finance onayından sonra sevk mümkün olur. Bekleyen havale için 48 saatlik süre, zamanlayıcı ve tek seferlik stok iadesi eklendi.
- **C / 03, 05.3:** Müşteri sipariş satırı için iade talebi açabilir. Yetkili ekip teslim alınan sağlam adedi stoka ekleyebilir. Finans, haricen yapılan iadeyi işlem referansıyla kaydeder. Kısmi ve tam iade tutarları, satın alınan adet ile ürün ve kargo toplamlarıyla sınırlanır. İade ödemesi banka veya kasa işlemi olarak yapılır.
- **05.3 / E:** Sipariş numarası, tarih, ödeme, sevk ve sipariş durumu filtreleri ile kişisel verileri içermeyen, finans yetkili CSV çıktısı tamamlandı.
- **B / 01, 05.2:** Marka oluşturma/düzenleme, ürüne marka atama, marka filtresi, marka araması ve ürün yapılandırılmış verisinde marka eklendi.
- **Açık kabul:** Kart ve servis webhook'ları, gerçek taşıyıcı, vergi/fatura, otomasyonlar, web kurulum ve gerçek Plesk. Havale banka hareketi bağımsız olarak teyit edilmelidir. Vadesi geçtikten sonra gelen para için müşteri hizmetleri ve finans mutabakatı gerekir.
- **Doğrulama:** PHP 8.4 ile SQLite ve MySQL 8.4 üzerinde ayrı ayrı 27 test ve 447 doğrulama. Pint, Larastan ve Vite geçti. Chromium'da havale, CSV, tahsilat, teslim ve kısmi iade doğrulandı.

### Alt kategori ağacı ve fiyat aralığı

- **B / 01, 02, 05.2:** Katalog ekibi üst kategori seçebilir ve kategoriyi başka bir dala taşıyabilir. Kendisine veya alt dalına taşıma engellenir. Üst kategori filtresi alt dalı kapsar ve ürün detayında kategori yolu görünür.
- **B / 01:** Alt ve üst fiyat sınırı, stok ve fiyat sıralamasıyla birlikte çalışır. Katalog kartı eşleşen varyasyonun fiyatını gösterir. Kart bağlantısı fiyat veya stok filtresine uyan varyasyonu açar.
- **Doğrulama:** SQLite ve MySQL 8.4 üzerinde 29 test ve 473 doğrulama. Chromium 390 ve 1280 pikselde üst kategori, fiyat ve stok filtreleri, kategori yolu ve yatay taşma kontrolleri geçti.

### Kupon kuralları ve sipariş indirimi

- **C / 03, 05.3, 14:** Yönetimden sabit tutar, yüzde ve ücretsiz kargo kuponu oluşturulabilir ve durdurulabilir. Elle veya rastgele kod, başlangıç/bitiş, sepet alt sınırı, indirim üst sınırı, toplam ve hesap başına kullanım sınırı ve müşteri ataması hazır.
- Sepette bir kupon uygulanır. Son tutar sipariş sırasında tekrar hesaplanır. Kupon kullanımı açık siparişte rezerve edilir, iptalde veya vadesi geçen havalede yeniden kullanılabilir. Tam ve kısmi iadede kullanım hakkı korunur ve ürün iadesi indirim sonrası bedeli kullanır.
- **Açık:** Hediye kartı, kampanya ve otomasyon entegrasyonu.
- **Doğrulama:** SQLite ve MySQL 8.4'te ayrı ayrı 31 test ve 522 doğrulama. MySQL'de iki eşzamanlı sipariş aynı son kupon hakkı için çalıştırıldı. Tek sipariş ve tek stok düşümü doğrulandı. Mobil Chromium'da sepet, ödeme özeti ve sipariş fişi aynı indirimli tutarı gösterdi.

### Kupon ürün kapsamı ve sepet sınırları

- **C / 03, 05.3, 14:** Yönetimden SKU ve kategori dahil/hariç listeleri, üst sepet tutarı ve asgari uygun ürün adedi kaydedilir. Alt kategoriler kapsama girer. Hariç kuralları önceliklidir. SKU sonradan değişse de kural aynı varyasyona bağlı kalır.
- Sepet ve sipariş aynı kapsamı hesaplar. Alt ve üst sepet sınırları indirim öncesi ürün toplamından, adet sınırı ve ürün indirimi uygun kalemlerden hesaplanır. Ücretsiz kargo uygun ürün içeren sepetin kargo bedeline uygulanır. Kural değişikliği eski ödeme özetini yeniden doğrulatır.
- **Doğrulama:** PHP 8.4 ile `php artisan test --compact` SQLite ve MySQL 8.4.13 üzerinde ayrı ayrı 32 test ve 563 doğrulamayla geçti. Yeni HTTP sınaması hatalı yönetim girdilerini, alt kategori kapsamını, SKU değişimini, hariç tutmayı, adet ve tutar sınırlarını, eski ödeme özetini ve indirimli iade hesabını kapsar. Pint, Larastan ve `npm run build` geçti.

### İlk sipariş kuponu

- **C / 03, 05.3, 14:** Yönetim paneli kuponu ilk siparişe sınırlayabilir. Üyenin iptal edilmemiş bir siparişi varsa kupon kullanılamaz. Bekleyen sipariş bu hakkı ayırır. İptal edilen sipariş hakkı yeniden açar. Sepet uygulaması ile sipariş oluşturma aynı uygunluk kontrolünü kullanır.
- **Doğrulama:** PHP 8.4 ile `php artisan test --compact` SQLite ve MySQL 8.4.13 üzerinde ayrı ayrı 33 test ve 597 doğrulamayla geçti. Yeni HTTP sınaması yönetim değişikliğini, misafir reddini, daha önce kuponsuz verilen siparişi, eski ödeme özetini ve iptal sonrası kullanımı doğruladı. Pint, Larastan ve `npm run build` geçti.

### Müşteri grupları ve grup kuponları

- **C / 05.4, 14:** Yetkili ekip grup oluşturabilir, adını değiştirebilir ve kayıtlı müşterinin e-postasıyla üyelik ekleyip kaldırabilir. Bir hesap birden çok gruba üye olabilir. Üyelik değişiklikleri denetim kaydına yazılır.
- Kupon bir müşteri grubuyla sınırlandırılabilir. Sepet ve sipariş güncel üyeliği denetler. Üyelik kaldırıldığında açık ödeme özeti grup indirimini kullanamaz.
- **Açık:** Kural tabanlı segmentler ve grubun otomasyon, raporlama ve kampanya modüllerine bağlanması.
- **Doğrulama:** PHP 8.4 ile `php artisan test --compact` SQLite ve MySQL 8.4.13 üzerinde ayrı ayrı 34 test ve 635 doğrulamayla geçti. Yeni HTTP sınaması grup oluşturma ve düzenleme, yetki, üye ekleme ve çıkarma, tekrarsız üyelik, denetim izi ve ödeme anında üyelik kontrolünü doğruladı. Pint, Larastan ve `npm run build` geçti.

### Toplu kupon üretimi ve CSV

- **C / 05.3, 14:** Yetkili ekip, etkin ve süresi dolmamış bir kupondan işlem başına 1–100 kod üretebilir. Kodlar şablon koşullarını kopyalar, güvenli rastgele üretilir ve toplam kullanım sınırı birdir. Grup ve kodlar tek işlemde kaydedilir. Aynı formun tekrar gönderilmesi ek kod üretmez.
- Toplu kodlar parola onaylı CSV indirmeyle alınabilir. Üretim ve indirme denetim kaydına yazılır. Kod ve tek kullanım sınırı sonradan değiştirilemez. İptal ve iade kuralları mevcut kupon davranışını izler.
- **Doğrulama:** PHP 8.4 ile `php artisan test --compact` SQLite ve MySQL 8.4.13 üzerinde ayrı ayrı 35 test ve 682 doğrulamayla geçti. Yeni HTTP sınaması grup üretimini, tekrar gönderimi, kod biçimini, değişmez kullanım sınırını, CSV içeriğini, parola onayı ve erişim kontrolünü, sipariş sonrası yeniden kullanımın reddini doğruladı. Pint, Larastan ve `npm run build` geçti.

### Kupon filtreleri ve seçili kodları durdurma

- **C / 05.3, 14:** Kupon listesi koda, türe ve yönetim durumuna göre filtrelenebilir. Yetkili ekip, seçilen kodları onay ekranında görüp birlikte durdurabilir.
- Durdurma, etkilenen kupon kimlikleriyle denetim kaydına yazılır. Açık ödeme özeti durdurulmuş kuponu kullanamaz. Önceki siparişlerdeki kupon kodu ve indirim tutarı korunur.
- **Doğrulama:** PHP 8.4 ile `php artisan test --compact` SQLite ve MySQL 8.4.13 üzerinde ayrı ayrı 36 test ve 726 doğrulamayla geçti. HTTP sınaması filtreleri, yetkiyi, onaysız ve tekrar gönderimleri, eski ödeme özetini ve önceki sipariş kaydını denetledi. Chromium 390 pikselde giriş, filtre, seçim, onay, sonuç ve yatay taşma kontrolleri geçti. Pint, Larastan ve `npm run build` geçti.

### Kupon birleştirme ve sipariş kullanımları

- **C / 03, 05.3, 14:** Yönetimde birleştirme izni verilen kuponlarla sepete en fazla beş kod eklenebilir. Bir siparişte en fazla bir kargo kuponu kullanılabilir. Kuponlar tek tek çıkarılabilir. Eski kuponların birleştirme izni varsayılan olarak kapalıdır.
- Alt ve üst sepet sınırları ilk ürün toplamına bakar. Ürün indirimleri girilme sırasıyla uygun kalemlerin kalan tutarına uygulanır. Kargo eşiği indirim öncesi ürün toplamına göre belirlenir. Kargo kuponunun kazancı ayrıca kaydedilir.
- Siparişte her kod ve indirimi saklanır. Kuponların tüm kullanım sınırları sipariş sırasında tekrar denetlenir. İptal kullanım hakkını yeniden açar. Önceki tek kodlu siparişler kullanım geçmişinde korunur.
- **Doğrulama:** PHP 8.4 ile `php artisan test --compact` SQLite ve MySQL 8.4.13 üzerinde ayrı ayrı 37 test ve 777 doğrulamayla geçti. HTTP sınaması birlikte kullanım iznini, yinelenen kodu, ikinci kargo kuponunu, sıralı indirimi, kod çıkarmayı, eski ödeme özetini, fişi, kupon kullanım geçmişini ve iptal sonrası kullanımı doğruladı. Gerçek MySQL üzerinde iki işlem son ortak kupon hakkı için eşzamanlı çalıştırıldı. Tek sipariş, iki kupon kaydı ve tek stok düşümü doğrulandı. Pint, Larastan ve `npm run build` geçti.

### Hediye çeki bakiye defteri

- **C / 03, 14:** Hediye çeki bakiyesi kuponlardan ayrı saklanır. Üretim, harcama ve iptal iadeleri tutar ve kalan bakiyeyle hareket defterinde kaydedilir. Ham kod yalnızca üretim sonucunda döner. Sipariş iptali ve havale vadesinin dolması bakiyeyi sipariş durumuyla aynı işlemde geri yükler.
- **Açık:** Yetkili çek oluşturma ekranı, sepete kod girme, ödeme tutarına bakiye uygulama ve kısmi iade dağıtımı. Hediye çeki henüz mağazada satışa açık değildir.
- **Doğrulama:** PHP 8.4 ile SQLite ve MySQL 8.4.13 üzerinde ayrı ayrı 38 test ve 804 doğrulama geçti. Bakiye sınırı, kısmi harcama, geçersiz ve süresi dolan kod, tekrar harcama, gerçek sipariş iptali ve havale süresi sonunda bir kez bakiye iadesi sınandı. Pint, Larastan ve `npm run build` geçti.

### Sürümlü kurulum paketi

- **G / 15.1, 15.3:** Git revizyonundan kaynak ve derlenmiş varlıkları içeren arşiv oluşturulur. Paket sürümü ve kaynak commit'i kaydedilir. SHA-256 dosyası paketle üretilir. GitHub Actions paketi iş akışı çıktısı olarak saklar. Composer üretim bağımlılıklarını mevcut kilit dosyasından kurar.
- **Doğrulama:** `v0.1.0-rc.1` yerel test paketi için checksum doğrulandı. SQLite ve MySQL 8.4.13 üzerinde `bash install.sh` ayrı temiz kopyalarda ikişer kez çalıştı. İkinci çalıştırma anahtarı korudu ve bekleyen migration olmadığını bildirdi. Var olan veritabanı boş APP_KEY ile reddedildi. HTTP sağlık, mağaza ve giriş sayfaları ile derlenmiş varlık bağlantısı doğrulandı. Web kökünden `/.env` 404 döndü.
- **Açık:** GitHub Release yayını, web sihirbazı, yükseltme ve yedekten dönüş ile gerçek Plesk kabulü.
