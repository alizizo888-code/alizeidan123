// إعدادات Asterisk من بيانات الخط، والاتصال بيه (AMI)
import fs from 'node:fs';
import net from 'node:net';
import {randomBytes} from 'node:crypto';

const safe = (s, re = /[^A-Za-z0-9._+@-]/g) => String(s || '').replace(re, '');
/** false = مفيش خط، والسنترال يفضل مقفول */
export function writeLine(dir, L, P) {
  const on = !!(L && L.host && L.user && L.pass), f = dir + '/line.on'; if (!on) { fs.rmSync(f, {force: true}); return false; }
  const host = safe(L.host), user = safe(L.user), num = safe(L.num, /\D/g), port = Math.max(1, Math.min(65535, +L.port || 5060)), pass = String(L.pass).replace(/[\r\n;]/g, ''), sec = dir + '/ami'; if (!fs.existsSync(sec)) fs.writeFileSync(sec, randomBytes(16).toString('hex'), {mode: 0o600}); const ami = fs.readFileSync(sec, 'utf8').trim(), ip = safe(process.env.PUBLIC_IP), H = process.env.BRAIN || '127.0.0.1';
  const w = (n, s) => fs.writeFileSync(`${dir}/${n}`, s, {mode: 0o600});
  w('pjsip.conf', `[global]\ntype=global\nendpoint_identifier_order=ip\nuser_agent=OxygenPBX\n[t]\ntype=transport\nprotocol=udp\nbind=0.0.0.0:${process.env.SIP_PORT || 5080}\n${ip ? `external_media_address=${ip}\nexternal_signaling_address=${ip}\n` : ''}[a]\ntype=auth\nauth_type=userpass\nusername=${user}\npassword=${pass}\n[line]\ntype=aor\ncontact=sip:${host}:${port}\nqualify_frequency=60\n[line]\ntype=identify\nendpoint=line\nmatch=${host}\n[line]\ntype=endpoint\ntransport=t\ncontext=in\ndisallow=all\nallow=alaw,ulaw\naors=line\noutbound_auth=a\nfrom_user=${user}\nfrom_domain=${host}\ndirect_media=no\nrtp_symmetric=yes\nforce_rport=yes\nrewrite_contact=yes\ndtmf_mode=auto\n[reg]\ntype=registration\ntransport=t\noutbound_auth=a\nserver_uri=sip:${host}:${port}\nclient_uri=sip:${user}@${host}:${port}\ncontact_user=${user}\nretry_interval=60\nforbidden_retry_interval=600\n`);
  w('rtp.conf', '[general]\nrtpstart=10000\nrtpend=10060\nstrictrtp=yes\n');
  w('manager.conf', `[general]\nenabled=yes\nport=5038\nbindaddr=${process.env.AMI_BIND || '127.0.0.1'}\n[brain]\nsecret=${ami}\nread=dtmf,system\nwrite=originate\n`);
  w('extensions.conf', `[general]\nstatic=yes\n[in]\nexten => _[+0-9a-zA-Z].,1,Goto(ai,s,1)\nexten => s,1,Goto(ai,s,1)\n[ai]\nexten => s,1,NoOp()\n same => n,Set(ID=\${CURL(http://${H}:${P.http}/start?from=\${URIENCODE(\${CALLERID(num)})}&chan=\${URIENCODE(\${CHANNEL})}&dial=\${DIALID})})\n same => n,GotoIf($[\${LEN(\${ID})}=36]?go)\n same => n,Hangup(17)\n same => n(go),Answer()\n same => n,Wait(0.4)\n same => n,AudioSocket(\${ID},${H}:${P.audio})\n same => n,Hangup()\n`);
  w('line.on', num || user); return true;
}
export class Ami {
  constructor(dir, on) { this.dir = dir; this.on = on; this.ok = false; this.state = ''; }
  start() {
    if (this.dead) return; const s = this.s = net.connect(5038, process.env.PBX_HOST || '127.0.0.1'); let b = '';
    s.on('connect', () => this.send({Action: 'Login', Username: 'brain', Secret: fs.readFileSync(this.dir + '/ami', 'utf8').trim()}));
    s.on('data', d => { b += d; let i; while ((i = b.indexOf('\r\n\r\n')) >= 0) { const e = {}; for (const l of b.slice(0, i).split('\r\n')) { const k = l.indexOf(':'); if (k > 0) e[l.slice(0, k)] = l.slice(k + 1).trim(); } b = b.slice(i + 4); if (e.Response === 'Success' && /accepted/i.test(e.Message || '')) this.ok = true; if (e.Event === 'Registry') this.state = e.Status || ''; this.on(e); } });
    s.on('error', () => {}); s.on('close', () => { this.ok = false; if (!this.dead) setTimeout(() => this.start(), 5000); });
  }
  stop() { this.dead = true; if (this.s) this.s.destroy(); }
  send(o) { this.s.write(Object.entries(o).map(([k, v]) => `${k}: ${String(v).replace(/[\r\n]/g, ' ')}`).join('\r\n') + '\r\n\r\n'); }
  dial(to, id) { const n = String(to).replace(/[^\d+]/g, ''); this.send({Action: 'Originate', Channel: (process.env.DIAL || 'PJSIP/%n@line').replace('%n', n), Context: 'ai', Exten: 's', Priority: 1, Timeout: 40000, Async: 'true', Variable: '__DIALID=' + id}); }
}
