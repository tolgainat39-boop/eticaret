# MODÜLER E-TİCARET ALTYAPISI — ANA PROJE ŞARTNAMESİ

**Belge amacı:** Codex ile GitHub üzerinde geliştirilecek, bağımsız mağazalara tekrar tekrar kurulabilen, Plesk uyumlu, üretime hazır e-ticaret yazılımının bağlayıcı geliştirme ve kabul şartları.

**Hedef:** Tek bir mağaza değil, farklı sektörlerde kullanılabilen, tema ve marka bağımsız, yönetim panelinden kontrol edilebilen bir e-ticaret motoru oluşturmak. Yeni bir mağaza kurulumunda kaynak kod değişikliği gerekmemeli.

## Codex'e başlangıç talimatı

Bu belgenin 17 bölümünü projenin ana gereksinim kaynağı kabul et. Önce mevcut repoyu, varsa `AGENTS.md` dosyasını, bağımlılıkları ve testleri incele. Mevcut proje yoksa sıfırdan oluştur. Gereksinimleri ROADMAP.md dosyasında küçük, test edilebilir görevler halinde sırala; mimari kararları ARCHITECTURE.md dosyasında kaydet. Bölümleri bağımlılık sırasına göre tamamla. Her aşamada çalışan kodu, migration'ları, yetkilendirmeyi, kullanıcı arayüzünü, testleri ve dokümantasyonu birlikte teslim et. Eksik hizmet entegrasyonlarını gerçekmiş gibi gösterme; yapılandırılmamış entegrasyonu devre dışı ve doğru hata mesajıyla bırak. Çalışan özellikleri koru. Üretim sistemine izinsiz dağıtım yapma.

### Ortak teknik yaklaşım

- PHP 8.4 hedeflensin; bu sürümle uyumlu kararlı Laravel sürümü seçilip Composer kilit dosyasında sabitlensin.
- MySQL veya MariaDB; Blade, Tailwind CSS, Alpine.js; Redis isteğe bağlı, veritabanı tabanlı kuyruk ve cache alternatifi.
- Varsayılan mağaza dili Türkçe, para birimi TRY; farklı dil ve para birimi kuruluma ve yönetime açık. Admin paneli varsayılan Türkçe.
- Modüler monolit: katalog, stok, sepet, sipariş, ödeme, kargo, müşteri, kampanya, içerik, analitik, bildirim, güvenlik, kurulum/güncelleme iş alanları birbirinden ayrılmalı.
- İş kuralları servis katmanında, yetkilendirme policy ve middleware katmanında, doğrulama Form Request veya eşdeğerinde uygulanmalı. Blade içinde finansal hesaplama yapılmamalı.
- Para tutarları güvenilir sabit hassasiyetli biçimde (ör. minor unit tamsayı) tutulmalı. Fiyat, indirim, vergi, kargo ve toplamlar sunucu tarafından hesaplanmalı ve siparişte tarihsel değerleri muhafaza edilmeli.
- Uygulama ve gizli veriler web kökü dışında kalmalı; domain document root Laravel `public/` olmalı. Dosya erişimi ve uygulama logları ilgili mağazaya özel olmalı.
- Her modül için aç/kapa ayarı, gerekli izinler, bağımlılıklar ve devre dışı olduğunda güvenli davranış tanımlanmalı. Ödeme/politika/güvenlik gibi zorunlu kontroller kapatılamamalı.
- Her veri listesinde ihtiyaç halinde arama, filtre, sıralama, sayfalama, toplu seçim, dışa aktarma ve uygun işlem onayı bulunmalı.
- Görsel tasarım özgün, hızlı, erişilebilir ve mobil öncelikli olmalı; mağaza teması için ortak bileşen ve tasarım değişkenleri kullanılmalı.

---

## 01. Müşteri arayüzü

- Ana sayfa, kategori/alt kategori, marka, arama, kampanya, ürün detay, sepet, ödeme, sipariş takip, hesap, iletişim ve içerik sayfaları.
- Masaüstü, tablet ve mobil uyum; tutarlı başlık, menü, mobil navigasyon, alt bilgi, form ve geri bildirim bileşenleri.
- Gelişmiş arama: ürün adı, SKU, marka, kategori, özellikler; otomatik öneri ve sonuç bulunamadığında alternatif yönlendirme.
- Filtreleme: fiyat aralığı, kategori, marka, stok, varyasyon ve kategoriye özel nitelikler; fiyat, güncellik, popülerlik veya ilgili sonuca göre sıralama.
- Favoriler, ürün karşılaştırma ve son görüntülenen ürünler; misafir işlemleri gerekirse oturumda tutulmalı ve girişten sonra güvenli şekilde birleştirilmeli.
- Çok satanlar, yeni gelenler, kampanyalı ve öne çıkan ürünler; otomatik veya yönetici tarafından seçilmiş koleksiyonlar. Satış/popülerlik etiketleri gerçeğe dayanmalı.
- Stok durumu, iletişim ve WhatsApp destek bağlantısı; çoklu dil ve para birimi; fiyat ve dil tercihini hatırlama.
- İsteğe bağlı yetişkinlere yönelik kategoriler için uygun yaş kontrolü, mağaza genelinde seçilebilir erişim politikası.
- Hizmet dışı modülün bağlantıları gösterilmemeli; boş, yükleniyor, hata, başarı ve erişim reddi durumları tasarlanmalı.

**Kabul:** Mobil ve masaüstünde aramadan ürüne ve satın alma akışına ulaşılır; kapatılan modüller görünmez ve arka uçtan da erişilemez.

## 02. Ürün detay sayfası

