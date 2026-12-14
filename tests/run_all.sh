#!/usr/bin/env bash
# Menjalankan seluruh pengujian. Prasyarat: MySQL/MariaDB berjalan, klien `mysql` ada, python3 ada.
# Pemakaian:  bash tests/run_all.sh [PORT]      (database akan DIIMPOR ULANG -> hanya untuk database uji!)
cd "$(dirname "$0")/.." || exit 1
PORT="${1:-8080}"; URL="http://localhost:$PORT/"
set -e
bash tests/lint.sh
mysql -uroot < database/klinik_pratama_sehati.sql
APP_URL="$URL" APP_DEBUG=true php -S "localhost:$PORT" -t public public/index.php >/tmp/klinik_test_server.log 2>&1 &
SRV=$!; trap 'kill $SRV 2>/dev/null' EXIT; sleep 2
python3 tests/cek_erd.py | tail -1
python3 tests/e2e_test.py "$URL" | grep -E "GAGAL|HASIL"
mysql -uroot klinik_pratama_sehati -e "delete from login_logs"
python3 tests/crawl_test.py "$URL" 'Sehati#2026' | grep -E "!!|TOTAL"
echo "Galat PHP di log server: $(grep -c 'PHP \(Warning\|Notice\|Deprecated\|Fatal\)' /tmp/klinik_test_server.log || true)"
