#!/usr/bin/env bash
# Full check: lint every PHP file, run the HTTP smoke test (every page, every role) and the
# write-flow tests, all against a throwaway test database — the live demo data is never touched.
# Usage (Git Bash, XAMPP running):  bash tests/run.sh
cd "$(dirname "$0")/.." || exit 1
PHP=/c/xampp/php/php.exe; [ -x "$PHP" ] || PHP=php
fail=0

echo "== lint =="
while IFS= read -r f; do "$PHP" -l "$f" >/dev/null 2>&1 || { "$PHP" -l "$f"; fail=1; }; done < <(find . -name '*.php' -not -path './storage/*')
[ $fail = 0 ] && echo "all PHP files OK"

# Everything below runs on a separate database (gh_school360_test): the live demo data is never touched,
# so the app stays usable while the tests run. PHP on the command line follows DB_NAME; the web requests the
# tests make carry a one-off X-Test-DB token (sent by curl from a private .curlrc) that config.php checks.
export DB_NAME=gh_school360_test
TOKEN=$("$PHP" -r 'echo bin2hex(random_bytes(16));')
printf '%s' "$TOKEN" > storage/test-db.token
export CURL_HOME=$(mktemp -d)
printf 'header = "X-Test-DB: %s"
' "$TOKEN" > "$CURL_HOME/.curlrc"; cp "$CURL_HOME/.curlrc" "$CURL_HOME/_curlrc"
cleanup() { rm -f storage/test-db.token; rm -rf "$CURL_HOME"; /c/xampp/mysql/bin/mysql -uroot -e 'DROP DATABASE IF EXISTS gh_school360_test' 2>/dev/null; }
trap cleanup EXIT

echo "== build test database =="; "$PHP" database/install.php --fresh | tail -1
bash tests/smoke.sh    || fail=1
bash tests/flows.sh    || fail=1
bash tests/academic.sh || fail=1
echo "== test database removed (live demo data untouched) =="

[ $fail = 0 ] && echo "ALL TESTS PASSED" || { echo "SOME TESTS FAILED"; exit 1; }
