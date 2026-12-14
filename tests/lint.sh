#!/usr/bin/env bash
# Periksa sintaks seluruh berkas PHP. Pemakaian: bash tests/lint.sh
cd "$(dirname "$0")/.." || exit 1
fail=0
while IFS= read -r f; do
  out=$(php -l "$f" 2>&1) || { echo "$out"; fail=1; }
done < <(find backend frontend public -name '*.php' | sort)
[ $fail -eq 0 ] && echo "Sintaks PHP: semua berkas OK" || exit 1
