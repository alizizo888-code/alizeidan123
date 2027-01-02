#!/usr/bin/env bash
# Blogger network on the VPS as a Docker project («oxygen-blogger», Hostinger Docker Manager) — no terminal, no cron file.
# The code comes from the public deploy branch «blogger-vps» of alizizo888-code/alizeidan123 (no secrets in it);
# the keys come from the project's environment (BLOGGER_CLIENT_ID / BLOGGER_CLIENT_SECRET / BLOGGER_REFRESH_TOKEN,
# optional GEMINI_API_KEY / GROQ_API_KEY). The ledger lives in the volume (/data), so a code update never loses it.
# Every hour at :17 UTC: pull → pages (≤5) → articles (rest of the 15 writes/hour) → report. Same rules as run.sh.
set -uo pipefail
REPO=${CODE_REPO:-https://github.com/alizizo888-code/alizeidan123.git}
BR=${CODE_BRANCH:-blogger-vps}
APP=/app; DATA=/data
# GitHub keeps the data (owner order 2026-11-20): after every run the ledger, dashboard and reports go to the private repo,
# so the server can be cancelled at any moment and GitHub Actions (blogger-api.yml) or a new server carries on from there.
STATE_REPO=${STATE_REPO:-alizizo888-code/alizeidan123}; STATE_BRANCH=${STATE_BRANCH:-blogger-state}
mkdir -p "$DATA/reports"
# owner order 2026-12-03: his Claude subscription writes the articles (headless Claude Code, token CLAUDE_CODE_OAUTH_TOKEN)
if [ -n "${CLAUDE_CODE_OAUTH_TOKEN:-}" ] && ! command -v claude >/dev/null 2>&1; then npm i -g @anthropic-ai/claude-code >/dev/null 2>&1 && echo "claude-code installed" || echo "claude-code install failed"; fi
log() { echo "[$(date -u '+%F %T')Z] $*"; }

pull() {
  if [ ! -d "$APP/.git" ]; then git clone -q --depth 1 -b "$BR" "$REPO" "$APP" || return 1
  else git -C "$APP" fetch -q --depth 1 origin "$BR" && git -C "$APP" reset -q --hard "origin/$BR" || return 1; fi
  # the volume's ledger wins over the one in the code (first start: seed it from the code)
  # first start (new server, empty volume): take the newest ledger from GitHub when a token is set, else the code's copy
  if [ ! -f "$DATA/published.json" ] && [ -n "${GITHUB_TOKEN:-}" ]; then
    curl -fsS -H "Authorization: Bearer $GITHUB_TOKEN" -H "Accept: application/vnd.github.raw" \
      "https://api.github.com/repos/$STATE_REPO/contents/blogger/state/published.json?ref=$STATE_BRANCH" -o "$DATA/published.json" 2>/dev/null \
      && log "ledger seeded from GitHub" || rm -f "$DATA/published.json"
  fi
  [ -f "$DATA/published.json" ] || cp "$APP/blogger/state/published.json" "$DATA/published.json"
  cp "$DATA/published.json" "$APP/blogger/state/published.json"
}

sync_github() {
  [ -n "${GITHUB_TOKEN:-}" ] || { log "ledger not sent to GitHub: GITHUB_TOKEN not set"; return 0; }
  local D=/tmp/ledger i
  for i in 1 2 3; do
    rm -rf "$D"
    git clone -q --depth 1 --filter=blob:none --sparse -b "$STATE_BRANCH" "https://x-access-token:${GITHUB_TOKEN}@github.com/${STATE_REPO}.git" "$D" 2>"$DATA/gh-err.txt" || { sleep 5; continue; }
    git -C "$D" sparse-checkout set blogger/state >/dev/null 2>&1
    mkdir -p "$D/blogger/state/reports"
    cp "$DATA/published.json" "$D/blogger/state/published.json"
    [ -f "$DATA/DASHBOARD.md" ] && cp "$DATA/DASHBOARD.md" "$D/blogger/state/DASHBOARD.md"
    cp -r "$DATA/reports/." "$D/blogger/state/reports/" 2>/dev/null
    [ -f "$DATA/gsc.json" ] && cp "$DATA/gsc.json" "$D/blogger/state/gsc.json"
    [ -f "$DATA/gsc-index.json" ] && cp "$DATA/gsc-index.json" "$D/blogger/state/gsc-index.json"
    git -C "$D" add -A blogger/state
    git -C "$D" diff --cached --quiet && { rm -rf "$D"; return 0; }
    git -C "$D" -c user.name="oxygen-blogger (VPS)" -c user.email="noreply@users.noreply.github.com" commit -qm "Blogger ledger from the server" \
      && git -C "$D" push -q origin "HEAD:$STATE_BRANCH" 2>>"$DATA/gh-err.txt" && { log "ledger saved to GitHub"; rm -rf "$D"; return 0; }
    sleep 10
  done
  log "ledger NOT saved to GitHub (push failed 3 times): $(tail -c 200 "$DATA/gh-err.txt" 2>/dev/null | tr "\n" " " | sed "s/${GITHUB_TOKEN}/***/g")"; return 1
}

once() {
  pull || { log "pull failed"; return 1; }
  cd "$APP" || return 1
  if [ -z "${BLOGGER_REFRESH_TOKEN:-}" ]; then log "skip: BLOGGER_* not set"; return 0; fi
  local MODE=${1:-publish} P NP RC=0
  if [ "$MODE" = status ]; then node blogger/api/daily.js status; return $?; fi
  # batches every 3 hours, Riyadh time (owner order 2026-12-02): hours in blogger/accounts.json → schedule.batchHours; other hours stay silent
  local HR; HR=$(TZ=Asia/Riyadh date +%-H)
  if [ "${FORCE:-0}" != 1 ] && ! node -e "const h=require('./blogger/accounts.json').schedule.batchHours;process.exit(h.includes(+process.argv[1])?0:1)" "$HR" 2>/dev/null; then
    [ -f "$DATA/gsc.json" ] || true
    log "not a batch hour ($HR Riyadh) — quiet"; return 0
  fi
  # owner order 2026-12-03: night 22:00-06:00 Riyadh = full load, up to 2 Gmails at once; the other 16 hours = one Gmail per run, then the next one
  # owner order 2026-12-03: no fixed daily ceiling; Gmails work in WAVES of W (night and day alike). W adapts to the server load:
  # start 3, +1 when the 1-min load is calm, -1 when it is high, kept between 1 and 3 until the server proves it can take more. Day = all 17 one wave after another, looping.
  export DAILY_TARGET=${DAILY_TARGET_OVERRIDE:-600}
  local W=$(cat "$DATA/wave" 2>/dev/null || echo 3); local L NC; NC=$(nproc 2>/dev/null || echo 2); L=$(cut -d' ' -f1 /proc/loadavg 2>/dev/null || echo 0)
  if awk -v l="$L" -v n="$NC" 'BEGIN{exit !(l > n*0.8)}'; then W=$((W-1)); else W=$((W+1)); fi
  [ "$W" -lt 1 ] && W=1; [ "$W" -gt 3 ] && W=3; echo "$W" > "$DATA/wave"
  export ACC_PARALLEL=$W
  if [ "$HR" -ge 22 ] || [ "$HR" -lt 6 ]; then export CHAIN=1; log "night window: waves of $W Gmails (load $L)"; else export CHAIN=$(( (17 + W - 1) / W )); log "day window: waves of $W Gmails, $CHAIN waves to finish all 17 (load $L)"; fi
  if [ -n "${GACCOUNTS_URL:-}" ]; then log "$(DATA=$DATA node blogger/api/pool.js pull 2>&1 | tail -1)"; DATA=$DATA node blogger/api/pool.js hosts >/dev/null 2>&1; fi
  P=$(node blogger/api/pages.js 5 2>&1 | tail -1); log "pages: $P"
  NP=$(printf '%s' "$P" | sed -n 's/.*"pages":\([0-9]*\).*/\1/p'); NP=${NP:-0}
  # a page write refused by Blogger (one blog's quota) must not stop the articles of the other blogs (2026-11-20)
  if printf '%s' "$P" | grep -q '"blocked":true'; then log "pages blocked by Blogger this hour — articles go on"; fi
  # owner order 2026-12-03: night = ACC_PARALLEL Gmails together; day = the same number one AFTER another (each finishes its articles, then hands over to the next)
  RC=0; for c in $(seq 1 "$CHAIN"); do
    MAX_WRITES=$((15 * ACC_PARALLEL - NP)) node blogger/api/daily.js publish || RC=$?
    NP=0   # pages are written once per hour, only the first Gmail pays for them
  done
  # 2 old posts an hour get «&src=<title>» on their app links (the order then names the article it came from)
  # off since 2027-01-01 (Ali: nothing already published is edited): node blogger/api/daily.js retag 2
  cp "$APP/blogger/state/published.json" "$DATA/published.json"
  node blogger/api/report.js > /dev/null 2>&1 && cp -r "$APP/blogger/state/reports/." "$DATA/reports/" 2>/dev/null
  node blogger/api/hourly-report.js "$(TZ=Asia/Riyadh date +%F)" > "$DATA/reports/hourly-$(TZ=Asia/Riyadh date +%F).md" 2>/dev/null
  cp "$APP/blogger/state/DASHBOARD.md" "$DATA/" 2>/dev/null
  # once a day (the 03:17 UTC run): Search Console — submit missing / failed sitemaps of every blog and WordPress site
  if [ "$(date -u +%H)" = "04" ] || [ ! -f "$DATA/gsc.json" ]; then
    node blogger/api/gsc.js > "$DATA/gsc.log" 2>&1 && cp blogger/state/gsc.json "$DATA/gsc.json" 2>/dev/null; log "gsc: $(tail -c 300 "$DATA/gsc.log")"
  fi
  # once a day too: the real index state of up to 60 published articles (URL Inspection API) → gsc-index.json, used by the 23:55 report
  if [ "$(date -u +%H)" = "04" ] || [ ! -f "$DATA/gsc-index.json" ]; then
    [ -f "$DATA/gsc-index.json" ] && cp "$DATA/gsc-index.json" blogger/state/gsc-index.json 2>/dev/null
    node blogger/api/gsc.js inspect 120 > "$DATA/gsc-inspect.log" 2>&1 && cp blogger/state/gsc-index.json "$DATA/gsc-index.json" 2>/dev/null; log "index check: $(tail -c 300 "$DATA/gsc-inspect.log")"
  fi
  sync_github || true
  log "run done (exit $RC)"
  return $RC
}

# End-of-day report (23:55 Riyadh = 20:55 UTC): one plain-Arabic message to the owner's «reports» line through the hub.
# Needs MUTQAN_HOOK_URL + MUTQAN_SECRET in the project's environment (the center's «رابط الاستقبال» and «سر n8n»); without them it is only logged.
daily_report() {
  while true; do
    local now t s; now=$(date -u +%s); t=$(date -u -d "today 20:55" +%s); [ "$t" -le "$now" ] && t=$(date -u -d "tomorrow 20:55" +%s)
    s=$((t - now)); sleep "$s"
    ( cd "$APP" 2>/dev/null && cp "$DATA/published.json" blogger/state/published.json 2>/dev/null; cp "$DATA/gsc.json" blogger/state/gsc.json 2>/dev/null; cp "$DATA/gsc-index.json" blogger/state/gsc-index.json 2>/dev/null
      TXT=$(node blogger/api/daily-report.js 2>&1); log "daily report:"; echo "$TXT"
      if [ -n "${MUTQAN_HOOK_URL:-}" ] && [ -n "${MUTQAN_SECRET:-}" ]; then
        BODY=$(node -e "console.log(JSON.stringify({op:'master',text:process.argv[1]}))" "$TXT")
        SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "$MUTQAN_SECRET" | sed 's/^.* //')
        curl -fsS -m 30 -X POST "$MUTQAN_HOOK_URL" -H 'content-type: application/json' -H "X-Mutqan-Signature: $SIG" -d "$BODY" >/dev/null 2>&1 && log "daily report sent" || log "daily report NOT sent"
      elif [ -n "${GACCOUNTS_URL:-}" ] && [ -n "${GACCOUNTS_SECRET:-}" ]; then
        # no n8n hook on this server: the same signed channel the Gmail pool uses carries the report (op «daily»)
        BODY=$(node -e "console.log(JSON.stringify({ts:Math.floor(Date.now()/1000),op:'daily',day:new Date(Date.now()+3*3600e3).toISOString().slice(0,10),text:process.argv[1]}))" "$TXT")
        SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "$GACCOUNTS_SECRET" | sed 's/^.* //')
        curl -fsS -m 30 -X POST "$GACCOUNTS_URL" -H 'content-type: application/json' -H "X-Mutqan-Signature: $SIG" -d "$BODY" >/dev/null 2>&1 && log "daily report sent (pool channel)" || log "daily report NOT sent (pool channel)"
      else log "daily report not sent: neither MUTQAN_HOOK_URL/MUTQAN_SECRET nor GACCOUNTS_URL/GACCOUNTS_SECRET set"; fi ) || true
    sleep 90
  done
}

