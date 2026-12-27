#!/usr/bin/env bash
set -euo pipefail

if (( $# != 1 )) || [[ ! $1 =~ ^[a-zA-Z0-9_]+$ ]]; then
    echo 'Kullanım: test-focused.sh TEST_SINIFI_VEYA_METODU' >&2
    exit 2
fi

repo_root=$(cd "$(dirname "${BASH_SOURCE[0]}")/../../../.." && pwd)
cd "$repo_root"
if [[ -f bootstrap/cache/config.php ]]; then
    echo 'Önce yerel yapılandırma önbelleğini temizleyin.' >&2
    exit 2
fi

export APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL=
export CACHE_STORE=array QUEUE_CONNECTION=sync MAIL_MAILER=array SESSION_DRIVER=array
exec php artisan test --filter="$1" --fail-on-empty-test-suite
