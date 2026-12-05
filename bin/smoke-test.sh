#!/bin/sh
# Smoke test of the release ZIP: installs it into a fresh, plain WordPress (the official
# Docker image, no Bedrock, no Composer), runs the cron event and prints the monthly post
# it published. Leaves WordPress running at http://localhost:8099 to look at.
#
# Usage: bin/smoke-test.sh [zip] [wordpress image]
#   zip              defaults to a ZIP built from the last commit
#   wordpress image  defaults to wordpress:php8.4-apache
set -eu

P=releasarium-smoke
IMAGE=${2:-wordpress:php8.4-apache}
# The wp-config.php of the official image reads these at runtime, so WP-CLI needs them too.
ENV="-e WORDPRESS_DB_HOST=$P-db -e WORDPRESS_DB_USER=wp -e WORDPRESS_DB_PASSWORD=wp -e WORDPRESS_DB_NAME=wp -e WORDPRESS_DEBUG=1"

if [ $# -ge 1 ]; then
    # Docker mounts only absolute paths.
    ZIP=$(cd "$(dirname "$1")" && pwd)/$(basename "$1")
else
    ZIP=$(mktemp -d)/releasarium.zip
    git -C "$(dirname "$0")/.." archive --prefix=releasarium/ -o "$ZIP" HEAD
fi

wp() {
    docker run --rm --network $P --volumes-from $P-wp --user 33:33 -e HOME=/tmp $ENV \
        -v "$ZIP":/tmp/releasarium.zip:ro wordpress:cli wp "$@"
}

echo "== starting WordPress and its database"
docker rm -fv $P-wp $P-db >/dev/null 2>&1 || true
docker network rm $P >/dev/null 2>&1 || true
docker network create $P >/dev/null
docker run -d --name $P-db --network $P \
    -e MARIADB_ROOT_PASSWORD=root -e MARIADB_DATABASE=wp -e MARIADB_USER=wp -e MARIADB_PASSWORD=wp \
    mariadb:11 >/dev/null
docker run -d --name $P-wp --network $P -p 8099:80 $ENV "$IMAGE" >/dev/null
until docker exec $P-wp test -f /var/www/html/wp-config.php; do sleep 1; done
until docker exec $P-db mariadb -uwp -pwp -e 'SELECT 1' wp >/dev/null 2>&1; do sleep 1; done

echo "== installing WordPress"
wp core install --url=http://localhost:8099 --title='Releasarium smoke test' \
    --admin_user=admin --admin_password=admin --admin_email=admin@example.com --skip-email
echo "WordPress $(wp core version), PHP $(docker exec $P-wp php -r 'echo PHP_VERSION;')"

echo "== installing the plugin from the ZIP"
wp plugin install /tmp/releasarium.zip --activate

echo "== creating a release note last month"
DATE=$(wp eval 'echo (new DateTimeImmutable("first day of last month", wp_timezone()))->format("Y-m-d 10:00:00");')
wp post create --post_type=releasarium_note --post_status=publish --post_title='mano 0.2.0' \
    --post_content='<!-- wp:paragraph --><p>Adds the test command.</p><!-- /wp:paragraph -->' \
    --post_date="$DATE"

echo "== running the cron event"
wp cron event list --fields=hook,recurrence --format=csv | grep releasarium
wp cron event run releasarium_publish_monthly_post

echo "== the monthly post"
ID=$(wp post list --post_type=post --meta_key=_releasarium_month --field=ID)
test -n "$ID" || { echo "No monthly post was published." >&2; exit 1; }
wp post get "$ID" --field=post_title
wp post get "$ID" --field=post_content

echo
echo "== done"
echo "   look at it:  http://localhost:8099/wp-admin/post.php?post=$ID&action=edit (admin / admin)"
echo "   clean up:    docker rm -fv $P-wp $P-db && docker network rm $P"
