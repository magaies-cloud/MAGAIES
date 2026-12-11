<?php
// مطابقة المبلغ بالأرقام مع المبلغ المكتوب بالحروف (التفقيط) لمنع أخطاء 500↔5000 و 3000↔300000
if (defined('MAGAIES_OCR_AMOUNT_WORDS')) return;
define('MAGAIES_OCR_AMOUNT_WORDS', 1);

function ocrNormalizeArabicWords(string $s): string {
    $s = preg_replace('/[\x{064B}-\x{065F}\x{0640}]/u', '', $s);
    $s = strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ؤ' => 'و', 'ئ' => 'ي']);
    return mb_strtolower(trim($s));
}

function ocrParseAmountWords(string $text): float {
    $raw = trim($text);
    if ($raw === '' || preg_match('/\d/u', $raw)) return 0.0;
    $s = ocrNormalizeArabicWords($raw);
    $s = preg_replace('/(فقط|لا غير|لاغير|جنيهات|جنيها|جنيه|سودانيه|سوداني|دولارا|دولار|ريال|درهم)/u', ' ', $s);
    $s = preg_replace('/\b(only|pounds?|sdg|usd|dollars?|and)\b/u', ' ', $s);
    $s = preg_replace('/[^\p{L}\s-]/u', ' ', $s);
    $tokens = preg_split('/[\s-]+/u', $s, -1, PREG_SPLIT_NO_EMPTY);
    $ones = ['واحد'=>1,'واحده'=>1,'احد'=>1,'اثنان'=>2,'اثنين'=>2,'اثنتان'=>2,'اثنتين'=>2,'اثنا'=>2,'اثني'=>2,'ثلاث'=>3,'ثلاثه'=>3,'اربع'=>4,'اربعه'=>4,'خمس'=>5,'خمسه'=>5,'ست'=>6,'سته'=>6,'سبع'=>7,'سبعه'=>7,'ثمان'=>8,'ثماني'=>8,'ثمانيه'=>8,'تسع'=>9,'تسعه'=>9,
        'one'=>1,'two'=>2,'three'=>3,'four'=>4,'five'=>5,'six'=>6,'seven'=>7,'eight'=>8,'nine'=>9,'ten'=>10,'eleven'=>11,'twelve'=>12,'thirteen'=>13,'fourteen'=>14,'fifteen'=>15,'sixteen'=>16,'seventeen'=>17,'eighteen'=>18,'nineteen'=>19];
    $tens = ['عشرون'=>20,'عشرين'=>20,'ثلاثون'=>30,'ثلاثين'=>30,'اربعون'=>40,'اربعين'=>40,'خمسون'=>50,'خمسين'=>50,'ستون'=>60,'ستين'=>60,'سبعون'=>70,'سبعين'=>70,'ثمانون'=>80,'ثمانين'=>80,'تسعون'=>90,'تسعين'=>90,
        'twenty'=>20,'thirty'=>30,'forty'=>40,'fifty'=>50,'sixty'=>60,'seventy'=>70,'eighty'=>80,'ninety'=>90];
    $mults = ['الف'=>1000,'الفا'=>1000,'الاف'=>1000,'آلاف'=>1000,'thousand'=>1000,'مليون'=>1000000,'مليونا'=>1000000,'ملايين'=>1000000,'million'=>1000000,'مليار'=>1000000000,'مليارا'=>1000000000,'مليارات'=>1000000000,'billion'=>1000000000];
    $duals = ['الفان'=>2000,'الفين'=>2000,'مليونان'=>2000000,'مليونين'=>2000000,'مائتان'=>200,'مائتين'=>200,'مئتان'=>200,'مئتين'=>200];
    $total = 0.0; $cur = 0.0; $matched = 0;
    foreach ($tokens as $t) {
        if (mb_substr($t, 0, 1) === 'و' && mb_strlen($t) > 2 && !isset($ones[$t]) && !isset($tens[$t]) && !isset($mults[$t]) && !isset($duals[$t])) $t = mb_substr($t, 1);
        if (isset($duals[$t])) { $v = $duals[$t]; if ($v >= 1000) { $total += $v; } else { $cur += $v; } $matched++; continue; }
        if (isset($ones[$t])) { $cur += $ones[$t]; $matched++; continue; }
        if (isset($tens[$t])) { $cur += $tens[$t]; $matched++; continue; }
        if ($t === 'عشر' || $t === 'عشره') { $cur += 10; $matched++; continue; }
        if ($t === 'hundred') { $cur = ($cur ?: 1) * 100; $matched++; continue; }
        if (preg_match('/^(.*)(مائه|مئه|مايه)$/u', $t, $m)) {
            $p = $m[1]; $mul = $p === '' ? 1 : ($ones[$p] ?? ($ones[$p . 'ه'] ?? 0));
            if ($mul > 0) { $cur += $mul * 100; $matched++; continue; }
        }
        if (isset($mults[$t])) { $total += ($cur ?: 1) * $mults[$t]; $cur = 0; $matched++; continue; }
    }
    return $matched > 0 ? (float)($total + $cur) : 0.0;
}

/**
 * يطابق المبلغ بالأرقام مع التفقيط. يصحح تلقائياً فقط أخطاء الأصفار (فرق 10× / 100× / 1000×)
 * ويرفع تحذيراً واضحاً في أي اختلاف آخر دون تغيير المبلغ.
 */
function ocrCrossCheckAmountWithWords(array &$data): array {
    $warnings = [];
    $words = trim((string)($data['amount_in_words'] ?? ''));
    $wordsAmt = $words !== '' ? ocrParseAmountWords($words) : 0.0;
    $data['amount_words_value'] = $wordsAmt;
    if ($wordsAmt <= 0) return $warnings;
    $amt = (float)($data['amount'] ?? 0);
    if ($amt <= 0) {
        $data['amount'] = $wordsAmt;
        $data['amount_source'] = 'words';
        $warnings[] = 'المبلغ بالأرقام غير ظاهر — اعتُمد المبلغ المكتوب بالحروف (' . number_format($wordsAmt) . ')';
        return $warnings;
    }
    if (abs($amt - $wordsAmt) < 0.5) { $data['amount_words_match'] = true; return $warnings; }
    $ratio = max($amt, $wordsAmt) / min($amt, $wordsAmt);
    foreach ([10, 100, 1000, 10000] as $r) {
        if (abs($ratio - $r) / $r < 0.005) {
            $data['amount'] = $wordsAmt;
            $data['amount_source'] = 'words_corrected';
            $warnings[] = 'صُحّح المبلغ من ' . number_format($amt) . ' إلى ' . number_format($wordsAmt) . ' حسب المبلغ المكتوب بالحروف';
            return $warnings;
        }
    }
    $data['amount_mismatch'] = true;
    $warnings[] = 'المبلغ بالأرقام (' . number_format($amt) . ') لا يطابق المبلغ بالحروف (' . number_format($wordsAmt) . ') — يرجى التدقيق';
    return $warnings;
}
