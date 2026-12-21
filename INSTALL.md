# Kurulum

Bu belge ilk uygulama diliminin çalışma zamanı ön koşullarını ve doğrulama durumunu içerir. Geliştirme kurulumu [README.md](README.md) içindedir.

## Plesk kontrol listesi

- Mağazaya özel Plesk aboneliği veya yalıtılmış uygulama çalışma alanı, alan adı, geçerli TLS ve PHP 8.4.
- Belge kökü Laravel `public/` dizini. Uygulama kaynakları, `.env`, loglar, Composer bağımlılıkları ve veritabanı yedekleri web kökünün dışında.
- Kurulum başına ayrı DB kullanıcısı ve DB, APP_KEY ve depolama. Uygulama hesabı için yalnız `storage/` ve `bootstrap/cache/` içinde gereken yazma yetkileri.
- `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`. Doğrulanmış SMTP, mağazaya özel gönderici, cache ve kuyruk.
- Sunucuda Composer 2 ile kilitli üretim bağımlılıkları. Önceden derlenmiş `public/build` veya Node.js 24 ile `npm ci` ve `npm run build`.
- Kurulumdan sonra oturum, e-posta, 2FA, yazma yetkileri ve hata/log erişimi doğrulaması.

Web sihirbazı, kurulum kilidi, paket, Plesk zamanlayıcısı, veritabanı ve dosya yedekleme araçları ve gerçek Plesk kabulü [ROADMAP.md](ROADMAP.md) içinde açık görevlerdir.