- Ürün adı, SKU, marka, fiyat, gerçek indirim oranı, stok, kategori yolu ve güvenilir ürün bilgileri.
- Yakınlaştırma, kaydırma, tam ekran galeri, video, varyasyona ait fotoğraflar ve erişilebilir alt metin.
- Renk, beden, model ve kategoriye özel seçenekler; her varyasyona ayrı SKU, stok, fiyat, görsel, ağırlık ve kargo bilgisi.
- Açıklama, teknik özellikler, ölçüler, teslimat tahmini, kargo ve iade koşulları.
- Doğrulanabilir puanlar, metin ve fotoğraflı yorumlar; yorumların moderasyonu, ortalama puan ve gerçek yorum sayısı. Sahte yorum veya sayaç oluşturulmaz.
- Benzer ürünler, tamamlayıcı ürünler, birlikte satın alınanlar, üst model önerileri.
- Stok gelince ve fiyat düşünce haber ver; e-posta doğrulama, iletişim tercihi ve abonelikten çıkma.
- Favori, paylaşım, sepete ekle, hemen satın al; seçili varyasyon ve adet doğrulama.
- Her ürün için paylaşım önizlemesi, canonical, yapılandırılmış ürün verisi.

**Kabul:** Varyasyon değiştiğinde görsel, fiyat ve stok tutarlı güncellenir; stoksuz ürün satın alınamaz, istemci tarafındaki fiyat değişikliği sipariş tutarını etkileyemez.

## 03. Sepet ve ödeme sistemi

- Üye ve misafir alışveriş; güvenli oturum, birleştirilebilir ve geri yüklenebilir sepet.
- Ürün/variyasyon, adet, toplamlar, indirim, kargo, vergiler, kupon, hediye çeki; hatalı veya bitmiş kampanya için anlaşılır hata mesajı.
- Tek sayfalı ve gerekiyorsa adımlara bölünebilen ödeme; teslimat ve fatura adresi, adres tamamlama, sipariş özeti, gerekli sözleşme ve tercihler.
- Kart, havale/EFT, kapıda ödeme, taksit ve diğer sağlayıcılar bağımsız adaptörlerden yönetilsin. Ödeme yöntemi kapalıysa sunucu yeni ödeme başlatmasın.
- Kart verileri uygulamanın veritabanı ve loglarında saklanmasın; yetkili ödeme sağlayıcısının güvenli akışı kullanılsın. Sağlayıcı webhook/imzaları doğrulansın; tekrarlı bildirimler iki kez işlem yapmasın.
- Havale talimatları açık ve doğrulanmış ticari hesaplara ait olmalı; hesap değişiklikleri güvenli yetkilendirme ve kayıt ile yönetilmeli. Mevcut ödeme talimatlarını etkileyen değişikliklerde müşteriye net bilgi verilmeli; geçmiş sipariş/ödeme kayıtları değiştirilmemeli.
- Kargo ücreti bölge, ağırlık, sepet tutarı veya sözleşmeli taşıyıcı kurallarına göre hesaplanmalı; ücretsiz kargo eşiği tanımlanabilmeli.
- Sipariş, ödeme ve kargo durumları ayrı durum makineleri olarak yönetilmeli. Örnek ödeme: pending, paid, failed, expired, refunded; kısmi iade desteklenmeli.
- Stok rezervasyonu ve süre sonu serbest bırakma; eşzamanlı satın alma sırasında negatif stok veya mükerrer sipariş oluşmamalı.
- Sipariş onay sayfası, takip, güvenli misafir erişimi, iptal/iade talebi, kısmi iade ve yeniden stoklama kuralları.
- Başarısız ödeme yeniden denenebilir; erişim belirteçleri tahmin edilemez, süreli, kapsamı sınırlı olmalı. Yeni denemeden önce stok, ödeme durumu ve tutar doğrulansın.

**Kabul:** Misafir ve üyeli sipariş akışları çalışır; sahte ödeme bildirimi, tekrarlı webhook, eşzamanlı stok satışı, geçersiz kupon ve yetkisiz sipariş erişimi testleri geçer.

## 04. Satış artırıcı özellikler

- İlk sipariş indirimi, paket kampanyaları, X al Y öde, adet/tutara bağlı kademeli indirim.
- Ücretsiz kargo ilerleme çubuğu; çapraz satış, üst ürün, kişiselleştirilmiş öneri ve tamamlayıcı ürün seçimi.
- Sadakat puanı kazanma/harcama, puan geçmişi; iade halinde gerekli geri alma.
- Arkadaş davet sistemi, kötüye kullanım sınırlamaları, kampanya kuralları.
- Gerçek başlangıç ve bitiş zamanlı kampanya, duyuru ve sayaç; gerçekte mevcut olmayan aciliyet veya satış bildirimleri oluşturulmamalı.
- Terk edilmiş sepet ve ödenmemiş sipariş geri kazanımı Bölüm 13 ile entegre edilmeli.
- Kampanya önceliği, birlikte kullanım kuralları, azami toplam indirim ve uygun ürün/kategori kapsamı.
- Kampanya performansı: kullanım sayısı, dönüşüm, indirim maliyeti, gelir ve mümkünse kâr etkisi.

**Kabul:** Kampanyalar admin panelinden kurulur, gerçek koşullar sağlandığında sunucu tarafında uygulanır; tekrar, sınır aşımı ve çakışma senaryoları test edilir.

## 05. Gelişmiş admin paneli

### 05.1 Genel kontrol
- Özet ekranı, işlem gerektiren siparişler, düşük stok, iade, bildirim, rapor ve canlı ziyaretçi ekranlarına erişim.
- Tüm yönetim menüleri yetki ve modül durumuna göre düzenlensin. Kritik ve toplu işlemlerde özet, onay, sonuç raporu ve işlem kaydı.

### 05.2 Ürün ve katalog
- Ürün, kategori (çok seviyeli), marka, etiket, filtre, özellik, varyasyon, koleksiyon CRUD; yayınla, yayından kaldır, taslak ve arşivle.
- Fiyat ve stok değişikliği, düşük stok eşiği, stok hareket geçmişi, maliyet fiyatı, toplu düzenleme, toplu fotoğraf yönetimi.
- Excel/CSV/XML ve yetkili tedarikçi API aktarımı; tekli/toplu aktarım, alan eşleştirme, önizleme, doğrulama, tekrar eden SKU kontrolü, hata raporu ve arka plan kuyruğu.
- Aktarımda fiyat formülleri, sabit/yüzdesel artış ve indirim, yuvarlama, kategori eşleştirme; kullanıcı tarafından izinli veri ve görseller kullanılmalı.
- Dış kaynak çekildiğinde URL/alan adı ve dosya güvenliği kontrolü; özel ağlara ve metadata servislerine erişim engeli. Büyük aktarım bölümlere ayrılmalı ve tekrar denemede kayıt çoğaltmamalı.

