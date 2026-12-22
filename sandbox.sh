#!/bin/sh
set -eu
cd "$(dirname "$0")"
docker start pd-cms-moodle >/dev/null
until docker exec pd-cms-moodle pg_isready -U postgres >/dev/null; do sleep 1; done
exec php -d max_input_vars=5000 -S 127.0.0.1:18762 -t .sandbox/moodle/public
