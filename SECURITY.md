# Güvenlik

Güvenlik bulgularını çevrimiçi herkese açık bir issue yerine depo sahibine özel olarak iletin. Depoda özel güvenlik bildirimi etkinse GitHub Security sekmesini kullanın. Etkilenen sürümü, etkiyi ve güvenli doğrulama bilgilerini ekleyin. Müşteri verisi, parola veya canlı erişim anahtarı paylaşmayın.

Mağazaya özel `.env`, APP_KEY, DB ve SMTP kimlik bilgileri ile 2FA kurtarma kodlarını kaynak dışında saklayın. Çalışma ortamı sırlarını ve hata loglarını mağaza dışına açmayın. Üretimde HTTPS, güvenli oturum çerezi ve kapalı debug kullanın. Mevcut denetimler ve kalan doğrulamalar [ROADMAP.md](ROADMAP.md) içindedir.
