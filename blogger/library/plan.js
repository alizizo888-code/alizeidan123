// Article plans for the library. No AI call, no publishing: node blogger/library/plan.js
const cfg = require('./config.json')
const NET = require('../network.json')

// one real question per article (not one title repeated over districts)
const TOPICS = {
  fridge: [
    ['غرفة التبريد لا تصل لدرجتها: ماذا تفحص قبل طلب الفني؟', 'مكة المكرمة'],
    ['تراكم الثلج على المبخر في غرف التجميد: الأسباب والعلاج', 'جدة'],
    ['باب غرفة التبريد والجوانات: متى يكون التسريب سبب ضعف البرودة؟', 'مكة المكرمة'],
    ['صيانة وحدة التكثيف لمطعم يعمل في حرارة الصيف', 'مكة المكرمة'],
    ['الرطوبة وتآكل مكونات غرف التبريد قرب البحر', 'جدة'],
    ['صوت كمبروسر غرفة التبريد تغير: علامات لا تؤجلها', 'جدة'],
    ['انقطاع الكهرباء عن غرفة التجميد: كيف تحمي البضاعة؟', 'مكة المكرمة'],
    ['تجهيز غرفة تبريد جديدة لمحل: أسئلة تحسمها قبل التركيب', 'جدة'],
    ['جدول صيانة وقائية لغرف تبريد المطاعم قبل موسم الزحام', 'مكة المكرمة'],
    ['إصلاح غرفة التبريد أم استبدال وحدتها: كيف تقرر؟', 'جدة'],
  ],
}
// every section has 3 wordings; each article takes a different one
const SECTIONS = [
  ['كيف تظهر المشكلة', 'العلامات التي يلاحظها صاحب المحل أولاً', 'موقف افتراضي يوضح المشكلة'],
  ['الأسباب الأكثر احتمالاً', 'من أين يبدأ الخلل', 'سبب ونتيجة لكل عطل'],
  ['فحوصات آمنة قبل الاتصال', 'ما تلاحظه دون فتح أي جزء', 'قائمة تحقق للعامل المسؤول'],
  ['خطوات الفني في الموقع', 'ماذا تتوقع أثناء الزيارة', 'كيف يتم التشخيص'],
  ['أثر مناخ المدينة ونوع المبنى', 'ما يختلف في هذه المدينة', 'ظروف التشغيل المحلية'],
  ['أخطاء تزيد العطل', 'تصرفات يجب تجنبها', 'حلول مؤقتة تكلف أكثر لاحقاً'],
  ['الوقاية بعد الإصلاح', 'روتين أسبوعي وشهري', 'سجل متابعة بسيط للغرفة'],
  ['أسئلة شائعة', 'أسئلة أصحاب المطاعم', 'أسئلة قبل طلب الخدمة'],
]
const LABELS = [['غرف تبريد', 'أعطال'], ['غرف تجميد', 'صيانة وقائية'], ['تبريد المطاعم', 'إرشادات'], ['تبريد المحلات', 'قرارات الشراء']]

function plans(blogId = cfg.testBlog, n = cfg.perGmail) {
  const b = NET.find((x) => x.id === blogId)
  const topics = b && TOPICS[b.angle]
  if (!topics) throw new Error('no topics for blog ' + blogId)
  return topics.slice(0, n).map(([topic, city], i) => ({
    n: i + 1, blog: b.id, kind: b.angle, city, brand: b.name,
    title: `${topic} | ${city}`,
    labels: LABELS[i % LABELS.length],
    outline: SECTIONS.map((v, s) => v[(i + s) % 3]),
  }))
}
module.exports = { plans, SECTIONS }
if (require.main === module) for (const p of plans()) console.log(`${p.n}. ${p.title}  [${p.labels.join('، ')}]`)
