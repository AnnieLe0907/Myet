#!/bin/sh
set -e

# 1. Configure Apache to listen on the port provided by Render
: "${PORT:=10000}"

sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" \
    /etc/apache2/sites-available/000-default.conf

# 2. Wait for PostgreSQL and apply the database schema
if [ -n "$DATABASE_URL" ]; then
    i=0

    until psql "$DATABASE_URL" -q -1 -v ON_ERROR_STOP=1 \
        -f /app/schema.sql; do

        i=$((i + 1))

        if [ "$i" -ge 15 ]; then
            echo "ERROR: Could not apply schema.sql" >&2
            exit 1
        fi

        echo "Database not ready. Retrying in 3 seconds..." >&2
        sleep 3
    done

    # 3. Insert sample data
    psql "$DATABASE_URL" -q -1 -v ON_ERROR_STOP=1 \
        -f /app/seed.sql

else
    echo "WARNING: DATABASE_URL is not set" >&2
fi

# 4. Start Apache
exec "$@"
