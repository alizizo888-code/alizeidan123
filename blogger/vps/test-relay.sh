#!/usr/bin/env bash
# claude-relay edge cases with a stand-in «claude» (no subscription used): bash blogger/vps/test-relay.sh
set -u
D=$(mktemp -d); BIN=$D/bin; mkdir -p $BIN
cat > $BIN/claude <<'C'
#!/usr/bin/env bash
in=$(cat); case "$in" in *SLOW*) sleep 3 ;; *FAIL*) echo "usage limit reached" >&2; exit 1 ;; esac
# prove the jail: no tools flag given, an empty env (only PATH/HOME/token)
echo "ok tools=[$(printf '%s ' "$@" | grep -o -- '--tools  *[^-]*' | head -1)] env=$(env | grep -c -v -E '^(PATH|HOME|CLAUDE_CODE_OAUTH_TOKEN|PWD|SHLVL|_)=')"
C
chmod +x $BIN/claude
PORT=18799; SECRET=testsecret123456789012345678901234
PATH=$BIN:$PATH CLAUDE_RELAY_SECRET=$SECRET CLAUDE_RELAY_PORT=$PORT CLAUDE_RELAY_CAP=6 CLAUDE_RELAY_PAR=1 DATA_DIR=$D CLAUDE_CODE_OAUTH_TOKEN=x GITHUB_TOKEN=leak node "$(dirname "$0")/claude-relay.js" > $D/log 2>&1 &
PID=$!; trap 'kill $PID 2>/dev/null' EXIT; sleep 1
ok=0; fail=0
chk() { if [ "$2" = 1 ]; then echo "PASS relay: $1"; ok=$((ok+1)); else echo "FAIL relay: $1  -> $3"; fail=$((fail+1)); fi; }
post() { local b="$1" s="${2:-}"; [ -z "$s" ] && s=$(printf '%s' "$b" | openssl dgst -sha256 -hmac $SECRET | sed 's/^.* //'); curl -s -m 15 -XPOST localhost:$PORT/claude/ask -H "x-mq-sig: $s" -w ' %{http_code}' --data-binary "$b"; }
now=$(date +%s)
r=$(post "{\"ts\":$now,\"prompt\":\"مرحبا\"}"); chk "a signed fresh prompt is answered" "$([[ $r == *'"ok":true'*' 200' ]] && echo 1)" "$r"
chk "the model runs with no tools and no secrets in its environment" "$([[ $r == *'tools=[--tools'* && $r == *'env=0'* ]] && echo 1)" "$r"
r=$(post "{\"ts\":$now,\"prompt\":\"x\"}" deadbeef); chk "a wrong signature → 403" "$([[ $r == *' 403' ]] && echo 1)" "$r"
r=$(post "{\"ts\":$((now-900)),\"prompt\":\"x\"}"); chk "an old (replayed) request → 403 stale" "$([[ $r == *stale*' 403' ]] && echo 1)" "$r"
r=$(post "not json"); chk "broken JSON → 400" "$([[ $r == *' 400' ]] && echo 1)" "$r"
r=$(post "{\"ts\":$now,\"prompt\":\"\"}"); chk "an empty prompt → 400" "$([[ $r == *bad_prompt*' 400' ]] && echo 1)" "$r"
r=$(post "{\"ts\":$now,\"prompt\":[\"x\"]}"); chk "a prompt that is not text → 400" "$([[ $r == *bad_prompt*' 400' ]] && echo 1)" "$r"
big=$(head -c 70000 /dev/zero | tr '\0' 'a'); r=$(post "{\"ts\":$now,\"prompt\":\"$big\"}"); chk "a prompt over 60k chars → 400" "$([[ $r == *bad_prompt*' 400' ]] && echo 1)" "$r"
r=$(post "{\"ts\":$now,\"prompt\":\"FAIL\"}"); chk "a usage limit of the subscription → 429 with retryAfter (the site cools off)" "$([[ $r == *retryAfter*' 429' ]] && echo 1)" "$r"
(post "{\"ts\":$now,\"prompt\":\"SLOW\"}" >/dev/null &) ; sleep 0.5
r=$(post "{\"ts\":$now,\"prompt\":\"y\"}"); chk "over the parallel limit → 429 busy (never a pile-up on one CPU)" "$([[ $r == *busy*' 429' ]] && echo 1)" "$r"
sleep 3.5
for i in 1 2 3; do post "{\"ts\":$now,\"prompt\":\"z$i\"}" >/dev/null; done
r=$(post "{\"ts\":$now,\"prompt\":\"over\"}"); chk "the daily cap holds → 429 daily_cap" "$([[ $r == *daily_cap*' 429' ]] && echo 1)" "$r"
r=$(curl -s -m 5 localhost:$PORT/claude/health); chk "health shows the day's count and the cap, no secrets" "$([[ $r == *'"cap":6'* && $r != *testsecret* ]] && echo 1)" "$r"
r=$(curl -s -m 5 -w ' %{http_code}' localhost:$PORT/anything); chk "any other path → 404" "$([[ $r == *' 404' ]] && echo 1)" "$r"
chk "the log has one line per answer and never the customer's words" "$(grep -q '\[claude-relay\].* 200 ' $D/log && ! grep -q 'مرحبا' $D/log && echo 1)" "$(tail -3 $D/log)"
echo "relay: $ok passed, $fail failed"; [ $fail = 0 ]
