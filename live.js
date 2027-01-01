// الموظف الصوتي: جلسة صوت لحظية مع Gemini Live (BidiGenerateContent)
import WebSocket from 'ws';

const TOOLS = [
  {name: 'price', description: 'السعر الكلي للغسيل أو التركيب أو النقل أو الفك من جدول المالك. نادها قبل ما تقول أي سعر، ونادها تاني لما العميل يطلب خصم أو يعرض رقم أو يغيّر العدد. الرقم للعدد كله: قوله زي ما هو من غير ضرب ولا جمع.', parameters: {type: 'OBJECT', properties: {work: {type: 'STRING', enum: ['غسيل', 'تركيب', 'نقل', 'فك']}, type: {type: 'STRING', description: 'سبليت، شباك، كاسيت، دولابي، مخفي'}, qty: {type: 'INTEGER', description: 'العدد الكلي اللي قاله العميل. ممنوع تحط 1 لو قال أكتر'}, inner_only: {type: 'BOOLEAN', description: 'لازم في غسيل السبليت: true = الوحدة الداخلية بس، false = داخلي وخارجي'}, lower: {type: 'BOOLEAN', description: 'العميل طلب تخفيض من غير رقم'}, bid: {type: 'INTEGER', description: 'الرقم اللي عرضه العميل'}}, required: ['work', 'qty']}},
  {name: 'save_order', description: 'سجّل طلب العميل. استعملها مرة واحدة، بعد ما تعرف الخدمة والمكان وتعيد الكلام على العميل ويوافق.', parameters: {type: 'OBJECT', properties: {service: {type: 'STRING', description: 'الخدمة أو العطل زي ما قاله العميل'}, name: {type: 'STRING'}, city: {type: 'STRING'}, district: {type: 'STRING', description: 'الحي'}, qty: {type: 'INTEGER', description: 'العدد لو قاله'}, time: {type: 'STRING', description: 'الموعد اللي العميل طلبه'}, details: {type: 'STRING'}, phone: {type: 'STRING', description: 'رقم تاني لو العميل قال اتصلوا عليه'}}, required: ['service']}},
  {name: 'send_whatsapp', description: 'ابعت للعميل على واتساب رقمه رابط يحدد موقعه بضغطة، ومحادثة الواتساب بتكمل معه من بعد المكالمة. نادها بعد تسجيل الطلب، أو لما يحب يرسل موقعه أو صور.', parameters: {type: 'OBJECT', properties: {}}},
  {name: 'need_human', description: 'نادِ مسؤول من الفريق يدخل المكالمة: العميل طلب فني أو موظف، أو عنده شكوى، أو الموضوع محتاج قرار. بيوصله إشعار ورسالة فيها لينك الدخول. كمّل إنت مع العميل لحد ما يدخل.', parameters: {type: 'OBJECT', properties: {why: {type: 'STRING', description: 'العميل مين وعايز إيه في جملة'}}, required: ['why']}},
  {name: 'came_from', description: 'سجّل العميل عرفنا منين، لما يقول هو. ممنوع التخمين.', parameters: {type: 'OBJECT', properties: {place: {type: 'STRING', description: 'المكان زي ما قاله العميل: جوجل، تيك توك، يوتيوب، صديق…'}}, required: ['place']}},
  {name: 'end_call', description: 'اقفل المكالمة بعد ما تودّع العميل.', parameters: {type: 'OBJECT', properties: {}}},
];

/** «اتصل واتفق»: السعر من البنود اللي علي كتبها للمكالمة دي، مش من الجدول */
export const dealTools = items => items.length ? [{name: 'price', description: 'المفاصلة على بند من بنود المكالمة: السعر الجديد المسموح. نادها بس لما العميل يطلب تخفيض أو يعرض رقم أو يغيّر العدد.', parameters: {type: 'OBJECT', properties: {item: {type: 'STRING', enum: items, description: 'اسم البند زي ما هو'}, qty: {type: 'INTEGER', description: 'العدد، لو العميل غيّره'}, lower: {type: 'BOOLEAN', description: 'العميل طلب تخفيض من غير رقم'}, bid: {type: 'INTEGER', description: 'الرقم اللي عرضه العميل للعدد كله'}}, required: ['item']}}, ...TOOLS.filter(t => !['price', 'came_from'].includes(t.name))] : TOOLS;

