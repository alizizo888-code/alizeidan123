#!/bin/sh
# «Claude من الاشتراك»: is the relay up with its accounts? (no tokens printed)
sleep 60; for i in 1 2 3 4 5 6; do r=$(curl -s -m 10 http://oxygen-blogger-blogger-1:8788/claude/health); [ -n "$r" ] && break; sleep 20; done; echo "relay $r"; echo PROBE-DONE
