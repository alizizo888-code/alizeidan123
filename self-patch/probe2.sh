#!/bin/sh
# What AI the hub's paired site has now, and which site the hub is paired with (host only).
curl -s http://mutqan-wa-wa-1:8787/health | grep -o '"ai":.*'; echo; echo PROBE-DONE