# every 5 minutes: did the desk change (new Gmail / «حفظ وتنشيط»)? then pull and run one pass now. One pass at a time (flock); a pass uses at most 2 Gmails.
watcher() {
  [ -n "${GACCOUNTS_URL:-}" ] || return 0
  while true; do
    sleep 300
    R=$( (cd "$APP" 2>/dev/null && DATA=$DATA node blogger/api/pool.js watch 2>&1 | tail -1) )
    if [ "$R" = RUN ]; then log "desk asked for a pass — running now"; ( flock -n 9 || { log "a pass is already running"; exit 0; }; FORCE=1 once publish ) 9>"$DATA/.pass.lock" || true; fi
  done
}

case "${1:-loop}" in
  once) once publish ;;
  status) once status ;;
  loop)
    log "oxygen-blogger started; status check:"; once status || true
    daily_report &
    watcher &
    # «Claude من الاشتراك»: the sites' second AI line (claude-relay.js), kept alive if it ever stops
    if [ -n "${CLAUDE_RELAY_SECRET:-}" ]; then ( while true; do DATA_DIR="$DATA" node "$APP/blogger/vps/claude-relay.js"; log "claude-relay stopped — restarting"; sleep 5; done ) & fi
    while true; do
      m=$(date -u +%-M); s=$(( ((77 - m) % 60) * 60 )); [ "$s" -eq 0 ] && s=3600
      sleep "$s"
      ( flock -w 600 9; once publish ) 9>"$DATA/.pass.lock" || true
    done ;;
esac