/** بيجرب الموديلات بالترتيب. بيرجع جلسة جاهزة، أو بيرمي خطأ لو ولا واحد اشتغل */
export async function openLive({url, key, models, voice, prompt, on, tools = true}) {
  let last = 'مفيش موديل';
  const t0 = Date.now(); for (const m of models) { if (Date.now() - t0 > 12000) break; try { return await one({url, key, m, voice, prompt, on, tools}); } catch (e) { last = m + ': ' + e.message; } }
  throw new Error(last);
}
/** جلسة بتطوّل: جوجل بيقفل الاتصال كل شوية دقايق، فبنكمل نفس الجلسة على اتصال جديد (resume)، والكلام القديم بيتضغط بدل ما الجلسة تقف */
async function one(o) { try { return await sess(o, true); } catch (e) { if (!/1007|invalid|unknown name|INVALID_ARGUMENT/i.test(e.message)) throw e; return sess(o, false); } }
function sess({url, key, m, voice, prompt, on, tools}, long) {
  return new Promise((ok, no) => {
    let ws = null, closed = false, up = false, handle = '', swaps = 0; const send = o => { if (ws && ws.readyState === 1) ws.send(JSON.stringify(o)); };
    const api = {model: m, audio: (b, rate) => send({realtimeInput: {audio: {data: b.toString('base64'), mimeType: 'audio/pcm;rate=' + rate}}}), text: s => send({realtimeInput: {text: s}}), result: (id, name, response) => send({toolResponse: {functionResponses: [{id, name, response}]}}), close: () => { closed = true; if (ws) ws.close(); }};
    const link = h => new Promise((yes, bad) => {
      const w = new WebSocket((url || 'wss://generativelanguage.googleapis.com/ws/google.ai.generativelanguage.v1beta.GenerativeService.BidiGenerateContent') + '?key=' + encodeURIComponent(key), {handshakeTimeout: 8000}); let ready = false; const t = setTimeout(() => { if (!ready) { bad(new Error('timeout')); w.terminate(); } }, 9000);
      w.on('open', () => {
        const g = {responseModalities: ['AUDIO'], speechConfig: {voiceConfig: {prebuiltVoiceConfig: {voiceName: voice}}}}; if (/live/.test(m) && !/2\.5/.test(m)) g.thinkingConfig = {thinkingLevel: 'MINIMAL'};
        const s = {model: 'models/' + m, generationConfig: g, systemInstruction: {parts: [{text: prompt}]}, inputAudioTranscription: {}, outputAudioTranscription: {}}; if (tools) s.tools = [{functionDeclarations: Array.isArray(tools) ? tools : TOOLS}]; if (long && tools) { s.contextWindowCompression = {slidingWindow: {}}; s.sessionResumption = h ? {handle: h} : {}; } w.send(JSON.stringify({setup: s}));
      });
      w.on('message', d => {
        let j; try { j = JSON.parse(d.toString()); } catch { return; }
        if (j.setupComplete) { ready = true; clearTimeout(t); return yes(w); } if (w !== ws) return; if (j.sessionResumptionUpdate) { if (j.sessionResumptionUpdate.resumable && j.sessionResumptionUpdate.newHandle) handle = j.sessionResumptionUpdate.newHandle; return; } if (j.goAway) { swap('goAway'); return; }
        const c = j.serverContent; if (c) {
          if (c.interrupted) on.interrupted(); for (const p of c.modelTurn?.parts || []) if (p.inlineData?.data) on.audio(Buffer.from(p.inlineData.data, 'base64'));
          if (c.inputTranscription?.text) on.said('cust', c.inputTranscription.text); if (c.outputTranscription?.text) on.said('bot', c.outputTranscription.text); if (c.turnComplete) on.turn();
        }
        for (const f of j.toolCall?.functionCalls || []) Promise.resolve(on.tool(f.name, f.args || {})).then(r => api.result(f.id, f.name, r), e => api.result(f.id, f.name, {error: String(e.message).slice(0, 200)}));
      });
      w.on('error', e => { if (!ready) { clearTimeout(t); bad(new Error(String(e.message).replace(/key=[^&\s]+/g, 'key=…'))); } });
      w.on('close', (c, r) => { clearTimeout(t); const why = c + ' ' + String(r).slice(0, 160); if (!ready) bad(new Error('close ' + why)); else if (!closed && w === ws) { if (handle && !/429|quota|exhaust|1008/i.test(why)) swap(why); else on.closed(why); } });
    });
    let busy = false; const swap = async why => { if (busy || closed) return; if (!handle || ++swaps > 40) return on.closed(why); busy = true; try { const w = await link(handle), old = ws; if (closed) { w.close(); return; } ws = w; old.close(); console.log('[live] نفس الجلسة على اتصال جديد', swaps, why.slice(0, 40)); } catch (e) { if (!closed && (!ws || ws.readyState !== 1)) on.closed(why + ' / ' + e.message); } busy = false; };
    link('').then(w => { ws = w; up = true; ok(api); }, no);
  });
}
