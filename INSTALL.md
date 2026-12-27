# Kurulum

Bu belge ilk uygulama diliminin çalışma zamanı ön koşullarını ve doğrulama durumunu içerir. Geliştirme kurulumu [README.md](README.md) içindedir.

## CLI kurulumu

Mağazaya özel veritabanı ve TLS/domain'i hazırlayın. `.env.example` dosyasından mağazaya özel `.env` oluşturup DB, APP_URL, oturum ve SMTP değerlerini düzenleyin. Temiz veritabanı için APP_KEY boş kalabilir. Mevcut kurulumda ilk anahtarı koruyun.

```bash
ETICARET_PHP_BIN=/opt/plesk/php/8.4/bin/php ETICARET_COMPOSER_BIN=/tam/yol/composer.phar bash install.sh
/opt/plesk/php/8.4/bin/php artisan store:create-owner admin@example.org
```

Betiğin derlenmiş varlıklar pakete dahil edilmediyse Node.js 24 ve npm'e ihtiyacı vardır. Aynı mağazadaki eşzamanlı betik çalıştırmaları kilitlenir. Betik tanınmayan dolu veritabanını ve özgün anahtarı eksik mevcut mağazayı reddeder. Başarılı kurulumu şema ve ilk mağaza ayar kaydı üzerinden doğrular.

## Plesk kontrol listesi

- Mağazaya özel Plesk aboneliği veya yalıtılmış uygulama çalışma alanı, alan adı, geçerli TLS ve PHP 8.4.
- Belge kökü Laravel `public/` dizini. Uygulama kaynakları, `.env`, loglar, Composer bağımlılıkları ve veritabanı yedekleri web kökünün dışında.
- Kurulum başına ayrı DB kullanıcısı ve DB, APP_KEY ve depolama. Uygulama hesabı için yalnız `storage/` ve `bootstrap/cache/` içinde gereken yazma yetkileri.
- `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`. Doğrulanmış SMTP, mağazaya özel gönderici, cache ve kuyruk.
- Sunucuda Composer 2 ile kilitli üretim bağımlılıkları. Önceden derlenmiş `public/build` veya Node.js 24 ile `npm ci` ve `npm run build`.
- Kurulumdan sonra oturum, e-posta, 2FA, yazma yetkileri ve hata/log erişimi doğrulaması.

Web sihirbazı, web kurulum kilidi, Plesk zamanlayıcısı, veritabanı ve dosya yedekleme araçları ve gerçek Plesk kabulü [ROADMAP.md](ROADMAP.md) içinde açık görevlerdir.

## Doğrulanabilir dağıtım paketi

GitHub Actions içindeki **Release package** iş akışı veya Node.js 24, Git ve GNU tar bulunan bir ortamda aşağıdaki komut, seçilen Git revizyonundan kaynak ve derlenmiş mağaza varlıklarını paketler.

```bash
bash scripts/build-release.sh v0.1.0-rc.1 /tam/yol/paketler HEAD
cd /tam/yol/paketler
sha256sum --check eticaret-v0.1.0-rc.1.tar.gz.sha256
tar -xzf eticaret-v0.1.0-rc.1.tar.gz
```

Paketin `RELEASE` dosyası sürüm ve kaynak commit'ini içerir. Doğrulamadan sonra yeni abonelikte paketi açın, uygulamaya özel `.env` dosyasını hazırlayın ve CLI kurulumunu çalıştırın. Composer üretim bağımlılıklarını kilit dosyasından kurar. Paket derlenmiş varlıkları içerdiği için kurulum sunucusunda Node.js gerekmez.
