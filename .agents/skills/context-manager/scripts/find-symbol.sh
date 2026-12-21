#!/usr/bin/env bash
set -euo pipefail

if (( $# < 2 )); then
    echo 'Kullanım: find-symbol.sh SİMGE DOSYA_VEYA_DİZİN [...]' >&2
    exit 2
fi

symbol=$1
shift
rg --line-number --fixed-strings --max-count 8 --max-columns 240 \
    --glob '!**/{vendor,node_modules,cache,build,logs}/**' -- "$symbol" "$@" |
    awk 'NR <= 40'
