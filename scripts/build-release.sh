#!/usr/bin/env bash
set -euo pipefail
umask 077

repo=$(git -C "$(dirname "${BASH_SOURCE[0]}")" rev-parse --show-toplevel)
version=${1:?Sürüm gerekli: örnek v0.1.0-rc.1}
output=${2:?Çıktı dizini gerekli}
ref=${3:-HEAD}
[[ $version =~ ^v[0-9]+\.[0-9]+\.[0-9]+(-[0-9A-Za-z]+([.-][0-9A-Za-z]+)*)?$ ]] || {
    echo 'Geçersiz sürüm biçimi.' >&2
    exit 1
}
revision=$(git -C "$repo" rev-parse --verify --end-of-options "$ref^{commit}")
mkdir -p "$output"
output=$(cd "$output" && pwd)
work=$(mktemp -d)
trap 'rm -rf -- "$work"' EXIT
archive="eticaret-$version.tar.gz"

git -C "$repo" archive --prefix=eticaret/ "$revision" | tar -x -C "$work"
cd "$work/eticaret"
if find . -type f -name '.env*' ! -name '.env.example' -print -quit | read -r env_file; then
    echo 'Arşivde mağazaya özel ortam dosyası bulundu.' >&2
    exit 1
fi
npm ci --no-audit --no-fund
npm run build
test -s public/build/manifest.json
rm -rf -- node_modules
printf '%s\n%s\n' "$version" "$revision" > RELEASE

cd "$work"
timestamp=$(git -C "$repo" show -s --format=%ct "$revision")
tar --sort=name --mtime="@$timestamp" --owner=0 --group=0 --numeric-owner -cf - eticaret | gzip -n > "$archive"
sha256sum "$archive" > "$archive.sha256"
cp -- "$archive" "$archive.sha256" "$output/"
