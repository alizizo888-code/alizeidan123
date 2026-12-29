#!/bin/sh
# السنترال: بيستنى لحد ما يتوصل خط، وبعدها ينزّل Asterisk ويشغّله، ويعيد تحميله لو الإعدادات اتغيّرت.
#   pbx.sh prepare <فولدر الإعدادات> <فولدر التشغيل>   أو   pbx.sh run
prepare() {
  P=$1; A=$2; M=$(ls -d /usr/lib/*/asterisk/modules /usr/lib/asterisk/modules 2>/dev/null | head -1); mkdir -p "$A/etc" "$A/run" "$A/lib" "$A/log" "$A/spool"
  printf '[directories]\nastetcdir => %s\nastmoddir => %s\nastvarlibdir => /var/lib/asterisk\nastdbdir => %s\nastkeydir => %s\nastdatadir => /usr/share/asterisk\nastagidir => %s\nastspooldir => %s\nastrundir => %s\nastlogdir => %s\n[options]\nverbose=2\n' "$A/etc" "$M" "$A/lib" "$A/lib" "$A/lib" "$A/spool" "$A/run" "$A/log" > "$A/etc/asterisk.conf"
  cp "$P/pjsip.conf" "$P/rtp.conf" "$P/manager.conf" "$P/extensions.conf" "$A/etc/"; printf '[general]\nenabled=no\n' > "$A/etc/http.conf"; printf '[logfiles]\nconsole => notice,warning,error\n' > "$A/etc/logger.conf"
  # بيتحمّل اللي محتاجينه بس
  { echo '[modules]'; echo 'autoload=no'; for m in res_timing_timerfd res_sorcery_config res_sorcery_memory res_sorcery_astdb res_curl res_audiosocket res_rtp_asterisk res_pjproject res_pjsip res_pjsip_session res_pjsip_authenticator_digest res_pjsip_outbound_authenticator_digest res_pjsip_outbound_registration res_pjsip_endpoint_identifier_ip res_pjsip_caller_id res_pjsip_nat res_pjsip_rfc3326 res_pjsip_dtmf_info res_pjsip_sdp_rtp res_pjsip_registrar res_pjsip_pubsub bridge_simple bridge_softmix codec_alaw codec_ulaw codec_resample format_pcm chan_pjsip app_dial app_audiosocket app_playtones app_senddtmf func_callerid func_channel func_curl func_uri func_logic func_strings res_clioriginate pbx_config; do [ -f "$M/$m.so" ] && echo "load=$m.so"; done; } > "$A/etc/modules.conf"
}
case "$1" in
  prepare) prepare "$2" "$3";;
  *) P=${PBX_DIR:-/pbx}; A=/run/oxypbx
    while [ ! -f "$P/line.on" ]; do sleep 10; done
    command -v asterisk >/dev/null || { export DEBIAN_FRONTEND=noninteractive; apt-get update -q >/dev/null && apt-get install -y -q --no-install-recommends asterisk asterisk-modules asterisk-config >/dev/null; } || { echo 'asterisk install failed'; sleep 60; exit 1; }
    while :; do
      [ -f "$P/line.on" ] || { sleep 10; continue; }
      prepare "$P" "$A"; S=$(cat "$P"/*.conf | md5sum); asterisk -f -C "$A/etc/asterisk.conf" & X=$!
      while kill -0 $X 2>/dev/null; do sleep 10; [ -f "$P/line.on" ] || { kill $X; break; }; N=$(cat "$P"/*.conf | md5sum); [ "$N" = "$S" ] || { echo reload; kill $X; break; }; done; wait $X 2>/dev/null; sleep 3
    done;;
esac
