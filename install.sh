#!/usr/bin/env bash
set -euo pipefail
umask 027
cd "$(dirname "${BASH_SOURCE[0]}")"

php_bin=${ETICARET_PHP_BIN:-php}
composer_bin=${ETICARET_COMPOSER_BIN:-$(command -v composer || true)}

if ! "$php_bin" -r 'exit(PHP_VERSION_ID >= 80400 && PHP_VERSION_ID < 80500 ? 0 : 1);'; then
    echo 'PHP 8.4 gerekli. Plesk için ETICARET_PHP_BIN ile ilgili PHP yolunu verin.' >&2
    exit 1
fi
if [[ ! -f .env || -z "$composer_bin" ]]; then
    echo 'Uygulamaya özel .env ve Composer 2 PHP giriş dosyası gereklidir. INSTALL.md dosyasına bakın.' >&2
    exit 1
fi
if [[ -f bootstrap/cache/config.php ]]; then
    echo 'Kurulum betiği önbelleğe alınmış yapılandırma ile çalışmaz. Mevcut mağazada UPDATE.md dosyasını izleyin.' >&2
    exit 1
fi
if [[ ! -w storage || ! -w bootstrap/cache ]]; then
    echo 'storage/ ve bootstrap/cache/ dizinleri kurulum kullanıcısı tarafından yazılabilir olmalıdır.' >&2
    exit 1
fi

if ! command -v flock >/dev/null; then
    echo 'Kurulum işlemini kilitlemek için flock gerekli.' >&2
    exit 1
fi
exec 9>bootstrap/cache/store-install.lock
if ! flock -n 9; then
    echo 'Bu mağaza için başka bir kurulum çalışıyor.' >&2
    exit 1
fi

"$php_bin" "$composer_bin" install --no-interaction --no-dev --prefer-dist --optimize-autoloader
"$php_bin" artisan store:install-check
if [[ ! -s public/build/manifest.json ]]; then
    npm ci
    npm run build
fi
if [[ ! -s public/build/manifest.json ]]; then
    echo 'Derlenmiş varlıklar bulunamadı.' >&2
    exit 1
fi

if "$php_bin" -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); exit(filled(config("app.key")) ? 1 : 0);'; then
    "$php_bin" artisan key:generate --force
fi

CACHE_STORE=file "$php_bin" artisan migrate --force --isolated
"$php_bin" artisan store:install-check --installed
