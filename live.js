// الموظف الصوتي: جلسة صوت لحظية مع Gemini Live (BidiGenerateContent)
import WebSocket from 'ws';

const TOOLS = [
  {name: 'price', description: 'سعر الغسيل أو التركيب أو النقل أو الفك من السيستم. نادها قبل ما تقول أي سعر، ونادها تاني لما العميل يطلب خصم أو يعرض رقم. قول الرقم اللي بيرجع بس.', parameters: {type: 'OBJECT', properties: {work: {type: 'STRING', enum: ['غسيل', 'تركيب', 'نقل', 'فك']}, type: {type: 'STRING', description: 'سبليت، شباك، كاسيت، دولابي، مخفي'}, qty: {type: 'INTEGER'}, inner_only: {type: 'BOOLEAN', description: 'غسيل الوحدة الداخلية بس'}, lower: {type: 'BOOLEAN', description: 'العميل طلب خصم'}, bid: {type: 'INTEGER', description: 'الرقم اللي العميل عرضه بالريال'}}, required: ['work', 'qty']}},
  {name: 'save_order', description: 'سجّل طلب العميل. استعملها مرة واحدة، بعد ما تعرف الخدمة والمكان وتعيد الكلام على العميل ويوافق.', parameters: {type: 'OBJECT', properties: {service: {type: 'STRING', description: 'الخدمة أو العطل زي ما قاله العميل'}, name: {type: 'STRING'}, city: {type: 'STRING'}, district: {type: 'STRING', description: 'الحي'}, qty: {type: 'INTEGER', description: 'العدد لو قاله'}, time: {type: 'STRING', description: 'الموعد اللي العميل طلبه'}, details: {type: 'STRING'}, phone: {type: 'STRING', description: 'رقم تاني لو العميل قال اتصلوا عليه'}}, required: ['service']}},
  {name: 'send_whatsapp', description: 'ابعت للعميل رسالة واتساب على رقمه عشان يبعت اللوكيشن أو الصور. بعد موافقته بس.', parameters: {type: 'OBJECT', properties: {}}},
  {name: 'need_human', description: 'العميل عايز موظف، أو الموضوع شكوى أو محتاج قرار. بيوصل تنبيه للفريق يكلمه.', parameters: {type: 'OBJECT', properties: {why: {type: 'STRING'}}, required: ['why']}},
  {name: 'transfer_call', description: 'حوّل المكالمة لفني أو موظف دلوقتي. لما العميل يصمم يكلم فني أو موظف، أو عنده شكوى، أو الموضوع محتاج قرار. قل له جملة قصيرة إنك بتحوله وبعدها نادها.', parameters: {type: 'OBJECT', properties: {why: {type: 'STRING', description: 'العميل مين وعايز إيه في جملة'}}, required: ['why']}},
  {name: 'end_call', description: 'اقفل المكالمة بعد ما تودّع العميل.', parameters: {type: 'OBJECT', properties: {}}},
];

/** بيجرب الموديلات بالترتيب. بيرجع جلسة جاهزة، أو بيرمي خطأ لو ولا واحد اشتغل */
export async function openLive({url, key, models, voice, prompt, on, tools = true, move = false}) {
  let last = 'مفيش موديل';
  for (const m of models) { try { return await one({url, key, m, voice, prompt, on, tools, move}); } catch (e) { last = m + ': ' + e.message; } }
  throw new Error(last);
}
function one({url, key, m, voice, prompt, on, tools, move}) {
  return new Promise((ok, no) => {
    const ws = new WebSocket((url || 'wss://generativelanguage.googleapis.com/ws/google.ai.generativelanguage.v1beta.GenerativeService.BidiGenerateContent') + '?key=' + encodeURIComponent(key), {handshakeTimeout: 8000}); let ready = false, closed = false;
    const t = setTimeout(() => { if (!ready) { no(new Error('timeout')); ws.terminate(); } }, 9000), send = o => { if (ws.readyState === 1) ws.send(JSON.stringify(o)); };
    const api = {model: m, audio: (b, rate) => send({realtimeInput: {audio: {data: b.toString('base64'), mimeType: 'audio/pcm;rate=' + rate}}}), text: s => send({realtimeInput: {text: s}}), result: (id, name, response) => send({toolResponse: {functionResponses: [{id, name, response}]}}), close: () => { closed = true; ws.close(); }};
    ws.on('open', () => {
      const g = {responseModalities: ['AUDIO'], speechConfig: {voiceConfig: {prebuiltVoiceConfig: {voiceName: voice}}}}; if (/live/.test(m) && !/2\.5/.test(m)) g.thinkingConfig = {thinkingLevel: 'MINIMAL'};
      const s = {model: 'models/' + m, generationConfig: g, systemInstruction: {parts: [{text: prompt}]}, inputAudioTranscription: {}, outputAudioTranscription: {}}; if (tools) s.tools = [{functionDeclarations: TOOLS.filter(t => t.name !== (move ? 'need_human' : 'transfer_call'))}]; send({setup: s});
    });
    ws.on('message', d => {
      let j; try { j = JSON.parse(d.toString()); } catch { return; }
      if (j.setupComplete) { ready = true; clearTimeout(t); return ok(api); }
      const c = j.serverContent; if (c) {
        if (c.interrupted) on.interrupted(); for (const p of c.modelTurn?.parts || []) if (p.inlineData?.data) on.audio(Buffer.from(p.inlineData.data, 'base64'));
        if (c.inputTranscription?.text) on.said('cust', c.inputTranscription.text); if (c.outputTranscription?.text) on.said('bot', c.outputTranscription.text); if (c.turnComplete) on.turn();
      }
      for (const f of j.toolCall?.functionCalls || []) Promise.resolve(on.tool(f.name, f.args || {})).then(r => api.result(f.id, f.name, r), e => api.result(f.id, f.name, {error: String(e.message).slice(0, 200)}));
    });
    ws.on('error', e => { if (!ready) { clearTimeout(t); no(new Error(String(e.message).replace(/key=[^&\s]+/g, 'key=…'))); } });
    ws.on('close', (c, r) => { clearTimeout(t); if (!ready) no(new Error('close ' + c + ' ' + String(r).slice(0, 160))); else if (!closed) on.closed(c + ' ' + String(r).slice(0, 160)); });
  });
}