### 05.3 Sipariş ve finans
- Yeni sipariş, arama, filtreleme, sipariş detayı, manuel sipariş oluşturma, izlenebilir ve yetkili düzeltme, ödeme durumu, kargo takip kodu.
- Sipariş geçmişi, iptal/iade, kısmi iade, stok iadesi, çıktı ve dışa aktarma.
- Fatura alanları, sipariş belgesi ve isteğe bağlı resmi faturalama entegrasyonu. Muhasebe kayıtlarını keyfi değiştirerek geçmiş finansal durumu yeniden yazma.
- Ödeme sağlayıcıları, kargo tarifeleri, ticari banka hesabı, vergi ve para birimi ayarları; gizli bilgiler maskelenmeli, hassas işlemler ek doğrulamalı.

### 05.4 Müşteri
- Müşteri profili, siparişler, izin tercihleri, gruplar, segmentasyon, kişiye özel kampanya, sadakat puanı, yorum moderasyonu, destek talepleri.
- Misafir müşteriler ve üye kayıtları; gerektiğinde hesap ilişkilendirme için müşteri kimliği doğrulama.
- Veri dışa aktarma, silme/anonimleştirme talepleri ve saklama politikaları; zorunlu kayıtlar ve izin durumları korunmalı.

### 05.5 Tasarım ve içerik
- Sürükle bırak ana sayfa bileşen düzenleyicisi; blok ekleme, silme, sıralama, önizleme, yayınlama ve önceki sürüme dönüş.
- Slider, banner, logo, favicon, renk, yazı tipi, tema, menü/alt menü, footer, duyuru çubuğu, pop-up ve özel sayfa oluşturucu.
- Erişilebilirlik, mobil uyarlama, bileşen görünürlük ve zamanlama ayarları.
- İletişim sayfası, sık sorulan sorular, teslimat/iade ve mağazaya uygun politika sayfaları.
- Bakım modu, mağaza ayarları, modül yönetimi. İçerik editörü zararlı kodu çalıştırmamalı; tema ayarları üzerinden sınırsız sunucu kodu çalıştırmaya izin verilmemeli.

**Kabul:** Yönetici tipik katalog, kampanya, sipariş, içerik ve tema değişikliklerini kod veya SSH kullanmaksızın yapabilir. Yetkisiz rol işlem yapamaz; toplu aktarım sonuçları izlenebilir.

## 06. Canlı ziyaretçi ve satış analizi

- Anlık aktif ziyaretçi sayısı (ör. son 5 dakika, ayarlanabilir), günlük tekil ziyaretçi ve oturum sayısı.
- Ülke/şehir düzeyinde yaklaşık konum, cihaz türü, trafik kaynağı, UTM, yönlendiren sayfa ve o anda görüntülenen sayfa.
- Her oturum için sadece son aktif sayfa/son görülme; canlı takip için gereksiz sayfa geçmişi biriktirilmesin. Hassas URL parametreleri saklanmasın, aktif kayıtlar otomatik süre aşımıyla silinsin.
- Sepet ve ödeme aşamasındaki ziyaretçi sayısı, görüntülenen/satılan ürünler ve anonim toplamlar; yalnız gerekli veri ve yetkili görünüm.
- Günlük/haftalık/aylık ciro, sipariş ve müşteri sayısı, ortalama sepet, dönüşüm ve sepet terk oranı, yeni/geri dönen müşteri, iade, indirim ve kâr raporu.
- Maliyet fiyatı, kargo, ödeme komisyonu, vergi ve iadelerin raporda nasıl ele alındığı belirtilsin; eksik maliyetler tahmini veya bilinmiyor olarak işaretlensin.
- Tarih, kaynak, cihaz, mağaza ve kategori filtreleri; karşılaştırma, CSV/Excel dışa aktarma ve grafikler.
- Reklam dönüşümleri ve e-posta kampanyası atribüsyonu; aynı sipariş birden fazla kez toplam satış olarak sayılmamalı.
- Sistem botları, yönetici trafiği ve tekrarlı olaylar ayrıştırılsın; coğrafi konumun yaklaşık olduğu belirtilsin.

**Kabul:** Canlı ekranda güncel sayfa görünür, ziyaretçi ayrılınca süre aşımı çalışır; rapor tanımları ve hesapları test edilen örnek siparişlerle tutarlıdır.

## 07. SEO ve reklam entegrasyonları

- Ürün, kategori, içerik için SEO başlığı, meta açıklama, düzenlenebilir slug, canonical, indeksleme ayarı ve yönlendirme yönetimi.
- URL değişince uygun 301 yönlendirmesi, 404 sayfası, gereksiz sorgu parametrelerinin indekslenmesini önleme.
- Dinamik XML sitemap, robots.txt yönetimi, hreflang (birden çok dil varsa), Open Graph ve sosyal paylaşım görseli.
- Product/Offer, Breadcrumb ve Organization gibi uygun yapılandırılmış veriler; gerçek fiyat/stok/yorum değerleri.
- Görsel alt metin ve SEO alanı yönetimi; yönetici onaylı otomatik öneriler.
- Google Analytics 4, Google Ads dönüşümleri, Google Tag Manager, Merchant Center ürün feed'i, Meta Pixel, Conversions API, TikTok Pixel; yapılandırma ve test modları.
- Olaylar: ürün görüntüleme, sepete ekleme, ödeme başlatma, satın alma. Satın alma yalnız doğrulanmış uygun sipariş/ödeme olayında, benzersiz işlem kimliği ile gönderilmeli; yenilemede tekrarlanmamalı.
- Reklam ve analitik tanımlayıcıları gizlilik tercihine ve geçerli izinlere göre işlenmeli. Zorunlu ve isteğe bağlı çerezler ayrılmalı.
- Feed fiyat, para birimi, stok ve ürün URL'leri mağazayla uyuşmalı. Yayın dışı veya uygun olmayan ürünler ilgili kanaldan hariç tutulabilmeli.

