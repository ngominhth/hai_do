#!/usr/bin/env bash
set -euo pipefail
mkdir -p /data/nvmtech-marine/{mysql,charts}
if [ ! -f .env ]; then umask 077; printf 'DB_PASSWORD=%s\nDB_ROOT_PASSWORD=%s\n' "$(openssl rand -hex 24)" "$(openssl rand -hex 24)" > .env; fi
echo 'Đã chuẩn bị thư mục và .env. Nhập biến môi trường vào Coolify; không commit .env.'
