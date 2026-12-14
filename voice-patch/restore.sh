#!/bin/sh
# Puts a saved hub bundle back as the live one: $FROM (file name in _vps/zrPHewmUEM) → wa-hub.tgz
set -e
cd /tmp && curl -fsSL "https://oxygen11.com/_vps/zrPHewmUEM/$FROM" -o b.tgz && tar tzf b.tgz >/dev/null && echo "bundle $FROM $(stat -c%s b.tgz) bytes ok"
tar xzf b.tgz && ! ls wa-hub/src/kapso.js 2>/dev/null && echo "no kapso inside"
S=$(stat -c%s b.tgz); P=_vps/zrPHewmUEM/wa-hub.tgz
curl -fsS -o /dev/null -X POST "$TUS/$P?override=true" -H "X-Auth: $AK" -H "X-Auth-Rest: $RK" -H "Tus-Resumable: 1.0.0" -H "Upload-Length: $S" -H "Upload-Offset: 0"
curl -fsS -o /dev/null -X PATCH "$TUS/$P?override=true" -H "X-Auth: $AK" -H "X-Auth-Rest: $RK" -H "Tus-Resumable: 1.0.0" -H "Content-Type: application/offset+octet-stream" -H "Upload-Offset: 0" --data-binary "@b.tgz"
echo "RESTORED $FROM"