**Kabul:** Sitemap, canonical, paylaşım önizlemesi, feed ve dönüşüm olayları test edilir; gizlilik tercihi reddedildiğinde isteğe bağlı takip çalışmaz.

## 08. Bildirim ve otomasyon sistemi

- E-posta, SMS, Telegram ve WhatsApp için değiştirilebilir sağlayıcı adaptörleri. Yalnız izinli hesaplar, gruplar ve resmi/izinli hizmetler kullanılmalı.
- Yeni sipariş, ödeme sonucu, kargoya verildi, teslim edildi, iade/iptal, destek talebi, düşük stok, sistem uyarısı.
- Müşteri ve yönetici bildirimleri ayrı yapılandırılsın; alıcı, kanal, dil, şablon ve gönderim zamanı değiştirilebilir.
- Şablon değişkenleri, güvenli HTML/metin, önizleme, test gönderimi; hassas bilgi bildirim ve loglarda yer almasın.
- Olay-temelli ve zamanlanmış görevler, otomatik kampanya başlangıç/bitiş, fiyat/stok uyarıları; kuyruk ve scheduler ile çalışmalı.
- İzin uygunluğu, oran limiti, tekrar deneme, başarısız işler, mükerrer olay önleme, karantina ve gönderim logları.
- Bot veya entegrasyon üzerinden kritik yönetim işlemleri ancak kimliği doğrulanmış kaynak, yetki, tekrar saldırısı koruması, işlem kaydı ve gerekli ek onay ile yapılabilmeli.

**Kabul:** Yapılandırılan bildirim kanalı gerçek test mesajı yollar; ağ hatasında tekrar deneme yapılır, aynı olay aynı alıcıya gereksiz tekrar gönderilmez.

## 09. Güvenlik ve sistem yönetimi

- Güvenli oturumlar, güçlü parola hash'i, hız sınırlama, şifre sıfırlama, e-posta doğrulama ve yöneticiler için 2FA.
- Rol/izin sistemi (sahip, yönetici, katalog, sipariş, finans, destek, pazarlama, salt-okunur); minimum ayrıcalık ve arka uç yetkilendirmesi.
- CSRF, XSS, SQL injection, yetkisiz nesne erişimi, güvenli dosya yükleme, SSRF ve kötü amaçlı form/bot koruması.
- Ödeme sağlayıcı anahtarları, banka bilgisi değişiklikleri, yönetici yetkileri ve güncellemelerde ek kimlik doğrulama ve denetim kaydı.
- Banka hesap yönetimi yalnız yetkili kullanıcılar; değişiklik geçmişi ve gerekli doğrulama/onay; ödeme yönlendirmeleri izinsiz veya otomatik olarak değiştirilemesin.
- Gizli ayarlar güvenli biçimde saklanmalı; dışa aktarmalarda, hata mesajlarında ve loglarda sızdırılmamalı. APP_KEY, parola ve gerçek erişim anahtarları Git deposuna konulmamalı.
- Otomatik veritabanı ve dosya yedekleri; ayarlanabilir sıklık, saklama süresi, güvenli depolama ve başarısı doğrulanan geri yükleme.
- Yönetici işlem geçmişi: kim, ne zaman, hangi kaydı değiştirdi, sonuç; hassas değerler maskelensin. Denetim kayıtları olağan admin CRUD ile silinememeli.
- Sistem sağlık ekranı: DB, cache, depolama, kuyruk, scheduler, SMTP, disk, gerekli PHP eklentileri, hata oranı ve son yedek.
- Veri minimizasyonu, kişisel veri erişim kontrolleri, iletişim tercihleri, saklama ve silme politikasına uygun araçlar. Politika metinleri mağazaya göre düzenlenebilir; yazılım tek başına mevzuata uygunluk garantisi değildir.
- Üretimde debug kapalı, HTTPS, güvenli cookie, uygun güvenlik başlıkları, bağımlılık denetimi ve düzenli güvenlik testleri.

**Kabul:** Yönetici rol denemeleri, yetkisiz erişim, CSRF/XSS, ödeme/banka hesabı değişikliğine yetkisiz istek, gizli bilgi sızıntısı ve yedekten geri yükleme testleri geçer.

## 10. Yapay zekâ özellikleri

- Ürün açıklaması, SEO başlığı/açıklaması, etiket ve kategori önerisi; otomatik çeviri, reklam metni.
- Akıllı arama ve ürün önerileri; ürün verisine dayalı müşteri destek asistanı.
- Satış özetleri ve stok ihtiyacı tahmini; tahminler kesin veri gibi sunulmasın.
- Sağlayıcı adaptörü, model, kullanım kotası, maliyet limiti, görev kuyruğu ve hata kaydı; API anahtarı güvenli saklanmalı.
- Yönetici tekli veya toplu içerik üretimi yapabilmeli; öneri ve mevcut içerik karşılaştırması, taslak ve onay akışı bulunmalı.
- Otomatik üretilen metinler doğrulanmamış ürün özellikleri, sağlık vaatleri, sahte müşteri yorumları veya yanıltıcı iddialar üretmemeli.
- Müşteriyle ilgili gereksiz kişisel bilgiler sağlayıcıya aktarılmamalı. Asistan gerçek sipariş verilerine ancak gerekli yetkilendirme ile erişmeli.
- Entegrasyon kapalı veya anahtarsızken temel e-ticaret özellikleri etkilenmemeli.

**Kabul:** Yapay zekâ modülü kapalıyken site çalışır; açıkken üretilen içerik taslak incelemesine alınır, kota ve hata durumları görünür.

## 11. Performans optimizasyonu

