#!/bin/sh
# Inbox v3 STAGING runner. Runs inside php:8.3-fpm-alpine of the separate compose project "motherstaging".
# It never touches the live stack: own database, own network, own volumes. Only sample data. No SMS / chat gateway keys exist here.
# Stages: Laravel + CURRENT main code -> migrate -> NEW code (inbox-v3) -> migrate --pretend / migrate / rollback / migrate -> real tests -> EXPLAIN -> serve.
set -u
RES=/srv/results; mkdir -p "$RES"
RAW=https://raw.githubusercontent.com/modinalink-commits/dutyfreeshopbd
note() { echo "[stg $(date +%H:%M:%S)] $*"; }
PG() { PGPASSWORD="$DB_PASSWORD" psql -h db -U mother -d mother -v ON_ERROR_STOP=1 "$@"; }
php_conf() {
cat > /usr/local/etc/php/conf.d/zz-stg.ini <<'INI'
expose_php=0
memory_limit=512M
upload_max_filesize=25M
post_max_size=30M
INI
cat > /usr/local/etc/php-fpm.d/zz-pool.conf <<'POOL'
[www]
pm = dynamic
pm.max_children = 10
pm.start_servers = 3
pm.min_spare_servers = 2
pm.max_spare_servers = 5
request_terminate_timeout = 60s
POOL
}
serve() {
  chown -R www-data:www-data /srv/app/storage /srv/app/bootstrap/cache 2>/dev/null
  chmod -R u+rwX,g+rwX /srv/app/storage /srv/app/bootstrap/cache 2>/dev/null
  pgrep -x php-fpm >/dev/null 2>&1 || php-fpm -D
}
loop() { while true; do [ -f "$RES/report.txt" ] && cat "$RES/report.txt"; sleep 900; done; }

if [ "$(cat $RES/RUN 2>/dev/null)" != "${RUN_ID:-1}" ]; then note "fresh run ${RUN_ID:-1}: clean schema + app dir"; apk add --no-cache postgresql-client >/dev/null 2>&1; rm -rf "$RES" /srv/app; mkdir -p "$RES"; until PGPASSWORD="$DB_PASSWORD" psql -h db -U mother -d mother -qc "drop schema public cascade; create schema public;" 2>/dev/null; do sleep 2; done; echo "${RUN_ID:-1}" > "$RES/RUN"; fi
if [ -f "$RES/DONE" ]; then note "already built: restart only"; php_conf; serve; loop; fi

note "NEW_REF=$NEW_REF BASE_REF=$BASE_REF"
note "1/9 runtime"
apk add --no-cache postgresql-dev postgresql-client libpq git unzip >/dev/null 2>&1 || note "apk problem"
docker-php-ext-install pdo_pgsql pcntl >/dev/null 2>&1; php -m | grep -q pdo_pgsql && note "pdo_pgsql ok" || { note "pdo_pgsql MISSING"; }
wget -qO /usr/local/bin/composer https://getcomposer.org/download/latest-stable/composer.phar && chmod +x /usr/local/bin/composer
php_conf

note "2/9 Laravel skeleton"
cd /srv
[ -f app/artisan ] || COMPOSER_ALLOW_SUPERUSER=1 composer create-project laravel/laravel app --no-interaction --prefer-dist -q 2>&1 | tail -3
[ -f app/artisan ] || { note "FATAL: Laravel not installed"; sleep 100000; }
LV=$(cd app && php artisan --version 2>/dev/null); note "$LV, PHP $(php -r 'echo PHP_VERSION;')"

overlay() { # $1 = commit sha
  RU="$RAW/$1/mother-platform"; cd /srv/app
  wget -q -T 30 -t 3 -O /tmp/manifest.txt "$RU/manifest.txt" || { note "manifest download failed"; return 1; }
  sed -i '/^$/d' /tmp/manifest.txt; grep -v '[*?[]' /tmp/manifest.txt > /tmp/manifest.f; rm -f /tmp/dl.fail
  xargs -P 8 -I{} sh -c 'mkdir -p "$(dirname "{}")"; wget -q -T 30 -O "{}" "'"$RU"'/overlay/{}" || { sleep 2; wget -q -T 30 -O "{}" "'"$RU"'/overlay/{}"; } || echo "{}" >> /tmp/dl.fail' < /tmp/manifest.f
  [ -f /tmp/dl.fail ] && { note "download failures: $(head -3 /tmp/dl.fail | tr '\n' ' ')"; return 1; }
  note "overlay $(echo "$1" | cut -c1-8): $(wc -l < /tmp/manifest.f) files"
}

