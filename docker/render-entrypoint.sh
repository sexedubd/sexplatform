#!/bin/sh
set -eu

port="${PORT:-10000}"
case "$port" in
  ''|*[!0-9]*)
    echo "Invalid PORT value: $port" >&2
    exit 1
    ;;
esac

# Keep Apache's public listener aligned with Render's runtime PORT.
sed -i -E "s/^Listen [0-9]+$/Listen $port/" /etc/apache2/ports.conf
sed -i -E "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:$port>/" /etc/apache2/sites-available/000-default.conf

echo "Starting Apache on 0.0.0.0:$port"
exec /usr/local/bin/docker-php-entrypoint "$@"
