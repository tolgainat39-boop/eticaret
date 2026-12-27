# Mimari

## Başlangıç ve çalışma ortamı

Ana şartname kaynak gereksinimdir. Başlangıç revizyonu `581be75` yalnız şartname ve README içerir. Aşağıdaki modül sınırları hedef mimaridir. Gerçekleşen işler ROADMAP.md içinde izlenir.

PHP 8.4 üzerinde Laravel modüler monolit, Blade, Tailwind ve Alpine. Üretimde MySQL/MariaDB, isteğe bağlı Redis ve DB tabanlı kuyruk/cache. Vite derleme çıktısını paketler. Plesk belge kökü `public/`. Her mağaza kendi domain, yapılandırma, anahtar, veritabanı, depolama ve çalışan süreçlerini kullanır. Kurulum paketinde mağaza verisi ve anahtar bulunmaz.

## İş alanları ve veri sahipliği

| Alan | Kayıtlar ve sözleşmeler |
| --- | --- |
| Kimlik ve güvenlik | Kullanıcılar, roller, izinler, tercih ve doğrulama kayıtları, maskelenmiş denetim olayları |
| Mağaza ve içerik | Mağaza ayarları, modül bağımlılıkları, temalar, bloklar, sürümler, menüler, politikalar ve sayfalar |
| Katalog ve stok | Kategori ağacı, marka, özellik, ürün, benzersiz varyasyon SKU, medya, stok hareketi ve rezervasyon |
| Müşteri | Profil, adres, segment, doğrulanmış misafir ilişkilendirmesi, destek ve veri talepleri |
| Sepet ve sipariş | Üye/misafir kimliği, sepet satırları, sipariş ve kalem anlık görüntüleri, durum geçişleri, iade |
| Ödeme ve kargo | Adaptör ayarları, ödeme denemesi, sağlayıcı olayı, iade, tarife, gönderim ve takip |
| Kampanya ve kupon | Kural kapsamı, öncelik, kupon rezervasyon/tüketimi, hediye çeki ve sadakat hareket defterleri |
| Bildirim ve pazarlama | Şablon, gönderim girişimi, izin/bastırma, otomasyon, alıcı ve tekilleştirilmiş atribüsyon |
| SEO ve analitik | SEO alanı, yönlendirme, feed, son aktif sayfa, anonim toplamlar ve dönüşüm olayları |
| Operasyon ve yapay zekâ | Sağlık kontrolleri, yedek hedefi, güncelleme geçmişi, sağlayıcı kotası, öneri taslağı ve onay |

## İşlem sınırları

Form Request doğrulaması, middleware ve policy erişim denetimi, servis katmanı iş kuralları, Blade sunum. İsteğe bağlı modüller menü ve HTTP erişiminde aynı etkinlik kararına bağlanır. Zorunlu denetimler her zaman uygulanır.

Sipariş para birimi ve tamsayı tutarlarıyla birlikte fiyat, indirim, vergi ve kargo anlık görüntülerini saklar. Fiyat sırası kararını kupon ve vergi kabul testleriyle sabitle. Stok ve kupon rezervasyonlarını transaction, satır kilidi ve benzersiz kısıtla koru. Sipariş, ödeme ve kargo geçişleri bağımsızdır. Ödeme kartı bilgisi sağlayıcının güvenli akışında işlenir. Webhook doğrulaması ve sağlayıcı olay kimliği, yerel durum değişiminden önce kontrol edilir.

Domain olayları kalıcı işlemden sonra yayımlanır. Güvenilir teslim gereken olaylar kalıcı çıkış kaydıyla taşınır. Kuyruk işlerinde kaynak durumu ve iletişim izni icra anında doğrulanır. Harici adaptörlerin zaman aşımı, yeniden deneme, tekilleştirme ve yapılandırma denetimleri görünürdür.

## Kurulum ve işletim

Sırlar web kökü dışında ve mağaza bazında saklanır. Kurulum sahibi tek kullanımlık anahtarla doğrulanır. Kurulum kilidi ve dolu veritabanı kontrolleri tekrar başlatmayı güvenli kılar. Depolanmış medya yetkili yükleme akışından geçer. Dağıtım ve güncelleme sürümü, paket doğrulaması, yedek, hazır olma denetimi ve smoke testiyle izlenir.

## Uygulanan alan sınırları

- Personel Gate denetimleri Domain/Identity içindeki roller ve izinlerle eşleşir. Yeni rol yalnız sahip tarafından doğrulanmış hesaba atanır. Personel için yönetim oturumu 2FA gerektirir.
- Katalog ürün, varyasyon ve SKU'dan oluşur. Ürün ve varyasyon güncellemesi ile stok hareketi aynı transaction içindedir. Kamu sorguları yalnız yayındaki ürünü okur. Varyasyon fiyatı en küçük para biriminde saklanır.
- Sepet UUID'si misafir oturumunda, üye sepeti kullanıcı kaydına bağlıdır. Birleştirme ve düzenleme transaction ve kilit içindedir. Sepet stoğu rezerve etmez. Kullanılabilirliği kaybolan satır tutara dahil edilmez ve kullanıcı tarafından güncellenip kaldırılabilir.
- SEO URL'leri mağazanın APP_URL yapılandırmasına dayanır. Ürün yapılandırılmış verisi ve sitemap doğrudan yayın kataloğundan üretilir.

