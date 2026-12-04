#!/bin/sh
set -eu
case "$REPORT_DB_PASSWORD" in *[!a-zA-Z0-9]*) echo 'Use alphanumeric reporting password'; exit 1;; esac
mysql -uroot -p"$MYSQL_ROOT_PASSWORD" <<SQL
CREATE USER 'report_user'@'%' IDENTIFIED BY '${REPORT_DB_PASSWORD}';
GRANT SELECT ON sis_db.students TO 'report_user'@'%';
SQL