- WebP/AVIF ve uygun fallback, optimize edilmiş boyutlar, responsive images, gecikmeli yükleme ve gereksiz orijinal dosya sunumunun önlenmesi.
- Önbellek, Redis veya DB alternatifleri; doğru cache invalidation; fiyat/stok ve ödeme ekranında bayat finansal veri kullanılmamalı.
- CDN desteği, domain ve asset URL ayarları, storage bağlantısı, varlık versiyonlama, derlenmiş üretim varlıkları.
- Veritabanı indeksleri, sayfalama, eager loading, sorgu bütçeleri, büyük veri aktarımında chunk/batch.
- E-posta, dış aktarma, görsel işleme, entegrasyonlar arka plan işlerine aktarılmalı; sayfa isteğini bloke etmemeli.
- Mobil öncelikli performans ölçümü, ana sayfa/kategori/ürün/sepet/checkout için ölçülen sonuçlar, erişilebilirlik kontrolleri.
- Kuyruk ve scheduler için izlenebilirlik, hata ve tekrar deneme; arızalı servis temel alışverişi gereksiz yere durdurmamalı.
- Yük testi için temsili veri kümeleri ve kabul ölçütleri ROADMAP.md içinde tanımlanmalı. Sunucu kapasitesine bağlı sonuçlar dürüstçe ölçülmeli.

**Kabul:** Temel sayfalarda gereksiz N+1 sorgu, taşan mobil arayüz veya kritik performans hatası bulunmaz; ölçüm ve yük testi sonuçları dokümante edilir.

## 12. Modüler altyapı ve özellik yönetimi

- Tek kaynak kod; sektör bağımsız ürün ve dinamik kategori özellikleri, değiştirilebilir tema ve mağaza ayarları.
- Modül merkezi: üyelik, favori, karşılaştırma, yorum, kupon, sadakat, misafir alışveriş, banka havalesi, kart, kapıda ödeme, kargo, analitik, bildirim, terk sepet, yaş kontrolü, dil, para birimi, yapay zekâ ve diğer uygun özellikler.
- Her modülün etkinlik durumu, bağımlılığı, gerekli ayarları ve yetkilendirmesi belli olmalı. Devre dışı bırakma kayıtları silmemeli; yeniden açıldığında kontrollü şekilde kullanılabilmeli.
- Modüller için ortak menü, rota, doğrulama, olay, arayüz ve test sözleşmeleri.
- Mağaza tema bileşenleri veri katmanından ayrılmalı; tema değişimi ödeme ve sipariş servislerini değiştirmemeli.
- Güvenli temel modüller varsayılan etkin, harici hizmetler yapılandırılana kadar pasif. Zorunlu güvenlik modülleri pasifleştirilemez.

**Kabul:** Seçili bir modül admin panelinden kapatılıp açıldığında hem görünüm hem erişim doğru davranır; var olan kayıtlar korunur.

## 13. Terk edilmiş sepet, ödenmemiş sipariş ve e-posta pazarlaması

### 13.1 Yönetim menüleri
- Terk Edilmiş Sepetler
- Ödeme Bekleyen Siparişler
- E-posta Kampanyaları
- Otomasyon Kuralları
- E-posta Şablonları
- Gönderim Geçmişi

### 13.2 Terk edilmiş sepetler
- Sepet kimliği, üye/misafir, izinli ve mevcut iletişim adresi, ürün/variyasyon/adet, toplam, ilk/son işlem, son hatırlatma, gönderilen kupon, durum ve dönüşüm sonucu.
- Durumlar: active, abandoned, recovered, expired. Terk sayılma süresi ayarlanabilir; sayfa yenileme veya sıradan hareket yeni kayıt oluşturmamalı.
- İlgili müşteri, sepet tutarı, tarih, ürün/kategori, kaynak, gönderim ve dönüşüm durumuna göre filtrele.
- Tek kişiye e-posta, seçilen kişilere toplu gönderim ve tüm filtrelenmiş uygun kişilere toplu gönderim.
- Salt hatırlatma veya kişiye özel kuponlu hatırlatma; güvenli sepet geri yükleme bağlantısı. Geri yükleme sırasında güncel stok, fiyat ve kupon uygunluğu tekrar hesaplanmalı.

### 13.3 Ödenmemiş siparişler
- Sipariş numarası, müşteri, ödeme yöntemi, tutar, oluşturulma zamanı, son ödeme denemesi, mevcut ödeme durumu, hatırlatma ve kupon geçmişi.
- Duruma, ödeme yöntemine, tarih aralığına, tutara ve müşteri grubuna göre filtrele.
- Tekli/toplu hatırlatma, seçilen veya filtrelenen uygun müşterilere otomatik kupon ve güvenli ödeme bağlantısı.
- İndirim yalnız henüz ödenmemiş, uygun sipariş ya da yeni bir ödeme denemesinde sunucu tarafında uygulanmalı; fiyat değişikliği müşteri tarafından açıkça görülmeli. Önceki tutar, değişiklik, indirim ve yeni tutar işlem kaydında saklanmalı; tamamlanmış ödeme veya fatura geriye dönük değiştirilmemeli.
- Sipariş ödendi, tamamen iptal edildi, yeniden oluşturuldu veya geçersiz hale geldiyse ilgili hatırlatma kuyruğu durdurulmalı. Gönderilmek üzere olan iş, işlem anında siparişi tekrar kontrol etmeli.
- Süresi geçmiş, stok rezervasyonu bitmiş veya ödeme yöntemi kapatılmış siparişler için güvenli yeniden sipariş/ödeme başlatma akışı; geçersiz ödeme talimatı gönderilmemeli.

### 13.4 Otomasyon kuralları
- Yönetici kural oluşturabilmeli: olay (terk sepet veya ödenmemiş sipariş), gecikme, segment, minimum tutar, şablon, kupon türü/değeri, son kullanma, günlük limit, aktif/pasif, öncelik.
- Örnek senaryo (tamamı yapılandırılabilir, varsayılan olarak pasif): 30 dakika hatırlatma, 3 saat hatırlatma, 24 saatte %5 kupon, 48 saatte %10 kupon, 72 saatte son hatırlatma.
- Üye/misafir ayrımı, ürün/kategori, tutar, müşteri segmenti, ilk alışveriş, ödeme yöntemi ve kampanya tarih aralığı gibi koşullar.
- Aynı oturum, müşteri ve siparişe ait sepet/sipariş otomasyonları çakışmamalı. Aktif siparişe dönüşen sepette sepet hatırlatması durmalı.
- Kişi başına günlük ve kampanya başına toplam gönderim sınırı; yeniden satın almış veya kupon kullanmış alıcıya gönderilecek adımlar kontrol edilmeli.
- Otomasyonların durdurulması, yeniden başlatılması, tekli atlama, test modu; iptal edilen kampanyanın bekleyen kuyruğu gönderim yapmamalı.

