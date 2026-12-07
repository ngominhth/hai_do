#!/usr/bin/env bash
set -euo pipefail
URL=${1:?Supply direct HTTPS GEBCO GeoTIFF download URL from official download portal}
[[ "$URL" == https://* ]] || exit 1
mkdir -p /data/nvmtech-marine/bathymetry
curl --fail --location --retry 3 "$URL" -o /data/nvmtech-marine/bathymetry/gebco.tif
bash "$(dirname "$0")/build-depth.sh" /data/nvmtech-marine/bathymetry/gebco.tif "${2:-GEBCO}"
