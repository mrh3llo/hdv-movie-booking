#!/bin/sh
set -eu

PORT_VALUE="${PORT:-10000}"
case "$PORT_VALUE" in
    ''|*[!0-9]*) echo "PORT must be numeric" >&2; exit 1 ;;
esac

sed -i -E "s#^Listen .*#Listen 0.0.0.0:${PORT_VALUE}#" /etc/apache2/ports.conf
sed -i -E "s#<VirtualHost \\*:([0-9]+)>#<VirtualHost *:${PORT_VALUE}>#" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