## Mağaza kimliği ve kapıda sipariş

Mağaza kimliği mevcut mağaza ayar kaydını genişletir. Logo ve sekme simgesi özel disk üzerinde değiştirmeye özgü bir anahtarla tutulur. Kamu rotası yalnız güncel dosya anahtarını servis eder. Firma ve politika detayları Blade tarafından kaçışlanır. Site renkleri önceden tanımlanmış ve kaynakta denetlenebilir paletlerdir.

Kapıda ödeme seçeneği varsayılan olarak kapalıdır. Mağaza sahibi firma bilgilerini ve mağaza koşullarını tamamlar, kargo tarifesini girer ve yöntemi açar. Sipariş kaydında güncel varyasyonlar satır kilitleriyle doğrulanır. Fiyat, kargo ve politika anlık görüntüsü kayda alınır. Sipariş, stok düşümü ve sepet temizleme aynı transaction içindedir. Teslimat verisi şifreli saklanır. Üye siparişleri hesaba, misafir erişimi süreli oturum izinlerine bağlıdır. Sipariş, sevk ve tahsilat geçişleri yetki ve denetim kaydıyla ayrı tutulur.

## Katalog medyası ve sepet görünümü

Ürün görselleri özel diskte rastgele anahtarlarla tutulur. Ürün kaydı kilitlenerek kapak ve galeri değişiklikleri uygulanır. Varyasyon eşlemesi aynı ürün içindedir. Kamu rotası yalnız yayındaki ürünün güncel görsellerini sunar. Yönetim önizlemesi katalog izni ve yönetim oturumu gerektirir. Ürün liste ve sepet görünümlerinde kapak ilişkisi önceden yüklenir.

Sepet özeti ve checkout aynı mağaza kargo tarifesini kullanır. Kesin sipariş tutarı ve stok uygunluğu checkout sırasında tekrar doğrulanır.

## Kupon hesaplama ve kullanım sınırı

Kupon, sipariş oluşturulurken tekrar doğrulanır. Kullanım sınırı, kupon satırı kilitliyken mevcut siparişler üzerinden kontrol edilir. İptal edilen sipariş hesaptan düşer. Sipariş, stok değişimi ve sepet güncellemesi tek işlemde yazılır.

Ürün indirimi en küçük para biriminde ve kargo ücretinden ayrı hesaplanır. Ücretsiz kargo eşiği indirim öncesi ürün toplamına göre değerlendirilir. Sipariş satırı toplam indirimin orantılı payını saklar. İade hesabı sipariş anındaki satır indirimini ve daha önce iade edilen adedi kullanır.

Kupon kapsamı SKU girişlerini kalıcı varyasyon kimliklerine bağlar. Kategori eşleşmesi ürünün kategori yolunu kullanır. Sabit ve yüzdesel indirim uygun satır tutarlarıyla orantılı dağıtılır. Sipariş satırı bu tutarı iade hesabı için saklar.

İlk sipariş kuralı, üyenin iptal edilmemiş tüm siparişlerini kapsar. Üye sepeti işlemi kullanıcı satırını kilitler. Sipariş yazılmadan önce kupon kilidi altında güncel sipariş geçmişi okunur.

Müşteri grubu üyeliği kullanıcı rollerinden bağımsızdır. Kupon bir gruba bağlanabilir. Sepet ve sipariş, grubun güncel üyeliğini ve hesabın müşteri rolünü doğrular. Üyelik değişiklikleri ödeme akışıyla aynı kullanıcı satırı kilidini kullanır.

Toplu üretim, şablon kuponun güncel koşullarını yeni kupon kayıtlarına kopyalar. Üretim işleminin benzersiz kimliği tekrar gönderilen formu tanır. Kodların kullanım sınırı kupon satırı üzerinden denetlenir. CSV yalnızca değiştirilemeyen, sistemde üretilmiş kodları içerir.

Birleşik kuponlarda kodlar kimlik sırasıyla kilitlenir, indirimler sepete giriş sırasıyla uygulanır. Her kodun ürün ve kargo indirimi siparişle aynı işlemde `order_coupons` tablosuna yazılır. Önceki siparişlerdeki tekil kupon alanı kullanım geçmişine dahildir. Kalem iadeleri birleşik ürün indirimi sonrası bedeli kullanır.

Hediye çekinin bakiye alanı ve hareket defteri aynı işlemde güncellenir. Sipariş ve çek satırları kilitlenir. Sipariş ve hareket türü için benzersizlik kuralı tekrar harcamayı ve tekrar iptal iadesini önler. Çek kodunun yalnızca özeti ve son altı karakteri saklanır.