### 13.5 Kampanya ve şablon merkezi
- Görsel e-posta editörü ve güvenli HTML/metin şablonları; konu, gönderici adı, yanıt adresi, dil, logo, renk, düğme, mobil önizleme.
- Tekli, seçili toplu veya filtrelenen tüm uygun alıcılara gönderim; test e-postası, hemen gönder, ileri tarih, taslak, planlı, gönderiliyor, tamamlandı, durduruldu, başarısız durumları.
- Gönderim öncesi uygun alıcı sayısı, hariç tutulanlar, kupon tipi ve tahmini toplam indirim etkisi; toplu alıcı seçimi açıkça onaylansın.
- SMTP ayarları, şifreli kimlik bilgileri, sağlayıcı adaptörü, teslimat doğrulaması, DNS/e-posta kimlik doğrulama (SPF/DKIM/DMARC) yapılandırma rehberi.
- Güvenli şablon yer tutucuları:
  - `{{customer_name}}`, `{{store_name}}`, `{{cart_items}}`, `{{cart_total}}`
  - `{{order_number}}`, `{{order_total}}`, `{{coupon_code}}`, `{{discount_amount}}`
  - `{{coupon_expiry}}`, `{{checkout_url}}`, `{{unsubscribe_url}}`
- Şablonda eksik yer tutucu ve bozuk bağlantılar önizlemede doğrulanmalı; HTML işlenirken güvenli kaçış uygulanmalı.
- Kampanya kuponları alıcıya özel ve izlenebilir olabilmeli; kupon, Bölüm 14 ile aynı kural motorunu kullanmalı.

### 13.6 Gönderim, izin ve raporlama
- Gerçek e-posta adresi olmayan misafire mesaj gönderilmez. İşlemsel bildirim ile pazarlama içeriği ayrı sınıflandırılmalı; indirim ve pazarlama mesajları yalnız gerekli iletişim izinlerini taşıyan alıcılara gitmeli.
- Pazarlama izni kaynağı, tarih ve durum kaydı; abonelikten çıkma, bastırma listesi, bounce ve şikâyet durumları; işlem anında yeniden kontrol.
- Kuyrukta batch gönderim, oran limiti, tekrar deneme, idempotency anahtarı, hata raporu; tüm alıcıları To/CC alanına koyma, kişiye özel gönder.
- Gönderim, kabul, teslimat (sağlayıcı tarafından doğrulanabiliyorsa), hata, bounce, tıklama ve açılma (izinli ve ölçülebiliyorsa) kayıtları birbirinden ayrılmalı; açılma/tıklama değerlerinin eksik veya yaklaşık olabileceği belirtilmeli.
- Geri kazanılan sepet ve sipariş, kupon kullanımı, ilişkilendirilebilir satış, indirim maliyeti ve dönüşüm raporu. Aynı sipariş birden fazla kampanya geliri olarak sayılmaz.

**Kabul:** Test ortamında terk sepetten ve ödenmemiş siparişten hem tekli hem seçili/toplu gönderim yapılır; kişiye özel kod ve güvenli bağlantı çalışır; ödeme, iptal, izin iptali, hatalı adres, limit, çakışma ve mükerrer iş testleri geçer.

## 14. Gelişmiş kupon ve indirim motoru

- Sabit tutar, yüzde, ücretsiz kargo, ilk alışveriş, SKU/kategori, müşteri/grup, sipariş ve kampanyaya özel kupon.
- Manuel ve otomatik kod, güvenli rastgele tek kullanımlık kod, toplu üretim, CSV çıkışı, kullanım geçmişi, tek müşteriye veya kampanyaya atama.
- Alt/üst sepet tutarı, maksimum indirim, minimum adet, dahil/hariç ürün/kategori, başlangıç/bitiş, toplam ve kişi başı kullanım limiti, çoklu kupon/birleştirme kuralları.
- Kargo/vergi ve ürün indirimlerinin uygulama sırası açıkça tanımlansın. Hediye çekleri ayrı bakiye ve hareket defteri ile yönetilsin.
- Rezervasyon, başarılı ödeme ile kullanımın kesinleşmesi, iptal/iade halinde iş kuralı, bir sipariş için tekrarlı tüketim engeli.
- Tek kullanımlık kodun eşzamanlı isteklerde iki kez harcanması önlenmeli; kod tahmin denemelerinde hız sınırı.
- Liste, arama, filtre, kopya kampanya, durdurma, toplu işlem, kullanım ve performans; kampanya durdurmak geçmiş siparişleri değiştirmemeli.

**Kabul:** Geçerli/geçersiz, süresi bitmiş, kişiye özel, stok değişmiş, minimum sepeti karşılamayan ve eşzamanlı kupon işlemleri otomatik testlerle doğrulanır.

## 15. GitHub, Plesk ve tek tıkla kurulum/güncelleme

### 15.1 Dağıtım paketi
- GitHub deposunda kaynak, lock dosyaları, migration, seed, test ve build adımları bulunmalı. Gerçek mağaza verisi ve sırlar repoda bulunmamalı.
- Sürümlenmiş GitHub Release: bağımlılık/build çıktısı dahil güvenli dağıtım paketi (veya belgelenmiş build yolu), sürüm notu, checksum ve doğrulama yöntemi.
- Tek tıkla kurulumun kapsamı: Plesk'te domain, PHP 8.4, TLS, doğru document root ve DB erişimi hazırlandıktan ve paket yüklendikten sonra web sihirbazıyla uygulamayı kur. DNS/SSL/DB oluşturma gibi ayrı sunucu ön koşulları sihirbazın yetkisini aşmamalı.
- Plesk Git dağıtımı veya SSH ile alternatif kurulum; diğer aboneliklere, PHP sürümlerine, servislerine veya dosyalarına müdahale edilmemeli.

