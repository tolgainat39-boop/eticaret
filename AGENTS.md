# Depo çalışma kuralları

Bağlayıcı kaynak [ana şartnamedir](E-Ticaret-Ana-Proje-Sartnamesi.md). Kapsamı değiştirmeden [geliştirme sırasını](ROADMAP.md) ve [mimari kararları](ARCHITECTURE.md) güncelle.

- Yeni işten önce mevcut kodu, HTTP giriş noktalarını, izinleri, migration zincirini ve testleri incele.
- Her özellikte uygulanabilir mağaza ve yönetim akışlarını, sunucu doğrulamasını, izinleri, veriyi, erişilebilirliği, hata durumlarını ve otomatik testleri birlikte teslim et.
- Üretimde örnek kayıt, sahte işlem, çalışmayan kontrol ve yapılandırılmamış entegrasyon sunma. Test verilerini test ortamıyla sınırla.
- PHP 8.4, kilitli Composer/npm, MySQL/MariaDB ve Laravel public belge kökü sözleşmelerini koru.
- Para hesapları sunucuda ve en küçük para biriminde yapılır. Sipariş ve ödeme geçmişini geriye dönük değiştirme.
- Sırları kaynak koduna, hata yanıtlarına, test çıktılarına ve denetim kayıtlarına ekleme. Yetkiyi her yazma ve hassas okuma girişinde sunucuda denetle.
- Küçük, tutarlı değişiklikler yap. Kullanıcı değişikliklerini koru. Yıkıcı migration, veri sıfırlama ve canlı dağıtım için açık onay gerekir.
- Aşama sonlarında ROADMAP.md dosyasına çalıştırılan komutları, gerçek sonuçları, ortamı ve açık kabul maddelerini işle.

Yeni oturumda [PROJECT_MEMORY.md](PROJECT_MEMORY.md) içinden ilgili aşamayı ve dosya girişlerini bul. `.agents/skills/` içinden yalnız görevin gerektirdiği beceriyi yükle. İlgili testle başla, aşama tesliminde kabul matrisini çalıştır. Aşama sonunda hafızayı ve ROADMAP.md durumunu güncelle. Hedefli arama kullan ve bağımlılık, derleme, cache ve log dosyalarına yalnız hata kaynağı gerektirdiğinde bak.
