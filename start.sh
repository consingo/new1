#!/bin/bash

MYSQLBASE=/nix/store/a4jsa8kjdn3wlccj2wkvhxqza38rpxzf-mariadb-server-10.11.13
DATADIR=/home/runner/mysql-data
RUNDIR=/home/runner/mysql-run
SOCKET=$RUNDIR/mysql.sock
MYCNF=/home/runner/my.cnf

mkdir -p $DATADIR $RUNDIR

# Create my.cnf config
cat > $MYCNF << EOF
[mysqld]
datadir=$DATADIR
socket=$SOCKET
port=3306
user=runner
skip-grant-tables
skip-networking=OFF
bind-address=127.0.0.1
log-error=$DATADIR/mysqld.err

[mysql]
socket=$SOCKET
EOF

# Start MySQL
echo "Starting MySQL..."
$MYSQLBASE/bin/mysqld --defaults-file=$MYCNF &
MYSQL_PID=$!

# Wait for MySQL socket to appear
echo "Waiting for MySQL to be ready..."
for i in $(seq 1 30); do
  if [ -S "$SOCKET" ] && mysql --socket=$SOCKET -u root -e "SELECT 1;" >/dev/null 2>&1; then
    echo "MySQL is ready!"
    break
  fi
  sleep 1
  echo "  Waiting... ($i/30)"
done

# Initialize system tables if needed (mysql schema doesn't exist)
if ! mysql --socket=$SOCKET -u root -e "SHOW DATABASES;" 2>/dev/null | grep -q "^mysql$"; then
  echo "Initializing MySQL system tables..."
  echo "CREATE DATABASE IF NOT EXISTS mysql; USE mysql;" | cat - $MYSQLBASE/share/mysql/mysql_system_tables.sql | mysql --socket=$SOCKET -u root 2>&1 || true
  mysql --socket=$SOCKET -u root mysql < $MYSQLBASE/share/mysql/mysql_system_tables_data.sql 2>&1 || true
  echo "System tables initialized"
fi

# Create the app database
echo "Creating app database..."
mysql --socket=$SOCKET -u root -e "CREATE DATABASE IF NOT EXISTS teensup_faith CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" 2>&1 || true

# Load schema if tables don't exist
TABLE_COUNT=$(mysql --socket=$SOCKET -u root teensup_faith -e "SHOW TABLES;" 2>/dev/null | wc -l)
if [ "$TABLE_COUNT" -lt 5 ]; then
  echo "Loading application schema..."
  # Remove CREATE DATABASE / USE statements since we already selected the DB
  sed 's/CREATE DATABASE.*;//g; s/USE teensup_faith;//g' /home/runner/workspace/TeensUpFaith/database.sql | \
    mysql --socket=$SOCKET -u root teensup_faith 2>&1 || true
  echo "Schema loaded"
fi

echo "Starting PHP server on port 5000..."
exec php -S 0.0.0.0:5000 -t /home/runner/workspace/TeensUpFaith
