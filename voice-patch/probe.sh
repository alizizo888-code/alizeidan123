#!/bin/sh
set -e
cd /tmp && curl -fsSL "$CODE_URL" -o live.tgz && mkdir x && tar xzf live.tgz -C x && cd x/*
echo "=== pump"; n=$(grep -n 'async function pump' src/server.js | cut -d: -f1); sed -n "${n},$((n+16))p" src/server.js
echo "=== isCenter uses"; grep -n "isCenter" src/server.js | cut -c1-200
echo "=== center/in"; grep -n "POST /center/in" src/server.js
echo "=== send fn"; n=$(grep -n '^function send(' src/server.js | cut -d: -f1); sed -n "${n},$((n+9))p" src/server.js
echo "=== brain.inbound sig"; grep -n "async function inbound" src/brain.js | cut -c1-220
echo "=== files"; ls src
