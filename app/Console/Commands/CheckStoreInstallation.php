<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class CheckStoreInstallation extends Command
{
    protected $signature = 'store:install-check {--installed : Require the application schema and its initial settings}';

    protected $description = 'Check application prerequisites without changing data';

    public function handle(): int
    {
        if (app()->isProduction()
            && (config('app.debug') || parse_url((string) config('app.url'), PHP_URL_SCHEME) !== 'https'
                || ! parse_url((string) config('app.url'), PHP_URL_HOST) || ! config('session.secure')
                || ! in_array(config('database.default'), ['mysql', 'mariadb'], true))) {
            $this->error('Üretimde HTTPS, güvenli oturum çerezi, MySQL/MariaDB ve kapalı debug gerekir.');

            return self::FAILURE;
        }

        try {
            $tables = array_column(Schema::getTables(), 'name');
            if ($tables !== []) {
                if (! in_array('migrations', $tables, true)
                    || ! DB::table('migrations')->where('migration', '2026_01_01_000000_create_store_foundation')->exists()) {
                    $this->error('Veritabanında tanınmayan tablolar veya tamamlanmamış mağaza kurulumu var.');

                    return self::FAILURE;
                }

                if (! filled(config('app.key'))) {
                    $this->error('Mevcut mağaza için özgün APP_KEY gereklidir.');

                    return self::FAILURE;
                }
            }

            if (! $this->option('installed')) {
                return self::SUCCESS;
            }

            if (! $this->checkSchema() || ! filled(config('app.key'))) {
                $this->error('Kurulum şeması veya uygulama anahtarı eksik.');

                return self::FAILURE;
            }
        } catch (Throwable) {
            $this->error('Veritabanı ve şema denetimi başarısız. Bağlantı ve veritabanı izinlerini kontrol edin.');

            return self::FAILURE;
        }

        $this->info('Mağaza şeması ve temel ayarlar doğrulandı.');

        return self::SUCCESS;
    }

    private function checkSchema(): bool
    {
        foreach (['users', 'store_settings', 'audit_logs', 'jobs', 'cache', 'sessions', 'categories', 'products', 'variants', 'stock_movements', 'carts', 'cart_items', 'orders', 'order_items', 'product_images', 'order_returns', 'brands', 'coupons'] as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return DB::table('store_settings')->where('id', 1)->exists();
    }
}
