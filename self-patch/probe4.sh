#!/bin/sh
# oxygen11.com still answers after a plugin file change?
for u in https://oxygen11.com/ https://oxygen11.com/wp-json/ https://oxygen11.com/app/; do echo "$u -> $(curl -s -o /dev/null -m 30 -w '%{http_code}' $u)"; done; echo PROBE-DONE
