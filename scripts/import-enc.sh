#!/usr/bin/env bash
set -euo pipefail
# Only import unencrypted S-57 cells licensed for web publication.
SRC=$(realpath "${1:?Usage: import-enc.sh cell.000 publisher-and-edition}")
LABEL=${2:?Specify publisher and edition}
[[ $SRC == *.000 && -f $SRC ]]
apt-get update && apt-get install -y gdal-bin python3-gdal
OUT=/data/nvmtech-marine/enc/processed
mkdir -p "$OUT"
TMP=$(mktemp -d); trap 'rm -rf "$TMP"' EXIT
/usr/bin/python3 - "$SRC" "$TMP" "$LABEL" <<'PY'
from osgeo import ogr,gdal
import sys,json,pathlib
src,out,label=sys.argv[1:]; out=pathlib.Path(out)
gdal.SetConfigOption('OGR_S57_OPTIONS','UPDATES=APPLY,SPLIT_MULTIPOINT=ON,ADD_SOUNDG_DEPTH=ON')
ds=ogr.Open(src)
if not ds: raise SystemExit('Cannot read S-57 cell')
features=[]
for name in ['DEPARE','DEPCNT','SOUNDG','BOYLAT','BOYCAR','BOYISD','BOYSPP','BCNLAT','BCNCAR','LIGHTS','WRECKS','UWTROC','OBSTRN','RESARE','FAIRWY','LNDARE','COALNE','M_COVR']:
 layer=ds.GetLayerByName(name)
 if not layer: continue
 for f in layer:
  if not f.GetGeometryRef(): continue
  obj=json.loads(f.ExportToJson()); obj['properties']['class']=name; features.append(obj)
if not features: raise SystemExit('No supported features')
(out/'cell.geojson').write_text(json.dumps({'type':'FeatureCollection','features':features},ensure_ascii=False))
(out/'meta.json').write_text(json.dumps({'source':label,'cell':pathlib.Path(src).name,'count':len(features)},ensure_ascii=False))
PY
ID=$(basename "$SRC" .000); [[ $ID =~ ^[A-Za-z0-9_-]+$ ]]
install -m 644 "$TMP/cell.geojson" "$OUT/$ID.geojson"
install -m 644 "$TMP/meta.json" "$OUT/$ID.json"
