#!/usr/bin/env bash
set -euo pipefail
# Run on Ubuntu host, not inside web container.
SRC=${1:?Usage: sudo bash scripts/build-depth.sh /path/to/GEBCO.tif [source-label]}
LABEL=${2:-GEBCO user-supplied grid}
apt-get update && apt-get install -y gdal-bin python3-gdal python3-numpy
OUT=/data/nvmtech-marine/charts
mkdir -p "$OUT"
TMP=$(mktemp -d); trap 'rm -rf "$TMP"' EXIT
# GEBCO geographic elevation, negative below sea level. Vietnam and adjacent waters.
gdalwarp -overwrite -ot Float32 -t_srs EPSG:4326 -te 102 6 118 24 -tr 0.0041666667 0.0041666667 -r near -dstnodata -99999 "$SRC" "$TMP/grid.tif"
cat > "$TMP/colors.txt" <<'COL'
-11000 12 45 100 255
-4000 25 75 150 255
-1000 49 125 190 255
-200 100 181 220 255
-50 159 218 238 255
-10 205 239 249 255
-0.01 235 250 255 255
0 255 255 255 0
9000 255 255 255 0
nv 0 0 0 0
COL
gdaldem color-relief -alpha "$TMP/grid.tif" "$TMP/colors.txt" "$TMP/color.tif"
gdal_contour -a elev -fl -10 -20 -50 -100 -200 -500 -1000 -2000 -4000 "$TMP/grid.tif" "$TMP/lines.gpkg"
gdal_rasterize -burn 35 -burn 92 -burn 140 -burn 210 -init 0 -init 0 -init 0 -init 0 -ot Byte -te 102 6 118 24 -tr 0.0020833333 0.0020833333 "$TMP/lines.gpkg" "$TMP/lines.tif"
gdal_translate -colorinterp red,green,blue,alpha "$TMP/lines.tif" "$TMP/rgba.tif"
gdal2tiles.py --xyz --exclude -z 5-10 --processes=2 "$TMP/color.tif" "$OUT/depth"
gdal2tiles.py --xyz --exclude -z 5-10 --processes=2 "$TMP/rgba.tif" "$OUT/contours"
/usr/bin/python3 - "$TMP/grid.tif" "$OUT" "$LABEL" <<'PY'
from osgeo import gdal
import numpy as np,sys,json,pathlib
s=gdal.Open(sys.argv[1]); o=pathlib.Path(sys.argv[2]); g=s.GetGeoTransform(); a=s.ReadAsArray().astype('<f4');a[a==-99999]=np.nan;a.tofile(o/'grid.bin');(o/'grid.json').write_text(json.dumps(dict(west=g[0],north=g[3],dx=g[1],dy=-g[5],width=s.RasterXSize,height=s.RasterYSize)));(o/'depth-info.json').write_text(json.dumps(dict(source=sys.argv[3])))
PY
chmod -R a+rX "$OUT"