### 15.2 Web kurulum sihirbazı (/install)
1. İlk açılışta kurulum sahibi için tek kullanımlık kurulum anahtarı/yerel güvenilir başlatma; herkese açık admin oluşturma engellenmeli.
2. PHP sürümü/eklentiler, yazılabilirlik, public document root, HTTPS, DB bağlantısı, disk, build dosyaları ve mevcut kurulum kontrolü.
3. Domain/APP_URL, mağaza adı, dil, para birimi, saat dilimi.
4. DB adı/host/kullanıcı/parola, güvenli bağlantı testi; uygulama DB kullanıcısı minimum gerekli yetkide.
5. İlk yönetici, güçlü parola, güvenli anahtar oluşturma.
6. Uygulama anahtarı ve .env güvenli oluşturma; migration, temel seed ve storage bağlantısı (izinli değilse açıklayıcı alternatif).
7. Kuyruk, scheduler, cache ve posta yapılandırma/sağlık testleri. Plesk zamanlanmış görev ve kuyruk çalıştırma rehberi.
8. Sistem kontrolleri, isteğe bağlı test/dummy kayıtlar yalnız yerel/test kurulumunda; kurulum sonunda admin giriş yönlendirmesi.
9. Kurulum kilidi: kurulum tamamlandığında rota erişimi engellenmeli; yeni bir istek mevcut veritabanını sıfırlayamamalı.
- Kurulum adımları tekrar çalıştırıldığında güvenli olmalı; hata olursa devam/geri alma/tespit mekanizması; var olan dolu DB veya .env üzerine habersiz yazılmamalı.
- Gizli bilgiler HTTP cevaplarında, komut loglarında veya kurulum hatalarında görünmemeli.

### 15.3 Komut satırı alternatifleri
- `bash install.sh`: ortam kontrolü, uygun bağımlılık kurulumu, migration, dosya izinleri, build/cache ve sağlık kontrolü; root varsayımı yapma; mevcut mağazada yıkıcı işlem yapma.
- `bash backup.sh`: DB + ilgili mağaza dosyaları + geri yükleme için gerekli metadata; güvenli konum, doğrulanmış arşiv.
- `bash restore.sh`: hedef mağaza ve doğrulanmış yedek açıkça seçilir; mevcut veriye etkisi gösterilir, geri dönüş onayı alınır.
- `bash update.sh`: sürüm kontrolü, doğrulanmış paket, uyumluluk kontrolü, yedek, bakım, migration, cache, doğrulama, başarısızlık halinde geri dönüş.

### 15.4 Admin güncelleme merkezi
- Mevcut sürüm, yeni doğrulanmış sürüm, changelog, gereksinimler, yedek durumu ve güncelleme geçmişi.
- Yalnız yüksek yetkili admin ve ek doğrulama ile başlatma. Çifte güncelleme engeli, bakım modu, aktif işler için güvenli durdurma, ön kontrol.
- Uygulama yazma yetkisi ve sunucu politikaları izin veriyorsa doğrulanmış güncelleme görevi; kısıtlı Plesk ortamında desteklenen CLI yolu.
- İmzalanmış/doğrulanmış paket kullan; web isteğinden keyfi shell komutu çalıştırma veya doğrulanmamış kod indirme.
- DB ve yüklemeler korunmalı. Geri alınamayan migration etkisi önceden belirtilmeli; geri dönüş gerektiğinde uyumlu kod ve DB yedeği birlikte değerlendirilmeli.
- Başarılı güncelleme sonrasında smoke test, sürüm kaydı ve bakım modundan çıkma.

**Kabul:** Temiz test ortamında web/CLI ile kurulum, ikinci kurulumun engellenmesi, sürüm yükseltme, dosya/veri koruma, başarısız güncelleme ve yedekten geri dönüş senaryoları çalışır. Gerçek Plesk testi yapılmadıysa ayrıca bekleyen dağıtım doğrulaması olarak raporlanır.

## 16. Bağımsız çoklu mağaza kurulum modeli

- Aynı GitHub reposundan birbirinden bağımsız domain/aboneliklerde uygulama kurulumu; varsayılan model ortak canlı DB kullanan SaaS değil, her mağazaya ayrı kurulumdur.
- Her mağazanın kendi DB, APP_KEY, domain, dosya depolaması, cache/queue ad alanı, SMTP, ödeme/kargo ayarları, müşteri, ürün, sipariş ve yönetici hesapları.
- Tema, logo, favicon, mağaza adı, marka, renk, dil, para birimi, saat dilimi, SEO ve iletişim ayarları kuruluma özel.
- Görevler/scheduler ve kuyruk çalışanları yanlış mağaza kaynağına erişmemeli. Yedek ve geri yükleme hedefi ilgili mağazaya doğrulanmalı.
- Domain değişikliğinde URL, canonical, paylaşım, feed, asset ve storage adresleri güncellenebilmeli; veri kaybı, kırık medya ve yanlış domain bağlantısı olmamalı.
- Sürüm güncellemeleri mağaza ayarlarını, kullanıcı yüklemelerini, müşteri ve sipariş kayıtlarını silmemeli; sürüm kontrolü kaynak kodla mağaza verisini birbirinden ayırmalı.
- Yeni mağaza boş üretim verisi ile kurulmalı; mevcut başka mağazanın müşterisi, siparişi veya gizli anahtarları aktarılmamalı.

**Kabul:** Aynı sürümden iki test mağazası kurulur; birinin tema, ürün, ödeme, bildirim, yedek veya güncelleme işlemleri diğerini etkilemez.

## 17. Codex çalışma kuralları, Git ve teslim kriterleri

