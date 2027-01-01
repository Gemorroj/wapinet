#!/usr/bin/env bash
set -euo pipefail

cd /var/www

tmp_city=GeoLite2-City.mmdb.tmp
tmp_asn=GeoLite2-ASN.mmdb.tmp
trap 'rm -f "$tmp_city" "$tmp_asn"' EXIT

curl -fL --retry 3 -o "$tmp_city" https://github.com/P3TERX/GeoLite.mmdb/raw/download/GeoLite2-City.mmdb
curl -fL --retry 3 -o "$tmp_asn" https://github.com/P3TERX/GeoLite.mmdb/raw/download/GeoLite2-ASN.mmdb

chmod 644 "$tmp_city" "$tmp_asn"
mv -f "$tmp_city" GeoLite2-City.mmdb
mv -f "$tmp_asn" GeoLite2-ASN.mmdb
