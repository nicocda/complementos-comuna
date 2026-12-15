#!/usr/bin/env bash
# Copia de la base de datos de la app (MySQL), pensada para correr por cron en el hosting.
# Lee las credenciales del .env de la app, guarda un .sql.gz con permisos 600 y borra las viejas.
#
# Uso:    scripts/backup-db.sh
# Opcional por entorno: BACKUP_DIR (por defecto ~/backups), KEEP_DAYS (por defecto 14).
# Se ejecuta con el shell, no con PHP: el hosting desactiva exec/proc_open en PHP.
set -euo pipefail
umask 077

app_dir="$(cd "$(dirname "$0")/.." && pwd)"
backup_dir="${BACKUP_DIR:-$HOME/backups}"
keep_days="${KEEP_DAYS:-14}"

env_get() {
  grep -E "^$1=" "$app_dir/.env" | head -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'
}

database="$(env_get DB_DATABASE)"
user="$(env_get DB_USERNAME)"
host="$(env_get DB_HOST)"

mkdir -p "$backup_dir"
chmod 700 "$backup_dir"

final="$backup_dir/interno-$(date +%Y%m%d-%H%M).sql.gz"
partial="$final.partial"
trap 'rm -f "$partial"' EXIT

# La contraseña va por variable de entorno: no aparece en la lista de procesos.
MYSQL_PWD="$(env_get DB_PASSWORD)" mysqldump --single-transaction -h "${host:-localhost}" -u "$user" "$database" | gzip > "$partial"

# Una copia vacía o dañada no reemplaza nada ni borra las anteriores.
gzip -t "$partial"
[ -s "$partial" ]
mv "$partial" "$final"

find "$backup_dir" -maxdepth 1 -name 'interno-*.sql.gz' -mtime +"$keep_days" -delete

echo "$(date '+%F %T') copia creada: $final ($(du -h "$final" | cut -f1))"
