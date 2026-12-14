#!/bin/sh
set -e
R=https://raw.githubusercontent.com/alizizo888-code/alizeidan123/bd23fb9
cd /tmp && curl -fsSL "$CODE_URL" -o live.tgz && echo "live bundle $(stat -c%s live.tgz) bytes"
mkdir x && tar xzf live.tgz -C x && TOP=$(ls x) && echo "top=$TOP" && ln -s /tmp/x/$TOP /work
mkdir -p /patch && for f in patch.mjs api.txt routes.txt kapso-patch.mjs; do curl -fsSL "$R/voice-patch/$f" -o /patch/$f; done
curl -fsSL "$R/src/assistant.js" -o /work/src/assistant.js
curl -fsSL "$R/src/voice.html" -o /work/src/voice.html
curl -fsSL "$R/test/assistant.test.mjs" -o /work/test/assistant.test.mjs
curl -fsSL "$R/src/kapso.js" -o /work/src/kapso.js
curl -fsSL "$R/src/kapso.html" -o /work/src/kapso.html
curl -fsSL "$R/test/kapso.test.mjs" -o /work/test/kapso.test.mjs
node /patch/patch.mjs
WORK=/work node /patch/kapso-patch.mjs
node --check /work/src/server.js && node --check /work/src/assistant.js && echo SYNTAX-OK
cd /work && npm ci --no-audit --no-fund >/dev/null 2>&1 && npm test 2>&1 | grep -E "passed|FAIL|Error" ; npm test >/dev/null 2>&1 && echo TESTS-OK
rm -rf /work/node_modules && cd /tmp && tar czf new.tgz -C x "$TOP" && echo "new bundle $(stat -c%s new.tgz) bytes"
up() { S=$(stat -c%s "$1"); curl -fsS -o /dev/null -X POST "$TUS/$2?override=true" -H "X-Auth: $AK" -H "X-Auth-Rest: $RK" -H "Tus-Resumable: 1.0.0" -H "Upload-Length: $S" -H "Upload-Offset: 0" && curl -fsS -o /dev/null -X PATCH "$TUS/$2?override=true" -H "X-Auth: $AK" -H "X-Auth-Rest: $RK" -H "Tus-Resumable: 1.0.0" -H "Content-Type: application/offset+octet-stream" -H "Upload-Offset: 0" --data-binary "@$1" && echo "uploaded $2"; }
up live.tgz _vps/zrPHewmUEM/wa-hub-before-kapso-20261214.tgz
up new.tgz _vps/zrPHewmUEM/wa-hub.tgz
echo JOB-DONE