note "3/9 .env (own database, mail to log, no gateway keys)"
cd /srv/app; [ -e .env ] || cp .env.example .env
sed -i "s|^APP_ENV=.*|APP_ENV=production|; s|^APP_DEBUG=.*|APP_DEBUG=false|; s|^LOG_LEVEL=.*|LOG_LEVEL=warning|; s|^APP_NAME=.*|APP_NAME=\"Mother STAGING\"|; s|^APP_URL=.*|APP_URL=${STG_URL}|; s|^DB_CONNECTION=.*|DB_CONNECTION=pgsql|; s|^# DB_HOST=.*|DB_HOST=db|; s|^DB_HOST=.*|DB_HOST=db|; s|^# DB_PORT=.*|DB_PORT=5432|; s|^DB_PORT=.*|DB_PORT=5432|; s|^# DB_DATABASE=.*|DB_DATABASE=mother|; s|^DB_DATABASE=.*|DB_DATABASE=mother|; s|^# DB_USERNAME=.*|DB_USERNAME=mother|; s|^DB_USERNAME=.*|DB_USERNAME=mother|; s|^# DB_PASSWORD=.*|DB_PASSWORD=${DB_PASSWORD}|; s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASSWORD}|; s|^SESSION_DRIVER=.*|SESSION_DRIVER=cookie|; s|^CACHE_STORE=.*|CACHE_STORE=file|; s|^QUEUE_CONNECTION=.*|QUEUE_CONNECTION=sync|; s|^MAIL_MAILER=.*|MAIL_MAILER=log|" .env
grep -q '^APP_KEY=base64' .env || php artisan key:generate --force >/dev/null
until php -r 'new PDO("pgsql:host=db;dbname=mother","mother",getenv("DB_PASSWORD"));' 2>/dev/null; do note "waiting for db"; sleep 2; done

note "4/9 BASE = current main code ($(echo "$BASE_REF" | cut -c1-8)): install, migrate"
overlay "$BASE_REF" || { note "FATAL overlay base"; sleep 100000; }
rm -f database/migrations/0001_01_01_000000_create_users_table.php.bak
# main has an ordering quirk on an EMPTY database (2026_11_02_000003 reads orders.legacy_order_id, added later by _000016; live DB already has it): add that one column in staging, then continue
php artisan migrate --force > "$RES/migrate_base.out" 2>&1; RC=$?
if [ $RC -ne 0 ] && grep -q 'legacy_order_id' "$RES/migrate_base.out"; then note "base migrate hit the known fresh-DB ordering quirk (orders.legacy_order_id): adding the column in STAGING only and retrying"; PG -qc 'alter table orders add column if not exists legacy_order_id bigint null' ; php artisan migrate --force >> "$RES/migrate_base.out" 2>&1; RC=$?; fi
echo "base migrate exit=$RC migrations=$(PG -Atc 'select count(*) from migrations')"
tail -25 "$RES/migrate_base.out" | cut -c1-300
php artisan mother:install >/dev/null 2>&1 || note "(mother:install reported a problem)"
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction -q 2>&1 | tail -2
serve
# the EXISTING ownership regression suite on CURRENT main code first (baseline: were those failures already there before inbox v3?)
mkdir -p /srv/tests; wget -q -O /srv/tests/chat_ownership_test.php "$RAW/$BASE_REF/mother-platform/tests/chat_ownership_test.php" || wget -q -O /srv/tests/chat_ownership_test.php "$RAW/$NEW_REF/mother-platform/tests/chat_ownership_test.php"
note "php extensions for the crash test: posix_kill=$(php -r 'echo function_exists("posix_kill")?"yes":"NO";') proc_open=$(php -r 'echo function_exists("proc_open")?"yes":"NO";')"; TEST_APP=/srv/app APP_ENV=testing php /srv/tests/chat_ownership_test.php > "$RES/ownership_base.out" 2>&1; echo $? > "$RES/ownership_base.rc"
PG -qc "update users set active=true" >/dev/null 2>&1
note "baseline (current main) ownership suite: $(grep -E 'passed' "$RES/ownership_base.out" | tail -1)"

