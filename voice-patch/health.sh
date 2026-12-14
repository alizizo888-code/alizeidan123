#!/bin/sh
curl -s -m 20 https://vps.oxygen11.com/health; echo
curl -s -o /dev/null -w 'kapso page %{http_code}\n' -m 20 https://vps.oxygen11.com/kapso
curl -s -o /dev/null -w 'voice page %{http_code}\n' -m 20 https://vps.oxygen11.com/voice
