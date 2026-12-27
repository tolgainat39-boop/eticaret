# Güncelleme

Sürümlenmiş yükseltme, yedek ve geri yükleme araçları geliştirme planının G aşamasındadır. Geçerli ilerleme [ROADMAP.md](ROADMAP.md) içindedir.

Yerel geliştirme checkout'unda kaynak revizyonunu güncelledikten sonra `composer install`, `npm ci`, `npm run build` ve `php artisan migrate:status` çalıştırın. Bekleyen migration'ları ve etkilerini inceleyip yerel verinizi yedekledikten sonra `php artisan migrate` ile uygulayın. Mevcut `.env`, APP_KEY, depolama ve veri dosyalarını koruyun.
