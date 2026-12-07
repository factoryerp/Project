#!/usr/bin/env bash
set -Eeuo pipefail

app_dir=/var/www/Project
process=project-3003
database="$app_dir/database/database.sqlite"
health_url=http://127.0.0.1:3003/login
backup_dir=/root/Project-backups
stage=
backup=
maintenance_started=0
maintenance_active=0
release_started=0

fail() {
    printf 'Deployment stopped: %s\n' "$*" >&2
    exit 1
}

cleanup() {
    local status=$?
    if (( status != 0 && maintenance_active )); then
        if (( release_started )); then
            printf 'Project is still in maintenance mode. Database backup: %s\n' "$backup" >&2
        elif (( maintenance_started )); then
            php artisan up || printf 'Could not exit maintenance mode.\n' >&2
        fi
    fi
    if [[ -n "$stage" ]]; then
        rm -rf -- "$stage"
    fi
    exit "$status"
}

check_sqlite() {
    php /dev/stdin "$database" "${1:-}" <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if ($app['config']->get('app.maintenance.driver') !== 'file') {
    fwrite(STDERR, "Project must use its own file-based maintenance mode.\n");
    exit(1);
}
$connection = $app['db']->connection();
$expected = realpath($argv[1]);
if ($connection->getDriverName() !== 'sqlite' || $expected !== $argv[1] ||
    realpath($connection->getDatabaseName()) !== $expected) {
    fwrite(STDERR, "Laravel is not configured for the Project SQLite database.\n");
    exit(1);
}

if ($argv[2] !== '') {
    $pdo = $connection->getPdo();
    $pdo->exec('VACUUM INTO ' . $pdo->quote($argv[2]));
    $copy = new PDO('sqlite:' . $argv[2]);
    if ($copy->query('PRAGMA quick_check')->fetchAll(PDO::FETCH_COLUMN) !== ['ok']) {
        fwrite(STDERR, "SQLite backup failed its integrity check.\n");
        exit(1);
    }
}
PHP
}

trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

cd "$app_dir" || fail "Cannot open $app_dir."
[[ $(git rev-parse --show-toplevel) == "$app_dir" ]] || fail 'Unexpected Git checkout.'
[[ $(git branch --show-current) == main ]] || fail 'The VPS checkout must be on main.'
[[ -f .env && -f vendor/autoload.php ]] || fail 'The existing .env or Laravel dependencies are missing.'
[[ ! -e public/hot && ! -L public/hot ]] || fail 'A Vite dev-server marker exists at public/hot.'
[[ ! -L public/build ]] || fail 'public/build must belong to this checkout.'

install -d -m 700 "$backup_dir"
exec 9>"$backup_dir/deploy.lock"
flock -n 9 || fail 'Another Project deployment is running.'

# The VPS changes permissions on Laravel's writable directories.
git -c core.fileMode=false diff --quiet HEAD -- || fail 'Tracked file contents have local changes. Review git diff before deploying.'
git diff --cached --quiet || fail 'There are staged changes in the VPS checkout.'
pid=$(pm2 pid "$process")
[[ "$pid" =~ ^[1-9][0-9]*$ && $(readlink -f "/proc/$pid/cwd") == "$app_dir" ]] ||
    fail "PM2 process $process is not running from $app_dir."
check_sqlite

current=$(git rev-parse HEAD)
git fetch origin
release=$(git rev-parse --verify origin/main)
git merge-base --is-ancestor "$current" "$release" || fail 'The checkout cannot be fast-forwarded to origin/main.'

printf 'Building %s for %s\n' "${release:0:12}" "$process"
stage=$(mktemp -d /tmp/project-3003-build.XXXXXX)
git archive "$release" | tar -x -C "$stage"
ln -s "$app_dir/.env" "$stage/.env"
(
    cd "$stage"
    npm ci --include=dev
    npm run build
)
test -s "$stage/public/build/manifest.json" || fail 'Vite did not produce a manifest.'

http_code=$(curl -sS --max-time 5 -o /dev/null -w '%{http_code}' "$health_url")
case "$http_code" in
    200)
        php artisan down
        maintenance_started=1
        ;;
    503)
        printf 'Project is already in maintenance mode.\n'
        ;;
    *) fail "Unexpected HTTP $http_code before deployment." ;;
esac
maintenance_active=1

backup=$(mktemp "$backup_dir/$(date +%Y%m%d-%H%M%S)-${current:0:12}-XXXXXX.sqlite")
check_sqlite "$backup"
printf 'Verified SQLite backup: %s\n' "$backup"

git -c core.fileMode=false merge --ff-only "$release"
release_started=1
if ! git diff --quiet "$current" "$release" -- composer.json composer.lock; then
    COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
fi
check_sqlite
php artisan migrate --force
php artisan route:clear
php artisan view:clear
mkdir -p public/build
cp -a "$stage/public/build/." public/build/
pm2 restart "$process"
php artisan up
maintenance_active=0

http_code=$(curl --fail -sS --retry 5 --retry-connrefused --retry-delay 1 --max-time 5 \
    -o /dev/null -w '%{http_code}' "$health_url")
[[ "$http_code" == 200 ]] || fail "Login returned HTTP $http_code after deployment."
php artisan migrate:status
printf 'Deployed %s. Login HTTP %s. Database backup: %s\n' "${release:0:12}" "$http_code" "$backup"
