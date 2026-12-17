#!/bin/sh
echo "== hub direct"; curl -s -m 15 http://mutqan-wa-wa-1:8787/health | head -c 1500; echo
echo "== through traefik (https, Host vps.oxygen11.com)"; curl -sk -m 15 -o /dev/null -w '%{http_code}\n' --resolve vps.oxygen11.com:443:$(getent hosts n8n-traefik-1 | awk '{print $1}') https://vps.oxygen11.com/health
echo "== public dns"; getent hosts vps.oxygen11.com
echo "== public https"; curl -s -m 15 -o /dev/null -w '%{http_code} %{ssl_verify_result}\n' https://vps.oxygen11.com/health