note "5/9 NEW code (inbox-v3 $(echo "$NEW_REF" | cut -c1-8)) + migration checks"
overlay "$NEW_REF" || { note "FATAL overlay new"; sleep 100000; }
COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --optimize --no-interaction -q 2>&1 | tail -2
mkdir -p /srv/tests; for f in chat_ownership_test.php inbox_v3_laravel_test.php inbox_v3_explain.php inbox_v3_seed_sample.php inbox_v4_search_test.php; do wget -q -O "/srv/tests/$f" "$RAW/$NEW_REF/mother-platform/tests/$f" || note "test download failed: $f"; done
{
  echo "### pending migrations before:"; php artisan migrate:status 2>&1 | grep -i pending
  echo "### php artisan migrate --pretend"; php artisan migrate --pretend --force 2>&1 | grep -v '^$'
  echo "### migrate (real)"; S=$(date +%s%N); php artisan migrate --force 2>&1 | tail -15 | cut -c1-300; E=$(date +%s%N); echo "took $(( (E - S) / 1000000 )) ms"
  echo "### after migrate: column / index / table"
  PG -Atc "select 'column reopened_at: '||count(*) from information_schema.columns where table_name='chat_threads' and column_name='reopened_at'"
  PG -Atc "select 'index: '||indexdef from pg_indexes where indexname='chat_threads_reopened_at_ix'"
  PG -Atc "select 'index valid: '||indisvalid from pg_index where indexrelid='chat_threads_reopened_at_ix'::regclass"
  PG -Atc "select 'table chat_follow_events: '||count(*) from information_schema.tables where table_name='chat_follow_events'"
  echo "### migrate:rollback --step=1"; php artisan migrate:rollback --step=1 --force 2>&1 | tail -3
  PG -Atc "select 'after rollback: column='||(select count(*) from information_schema.columns where table_name='chat_threads' and column_name='reopened_at')||' index='||(select count(*) from pg_indexes where indexname='chat_threads_reopened_at_ix')||' table='||(select count(*) from information_schema.tables where table_name='chat_follow_events')"
  echo "### migrate again"; php artisan migrate --force 2>&1 | tail -3
  PG -Atc "select 'after re-migrate: column='||(select count(*) from information_schema.columns where table_name='chat_threads' and column_name='reopened_at')||' index='||(select count(*) from pg_indexes where indexname='chat_threads_reopened_at_ix')||' table='||(select count(*) from information_schema.tables where table_name='chat_follow_events')"
  echo "### pending after: $(php artisan migrate:status 2>&1 | grep -ci pending)"
} > "$RES/migration.out" 2>&1
serve

note "6/9 sample data + regression suite (chat_ownership_test.php, existing)"
export TEST_APP=/srv/app APP_ENV=testing
php /srv/tests/inbox_v3_seed_sample.php > "$RES/seed.out" 2>&1
php /srv/tests/chat_ownership_test.php > "$RES/ownership.out" 2>&1; echo $? > "$RES/ownership.rc"
PG -qc "update users set active=true" >/dev/null 2>&1

note "7/9 inbox v3 Laravel tests (real HTTP + real jobs/guards)"
STG_BASE=http://web php /srv/tests/inbox_v3_laravel_test.php > "$RES/v3.out" 2>&1; echo $? > "$RES/v3.rc"

note "8/9 EXPLAIN (ANALYZE, BUFFERS) on 200k sample rows"
ROWS=200000 OUT="$RES/explain.txt" php /srv/tests/inbox_v3_explain.php > "$RES/explain.out" 2>&1; echo $? > "$RES/explain.rc"

note "8b/9 inbox v4 search tests on the 200k-row database"
php /srv/tests/inbox_v4_search_test.php > "$RES/v4s.out" 2>&1; echo $? > "$RES/v4s.rc"

note "9/9 clean up: only the sample conversations stay"
for t in chat_threads chat_messages chat_notes chat_assign_events chat_follow_events chat_wait_notices chat_handoffs chat_order_requests; do PG -qc "truncate $t restart identity" >/dev/null 2>&1; done
PG -qc "update users set active=true" >/dev/null 2>&1
php /srv/tests/inbox_v3_seed_sample.php >> "$RES/seed.out" 2>&1
PG -qc "vacuum analyze" >/dev/null 2>&1
unset APP_ENV
# the log file was created by root during the tests; the web workers must be able to write it
rm -f /srv/app/storage/logs/laravel.log; serve

{
  echo "=========== STAGING REPORT (code $(echo "$NEW_REF" | cut -c1-8), base main $(echo "$BASE_REF" | cut -c1-8)) ==========="
  echo "--- environment: $LV, PHP $(php -r 'echo PHP_VERSION;'), PostgreSQL $(PG -Atc 'show server_version')"
  echo "--- BASE MIGRATE (tail)"; tail -12 "$RES/migrate_base.out" | cut -c1-300
  echo "--- MIGRATION"; cat "$RES/migration.out" | cut -c1-300
  echo "--- NEW inbox v3 tests (exit $(cat "$RES/v3.rc"))"; cat "$RES/v3.out"
  echo "--- crash-test prerequisites: $(grep -h "php extensions" /dev/null; php -r 'echo "posix_kill=".(function_exists("posix_kill")?"yes":"NO")," pcntl=".(function_exists("pcntl_fork")?"yes":"NO");')"
  echo "--- EXISTING ownership suite on CURRENT MAIN (baseline, before inbox v3): exit $(cat "$RES/ownership_base.rc")"; grep -E "FAIL|passed|diag" "$RES/ownership_base.out" | cut -c1-260
  echo "--- EXISTING ownership suite on inbox v3 code (exit $(cat "$RES/ownership.rc"))"; grep -E "FAIL|passed|diag" "$RES/ownership.out" | cut -c1-260; grep -c PASS "$RES/ownership.out" | sed 's/^/PASS lines: /'
  echo "--- inbox v4 SEARCH tests on the real endpoint (exit $(cat "$RES/v4s.rc"))"; cat "$RES/v4s.out"
  echo "--- EXPLAIN (exit $(cat "$RES/explain.rc"))"; cat "$RES/explain.out"
  echo "=========== END REPORT ==========="
} > "$RES/report.txt"
touch "$RES/DONE"
loop