### 17.1 Zorunlu repo yapısı ve belgeler
- AGENTS.md — Codex için kalıcı geliştirme kuralları.
- README.md — proje özeti, yerel başlatma, bağımlılıklar ve temel kullanım.
- ARCHITECTURE.md — modüller, veri modeli, güvenlik, olaylar ve entegrasyon sözleşmeleri.
- ROADMAP.md — 17 başlığın görev/bağımlılık/test ve tamamlanma durumları.
- CHANGELOG.md — kullanıcıyı etkileyen sürüm değişiklikleri.
- SECURITY.md — güvenlik politikası, gizli bilgi yönetimi ve sorumlu bildirim.
- INSTALL.md, UPDATE.md — Plesk/web/CLI kurulum, yedek, yükseltme ve sorun giderme.
- .env.example — yalnız örnek alanlar, gerçek anahtar/parola yok.
- install.sh, update.sh, backup.sh, restore.sh — idempotent, güvenli ve doğrulanabilir araçlar.
- composer.lock, frontend bağımlılık kilit dosyası, CI iş akışları, otomatik testler.
- Bu şartname repo kökünde veya docs/ altında korunmalı; değişiklikler karar kaydıyla izlenmeli.

### 17.2 Geliştirme kuralları
- Koddan önce mevcut yapıyı incele. Aynı fonksiyon için gereksiz ikinci servis veya tablo açma; bağımlılıkları ve migration riskini kontrol et.
- Göstermelik buton, sahte finansal işlem, sahte yorum, sabit demo sayaç, çalışmayan ayar veya üretimde test verisi bırakma.
- Test amaçlı mock ve fixture'lar yalnız test/yerel ortamlarda.
- Uygulama, yönetim arayüzü, rota, izin, veri modeli, hata/boş durum, çeviri ve test birlikte güncellenmeli.
- Küçük mantıksal commit'ler, anlamlı commit mesajı, gerektiğinde feature branch ve pull request; mevcut değişiklikleri veya kullanıcı verisini silme.
- Yıkıcı migration, veritabanı sıfırlama, güvenlik zayıflatma, canlı dağıtım veya başka Plesk aboneliğine müdahale için önceden açık onay al.
- Sorunları test raporunda açıkça belirt. Başarısız ya da çalıştırılamamış testleri başarılı ilan etme.
- Tema özgün olmalı, başka mağazanın tescilli arayüzü veya içeriği birebir kopyalanmamalı.
- Kod stilleri, lint, statik analiz, bağımlılık güvenlik kontrolleri, test ve asset build GitHub Actions üzerinde yürütülsün; hassas CI değişkenleri korunmalı.

### 17.3 Uygulama sırası (önerilen)
1. Aşama A — repo, mimari, veri modeli, CI, kimlik, roller, mağaza ve modül ayarları, kurulum iskeleti.
2. Aşama B — admin katalog, dinamik özellikler, stok, tema, mağaza arayüzü, arama ve ürün detayları.
3. Aşama C — sepet, checkout, sipariş, ödeme, kargo, iade, kupon ve finans kayıtları.
4. Aşama D — e-posta/bildirim altyapısı, terk sepet, ödenmemiş sipariş, kampanya ve otomasyon; sadakat ve satış artırıcı modüller.
5. Aşama E — SEO, reklam, canlı ziyaretçi, analitik, raporlar ve gelişmiş aktarım.
6. Aşama F — yapay zekâ, performans, güvenlik güçlendirmesi, tema ve sistem araçları.
7. Aşama G — GitHub release, Plesk kurulum, sürüm yükseltme, yedek/geri dönüş, iki ayrı mağaza testi ve son kabul.
Her aşama bağımsız ve çalışabilir teslim olmalı. Bağımlılıklar gerektirirse sırayı güncelle ve ROADMAP.md'de gerekçelendir.

### 17.4 Asgari test matrisi
- Temel kullanıcı ve yönetici erişimi, rol bazlı izinler; ürün/kategori/varyasyon CRUD; mobil/masaüstü.
- Misafir/üyeli sepet; sunucu fiyat doğrulama; stok rezervasyonu; sipariş, ödeme başarısı/hatası, webhook tekrarları, iade.
- Kupon sınırları ve çakışma, sadakat, kampanyalar, misafir iletişim tercihleri.
- Terk sepet, ödenmemiş sipariş, tekli/toplu e-posta, otomasyonlar, kuponlu bağlantı, ödeme sonrası durma ve abonelikten çıkma.
- SEO, feed, reklam dönüşüm tekrarları, analitik ölçümleri, canlı ziyaretçi süre aşımı.
- Aktarım, kötü dosya/URL, SMTP hata/tekrar deneme, queue/scheduler, yapay zekâ pasif durum.
- Kurulum, ikinci kurulum, güncelleme, migration, geri yükleme, iki mağaza izolasyonu.
- Güvenlik: CSRF, XSS, yetkisiz nesne erişimi, sahte webhook, giriş hız sınırı, hassas ayarlar, gizli veri sızıntısı.
- Tarayıcı smoke ve görsel kontroller, üretim build'i, örnek yük ve sorgu ölçümü.

### 17.5 Tamamlanmış sayılma şartı
Her görev için gerçek çalışan özellik, yönetilebilir ayar, rol kontrolü, veri doğrulama, hata durumu, otomatik test, mobil kontrol (arayüz varsa), ilgili doküman ve migration/rollback etkisi bulunmalı. Test edilemeyen dış hizmetler açıkça işaretlenmeli. Tüm 17 bölüm ROADMAP.md içinde kabul kriterleriyle eşleştirilmeli.

Nihai teslimde GitHub deposu, doğrulanabilir sürüm paketi, kurulum rehberi, test sonuçları, Plesk kontrol listesi, güncelleme ve geri yükleme rehberi ile bilinen sınırlamalar bulunmalı. Bu şartname tek başına yazılımın tamamlandığı anlamına gelmez; kabul testleri gerçek çalışan sistemde geçmelidir.

---

**Codex'e kısa uygulama komutu:**
Bu şartnameyi ve repo kurallarını oku. Önce repo analizi, ARCHITECTURE.md ve 17 kapsamın tamamını kapsayan ROADMAP.md hazırla. Ardından bağımlılık sırasını izleyerek Aşama A'dan geliştirmeye başla. Her aşamayı kod, test ve dokümantasyonla bitir; gerçekten çalıştırdığın doğrulamaları, başarısızlıkları ve kalan görevleri raporla. Üretim dağıtımı ve yıkıcı işlemlerde ayrıca izin al.
