#!/bin/sh
# Is POST /center/ask live? A wrong key must answer 401 (404 = the route is missing).
for u in http://mutqan-wa-wa-1:8787 https://vps.oxygen11.com; do echo "$u /center/ask -> $(curl -s -o /dev/null -w '%{http_code}' -X POST $u/center/ask -H 'x-mwc-key: wrong' -d '{}')"; done
echo "health $(curl -s http://mutqan-wa-wa-1:8787/health | head -c 200)"; echo PROBE-DONE
