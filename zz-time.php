<?php
// يقيس وقت أدوات القراية (قراية بس)
foreach ([['find', ['q' => 'الفيصل']], ['customer_find', ['words' => [['قصر الفيصل', 'الفيصل', 'فيصل'], ['قصر', 'قاعة']]]], ['find', ['q' => 'الفيصل']], ['customers_today', ['days' => 1]]] as $x) {
    $t = microtime(true); $n = get_num_queries();
    try { $r = MWC_Self::tool($x[0], $x[1]); } catch (Throwable $e) { $r = ['ok' => 0, 'error' => $e->getMessage()]; }
    echo $x[0], ' ', round(microtime(true) - $t, 1), 's q=', get_num_queries() - $n, ' ok=', (int) !empty($r['ok']), ' len=', strlen(wp_json_encode($r)), ' ', $r['error'] ?? '', "\n";
}
// ملف للقياس بس، بيتمسح بعد الاختبار. ===============================================================================================================
