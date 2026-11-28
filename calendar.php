<?php
/**
 * ปฏิทินจันทรคติล้านนา
 * ผู้ดูแลและเผยแพร่ฉบับ Git นี้: saam3rd (@saam3rd)
 * ตัวอย่างฉบับ Git: https://www.lannaway.com/calendar/
 * ฉบับต้นแบบเต็มของผู้พัฒนา: https://www.lannaway.com/gongmu/lanna_calendar.php
 * แหล่งอ้างอิงระบุไว้ท้ายหน้าปฏิทิน
 */

/* ─────────────────────────────────────────────────────────────
   1. NAVIGATION — อ่านเดือน+ปีจาก GET หรือใช้เดือนปัจจุบัน
   ───────────────────────────────────────────────────────────── */
$today = new DateTimeImmutable('today', new DateTimeZone('Asia/Bangkok'));
$defaultYear = (int) $today->format('Y');
$defaultMonth = (int) $today->format('n');

if (isset($_GET['y'], $_GET['m'])) {
    $viewYear = (int) $_GET['y'];
    $viewMonth = (int) $_GET['m'];
} else {
    $viewYear = $defaultYear;
    $viewMonth = $defaultMonth;
}

$viewYear = max(2020, min(2040, $viewYear));
$viewMonth = max(1, min(12, $viewMonth));

/* ─────────────────────────────────────────────────────────────
   2. ASTRONOMICAL NEW MOON CALCULATION (Jean Meeus Ch.49)
   ───────────────────────────────────────────────────────────── */

/**
 * แปลง Gregorian → Julian Day Number (JDN)
 */
function lanna_gregorianToJD($y, $m, $d)
{
    if ($m <= 2) {
        $y--;
        $m += 12;
    }
    $A = (int) ($y / 100);
    $B = 2 - $A + (int) ($A / 4);
    return (int) (365.25 * ($y + 4716)) + (int) (30.6001 * ($m + 1)) + $d + $B - 1524.5;
}

/**
 * แปลง Julian Day Number → Gregorian [year, month, day]
 */
function lanna_jdToGregorian($jd)
{
    $z = (int) ($jd + 0.5);
    $f = ($jd + 0.5) - $z;
    if ($z < 2299161) {
        $a = $z;
    } else {
        $alpha = (int) (($z - 1867216.25) / 36524.25);
        $a = $z + 1 + $alpha - (int) ($alpha / 4);
    }
    $b = $a + 1524;
    $c = (int) (($b - 122.1) / 365.25);
    $dd = (int) (365.25 * $c);
    $e = (int) (($b - $dd) / 30.6001);
    $day = $b - $dd - (int) (30.6001 * $e);
    $month = ($e < 14) ? $e - 1 : $e - 13;
    $year = ($month > 2) ? $c - 4716 : $c - 4715;
    return [$year, $month, $day];
}

/**
 * คำนวณ Julian Day Number ของ New Moon ครั้งที่ k (Meeus Ch.49)
 */
function newMoonJD($k)
{
    $T = $k / 1236.85;
    $JDE = 2451550.09766
        + 29.530588861 * $k
        + 0.00015437 * $T * $T
        - 0.000000150 * $T * $T * $T
        + 0.00000000073 * $T * $T * $T * $T;

    $E = 1 - 0.002516 * $T - 0.0000074 * $T * $T;
    $M = deg2rad(2.5534 + 29.10535670 * $k - 0.0000014 * $T * $T);
    $Mp = deg2rad(201.5643 + 385.81693528 * $k + 0.0107582 * $T * $T + 0.00001238 * $T * $T * $T);
    $F = deg2rad(160.7108 + 390.67050284 * $k - 0.0016118 * $T * $T);
    $Om = deg2rad(124.7746 - 1.56375588 * $k + 0.0020672 * $T * $T);

    $corr = -0.40720 * sin($Mp)
        + 0.17241 * $E * sin($M)
        + 0.01608 * sin(2 * $Mp)
        + 0.01039 * sin(2 * $F)
        + 0.00739 * $E * sin($Mp - $M)
        - 0.00514 * $E * sin($Mp + $M)
        + 0.00208 * $E * $E * sin(2 * $M)
        - 0.00111 * sin($Mp - 2 * $F)
        - 0.00057 * sin($Mp + 2 * $F)
        + 0.00056 * $E * sin(2 * $Mp + $M)
        - 0.00042 * sin(3 * $Mp)
        + 0.00042 * $E * sin($M + 2 * $F)
        + 0.00038 * $E * sin($M - 2 * $F)
        - 0.00024 * $E * sin(2 * $Mp - $M)
        - 0.00017 * sin($Om)
        - 0.00007 * sin($Mp + 2 * $M)
        + 0.00004 * sin(2 * $Mp - 2 * $F)
        + 0.00004 * sin(3 * $M)
        + 0.00003 * sin($Mp + $M - 2 * $F)
        + 0.00003 * sin(2 * $Mp + 2 * $F)
        - 0.00003 * sin($Mp + $M + 2 * $F)
        + 0.00003 * sin($Mp - $M + 2 * $F)
        - 0.00002 * sin($Mp - $M - 2 * $F)
        - 0.00002 * sin(3 * $Mp + $M)
        + 0.00002 * sin(4 * $Mp);

    return $JDE + $corr;
}

/**
 * วันที่ (JDN เที่ยงวัน) ของวันขึ้น 1 ค่ำ ลำดับที่ k ตามเกณฑ์ดิถีเฉลี่ยแบบสุริยยาตร (703 ดิถี = 692 วัน)
 * จุดอ้างอิง k=322 คือเดือนที่เริ่ม 19 ม.ค. 2569 (ปรับค่าให้ตรงกับปฏิทินล้านนา ม.เชียงใหม่ ปี 2569)
 */
function lanna_meanNewMoonDay($k)
{
    return (int) floor(2461060.317 + ($k - 322) * (30.0 * 692.0 / 703.0));
}

/**
 * สร้างตารางวันขึ้น 1 ค่ำ (JDN) สำหรับช่วงปีที่กำหนด
 */
function buildNewMoonTable($yearStart, $yearEnd)
{
    $kApprox = ($yearStart - 2000) * 12.3685;
    $kStart = (int) ($kApprox - 14);
    $kEnd = (int) (($yearEnd - 2000) * 12.3685 + 14);
    $moons = [];
    for ($k = $kStart; $k <= $kEnd; $k++) {
        $jd = lanna_meanNewMoonDay($k);
        list($y, $m, $d) = lanna_jdToGregorian($jd);
        if ($y >= $yearStart - 1 && $y <= $yearEnd + 1) {
            $moons[] = ['k' => $k, 'jd' => $jd, 'y' => $y, 'm' => $m, 'd' => (int) $d];
        }
    }
    return $moons;
}

/**
 * หาเดือนไทย + วันที่จันทรคติ สำหรับ JD ที่กำหนด
 */
function getLunarDate($targetJD, $newMoons)
{
    $prevMoon = null;
    $nextMoon = null;
    foreach ($newMoons as $i => $moon) {
        if ($moon['jd'] <= $targetJD) {
            $prevMoon = $moon;
            $nextMoon = isset($newMoons[$i + 1]) ? $newMoons[$i + 1] : null;
        }
    }
    if (!$prevMoon) {
        return ['thaiMonth' => 0, 'lunarDay' => 0, 'waxing' => true, 'lunarDaySeq' => 0, 'moonIndex' => 0, 'isSecond8' => false, 'isLeapYear' => false];
    }

    $lunarDaySeq = (int) round($targetJD - $prevMoon['jd']) + 1; // 1-29/30
    $isLong = ($nextMoon ? ($nextMoon['jd'] - $prevMoon['jd']) : 30) >= 30;

    if ($lunarDaySeq <= 15) {
        $waxing = true;
        $lunarDay = $lunarDaySeq;
    } else {
        $waxing = false;
        $lunarDay = $lunarDaySeq - 15;
    }

    $monthInfo = computeThaiMonth($prevMoon);
    $thaiMonth = $monthInfo['thaiMonth'];

    return [
        'thaiMonth' => $thaiMonth,
        'lunarDay' => $lunarDay,
        'waxing' => $waxing,
        'lunarDaySeq' => $lunarDaySeq,
        'moonIndex' => $prevMoon['k'],
        'isLongMonth' => $isLong,
        'isSecond8' => $monthInfo['isSecond8'],
        'isLeapYear' => $monthInfo['isLeapYear'],
    ];
}

/**
 * คำนวณเดือนไทยจาก New Moon entry
 */
function computeThaiMonth($moon)
{
    $k = $moon['k'];

    $k1_map = [
        2560 => 209,
        2561 => 222,
        2562 => 234,
        2563 => 246,
        2564 => 259,
        2565 => 271,
        2566 => 283,
        2567 => 296,
        2568 => 308,
        2569 => 320,
        2570 => 333,
        2571 => 345,
        2572 => 358,
        2573 => 370,
        2574 => 382,
        2575 => 395,
        2576 => 407,
        2577 => 419,
        2578 => 432,
        2579 => 444,
        2580 => 457,
        2581 => 469,
        2582 => 481,
        2583 => 494,
        2584 => 506,
    ];

    $targetYear = null;
    foreach ($k1_map as $year => $k1) {
        if ($k >= $k1) {
            $targetYear = $year;
        }
    }

    if ($targetYear === null) {
        $k_ref = 322;
        $thaiMonth_ref = 3;
        $offset = $k - $k_ref;
        $thaiMonth = (($thaiMonth_ref - 1 + $offset) % 12 + 12) % 12 + 1;
        return [
            'thaiMonth' => $thaiMonth,
            'isLeapYear' => false,
            'isSecond8' => false
        ];
    }

    $leapYears = [2560, 2563, 2566, 2569, 2571, 2574, 2577, 2579, 2582];
    $isLeapYear = in_array($targetYear, $leapYears);
    $monthOffset = $k - $k1_map[$targetYear];

    if ($isLeapYear) {
        if ($monthOffset <= 7) {
            $thaiMonth = $monthOffset + 1;
            $isSecond8 = false;
        } elseif ($monthOffset == 8) {
            $thaiMonth = 8;
            $isSecond8 = true;
        } else {
            $thaiMonth = $monthOffset;
            $isSecond8 = false;
        }
    } else {
        $thaiMonth = $monthOffset + 1;
        $isSecond8 = false;
    }

    return [
        'thaiMonth' => $thaiMonth,
        'isLeapYear' => $isLeapYear,
        'isSecond8' => $isSecond8
    ];
}

/* ─────────────────────────────────────────────────────────────
   3. LANNA 3-MONTH SYSTEM & CHULA SAKARAT
   ───────────────────────────────────────────────────────────── */

/**
 * เดือนไทย → เดือนปากเล้ม (Lanna Paklem - เชียงใหม่)
 * กฎ: เดือนปากเล้ม = เดือนไทย + 2
 */
function thaiToLannaMonth($thaiMonth)
{
    return (($thaiMonth - 1 + 2) % 12) + 1;
}

/**
 * เดือนไทย → เดือนโหรา (Lanna Hora - ไทลื้อ/ไทขืน/น่าน/ลำปางโบราณ)
 * กฎ: เดือนโหรา = เดือนไทย + 1 = เดือนปากเล้ม - 1
 */
function thaiToHoraMonth($thaiMonth)
{
    return (($thaiMonth - 1 + 1) % 12) + 1;
}

/**
 * ชื่อเดือนบาลี (ตามตารางใน lanna_calendar_msv_skill.md)
 */
const PALI_MONTH_NAMES = [
    1 => 'อัสสยุชมาส',  // เกี๋ยง ปากเล้ม (12 โหรา, 11 ไทย)
    2 => 'กัตติกมาส',   // ยี่ ปากเล้ม (1 เกี๋ยง โหรา, 12 ไทย)
    3 => 'มิคสิรมาส',   // 3 ปากเล้ม (2 ยี่ โหรา, 1 ไทย)
    4 => 'ปุสสมาส',    // 4 ปากเล้ม (3 โหรา, 2 ไทย)
    5 => 'มาฆมาส',     // 5 ปากเล้ม (4 โหรา, 3 ไทย)
    6 => 'ผัคคุณมาส',   // 6 ปากเล้ม (5 โหรา, 4 ไทย)
    7 => 'จิตตมาส',    // 7 ปากเล้ม (6 โหรา, 5 ไทย)
    8 => 'วิสาขมาส',   // 8 ปากเล้ม (7 โหรา, 6 ไทย)
    9 => 'เชฏฐมาส',    // 9 ปากเล้ม (8 โหรา, 7 ไทย)
    10 => 'อาสาฬหมาส',  // 10 ปากเล้ม (9 โหรา, 8 ไทย)
    11 => 'สาวนมาส',    // 11 ปากเล้ม (10 โหรา, 9 ไทย)
    12 => 'ภัททปทมาส',  // 12 ปากเล้ม (11 โหรา, 10 ไทย)
];

/**
 * ข้อมูลจุลศักราช (จ.ศ.) และชื่อปีนักษัตรล้านนา
 * จุลศักราชจะไม่เปลี่ยนวันที่ 1 ม.ค. แต่เปลี่ยนในวันพระญาวัน (16 เมษายน)
 */
function getLannaYearInfo($y, $m, $d)
{
    if ($m > 4 || ($m == 4 && $d >= 16)) {
        $cs = $y - 638;
        $isAfterSongkran = true;
    } else {
        $cs = $y - 639;
        $isAfterSongkran = false;
    }

    $stemIdx = (($cs + 4) % 10 + 10) % 10;
    $branchIdx = (($cs + 10) % 12 + 12) % 12;

    $stems = ['กาบ', 'ดับ', 'รวาย', 'เมือง', 'เปิก', 'กัด', 'กด', 'ร้วง', 'เต่า', 'ก่า'];
    $branches = ['ใจ้', 'เป้า', 'ยี', 'เหม้า', 'สี', 'ใส้', 'สะง้า', 'เม็ด', 'สัน', 'เร้า', 'เส็ด', 'ใค้'];
    $zodiacThai = ['ชวด', 'ฉลู', 'ขาล', 'เถาะ', 'มะโรง', 'มะเส็ง', 'มะเมีย', 'มะแม', 'วอก', 'ระกา', 'จอ', 'กุน'];
    $sakasok = ['สัมฤทธิศก', 'เอกศก', 'โทศก', 'ตรีศก', 'จัตวาศก', 'เบญจศก', 'ฉศก', 'สัปตศก', 'อัฐศก', 'นพศก'];

    $lannaYearName = 'ปลี' . $stems[$stemIdx] . $branches[$branchIdx];
    $thaiYearName = 'ปี' . $zodiacThai[$branchIdx] . ' ' . $sakasok[$cs % 10];

    return [
        'cs' => $cs,
        'lannaYearName' => $lannaYearName,
        'thaiYearName' => $thaiYearName,
        'fullTitle' => "จ.ศ. {$cs} {$lannaYearName} ({$thaiYearName})",
        'isAfterSongkran' => $isAfterSongkran
    ];
}

/* ─────────────────────────────────────────────────────────────
   4. LANNA ASTROLOGICAL RULES & DATA
   ───────────────────────────────────────────────────────────── */

/**
 * 4.1 วันเสียประจำเดือน (วันปรัสสทา) ตามหลักโบราณล้านนาแท้จริง (MD Section 4 & 16)
 * กฎ:
 *  - เดือน 1, 5, 9  => อาทิตย์ (0), จันทร์ (1)
 *  - เดือน 2, 6, 10 => อังคาร (2) วันเดียว
 *  - เดือน 3, 7, 11 => พฤหัสบดี (4), เสาร์ (6)
 *  - เดือน 4, 8, 12 => พุธ (3), ศุกร์ (5)
 */
const WAN_SIA = [
    1 => [0, 1], // เดือนเกี๋ยง (1): อาทิตย์, จันทร์
    2 => [2],    // เดือนยี่ (2): อังคาร วันเดียว
    3 => [4, 6], // เดือน 3: พฤหัสบดี, เสาร์
    4 => [3, 5], // เดือน 4: พุธ, ศุกร์
    5 => [0, 1], // เดือน 5: อาทิตย์, จันทร์
    6 => [2],    // เดือน 6: อังคาร วันเดียว
    7 => [4, 6], // เดือน 7: พฤหัสบดี, เสาร์
    8 => [3, 5], // เดือน 8: พุธ, ศุกร์
    9 => [0, 1], // เดือน 9: อาทิตย์, จันทร์
    10 => [2],    // เดือน 10: อังคาร วันเดียว
    11 => [4, 6], // เดือน 11: พฤหัสบดี, เสาร์
    12 => [3, 5], // เดือน 12: พุธ, ศุกร์
];

/**
 * 4.2 วันหนไท 60 วัน (แม่วัน 10 ตัว & ลูกวัน 12 ตัว) และวันผีกิน 10 ชนิด (MD Section 3 & 7)
 */
const TAI_STEMS = [
    0 => ['name' => 'กาบ', 'meaning' => 'รุ่งเรือง / สว่างไสว', 'ghost' => 'ฅน (คน)', 'ghost_rule' => 'ไม่ควรรับคนแปลกหน้าเข้าบ้าน ไม่ควรรับคนรับใช้ใหม่'],
    1 => ['name' => 'ดับ', 'meaning' => 'สงบ / ระงับ', 'ghost' => 'ไก่', 'ghost_rule' => 'ไม่ควรนำไก่เข้ามาเลี้ยง'],
    2 => ['name' => 'รวาย', 'meaning' => 'คลี่คลาย / ผ่อนคลาย', 'ghost' => 'เป็ด', 'ghost_rule' => 'ไม่ควรนำเป็ดเข้ามาเลี้ยง'],
    3 => ['name' => 'เมือง', 'meaning' => 'รุ่งเรือง / มั่นคง', 'ghost' => 'หมา', 'ghost_rule' => 'ไม่ควรนำสุนัขเข้ามาเลี้ยง'],
    4 => ['name' => 'เปิก', 'meaning' => 'สว่าง / สะอาด', 'ghost' => 'หมู', 'ghost_rule' => 'ไม่ควรนำสุกรเข้ามาเลี้ยง'],
    5 => ['name' => 'กัด', 'meaning' => 'เย็น / สงบเรียบร้อย', 'ghost' => 'วัว', 'ghost_rule' => 'ไม่ควรนำโคเข้ามาเลี้ยง'],
    6 => ['name' => 'กด', 'meaning' => 'หนักแน่น / ควบคุม', 'ghost' => 'ฅวาย (ควาย)', 'ghost_rule' => 'ไม่ควรนำกระบือเข้ามาเลี้ยง'],
    7 => ['name' => 'ร้วง', 'meaning' => 'รุ่งเรือง / ก้าวหน้า', 'ghost' => 'มล้า (ม้า)', 'ghost_rule' => 'ไม่ควรนำม้าเข้ามาเลี้ยง'],
    8 => ['name' => 'เต่า', 'meaning' => 'อายุยืน / มั่นคง', 'ghost' => 'ช้าง', 'ghost_rule' => 'ไม่ควรนำช้างเข้ามาเลี้ยง'],
    9 => ['name' => 'ก่า', 'meaning' => 'ปกป้อง / ค้ำจุน', 'ghost' => 'ผี', 'ghost_rule' => 'ไม่ควรตั้งศาลเจ้าที่ หอปู่ย่า หรือเซ่นไหว้ผี'],
];

const TAI_BRANCHES = [
    0 => ['name' => 'ใจ้', 'animal' => 'ปีชวด (หนู)'],
    1 => ['name' => 'เป้า', 'animal' => 'ปีฉลู (วัว)'],
    2 => ['name' => 'ยี', 'animal' => 'ปีขาล (เสือ)'],
    3 => ['name' => 'เหม้า', 'animal' => 'ปีเถาะ (กระต่าย)'],
    4 => ['name' => 'สี', 'animal' => 'ปีมะโรง (พญานาค)'],
    5 => ['name' => 'ใส้', 'animal' => 'ปีมะเส็ง (งูเล็ก)'],
    6 => ['name' => 'สะง้า', 'animal' => 'ปีมะเมีย (ม้า)'],
    7 => ['name' => 'เม็ด', 'animal' => 'ปีมะแม (แพะ)'],
    8 => ['name' => 'สัน', 'animal' => 'ปีวอก (ลิง)'],
    9 => ['name' => 'เร้า', 'animal' => 'ปีระกา (ไก่)'],
    10 => ['name' => 'เส็ด', 'animal' => 'ปีจอ (สุนัข)'],
    11 => ['name' => 'ใค้', 'animal' => 'ปีกุน (หมู)'],
];

function getLannaTaiDayInfo($jd)
{
    $j = (int) floor($jd + 0.5);
    $stemIdx = (($j - 1) % 10 + 10) % 10;
    $branchIdx = (($j - 11) % 12 + 12) % 12;

    $stem = TAI_STEMS[$stemIdx];
    $branch = TAI_BRANCHES[$branchIdx];
    $name = 'วัน' . $stem['name'] . $branch['name'];
    $meaning = 'แม่วัน: ' . $stem['name'] . ' (' . $stem['meaning'] . ') + ลูกวัน: ' . $branch['name'] . ' (' . $branch['animal'] . ')';

    return [
        'stemIdx' => $stemIdx,
        'branchIdx' => $branchIdx,
        'stemName' => $stem['name'],
        'branchName' => $branch['name'],
        'name' => $name,
        'meaning' => $meaning,
        'ghost' => $stem['ghost'],
        'ghostRule' => $stem['ghost_rule']
    ];
}

/**
 * 4.3 วันเก้ากอง 12 ลำดับ ตามคัมภีร์ทวยมื้อทันวันดี (MD Section 5)
 */
const KAO_KONG_DATA = [
    1 => ['name' => 'เก้ากอง', 'type' => 'good', 'desc' => 'ดีเรื่องโชคลาภ ข้าทาสเต็มเรือน เลี้ยงสัตว์รุ่งเรือง'],
    2 => ['name' => 'รองพืน', 'type' => 'neutral', 'desc' => 'ไม่ควรค้าขาย ล้อมรั้วสวนดี'],
    3 => ['name' => 'พืนดอก', 'type' => 'good', 'desc' => 'ดีมาก ข้าวของเต็มเรือน มีความสุข'],
    4 => ['name' => 'พืนดาย', 'type' => 'good', 'desc' => 'เลี้ยงสัตว์แพร่หลาย พ่อแม่ให้ทรัพย์'],
    5 => ['name' => 'สุพัก (สู่พัก)', 'type' => 'bad', 'desc' => 'ทำคุณกลายเป็นโทษ สร้างบ่อน้ำดี'],
    6 => ['name' => 'รับได้', 'type' => 'neutral', 'desc' => 'มีเงินทอง ค้าขายต่างเมืองดี ห้ามสร้างเรือน'],
    7 => ['name' => 'รับตาย', 'type' => 'bad', 'desc' => 'สัตว์เลี้ยงไม่เจริญ มีขโมย ย้ายถวายเคราะห์ดี'],
    8 => ['name' => 'ขว้ำได้', 'type' => 'bad', 'desc' => 'ระวังเชิงชู้ ทำความสะอาดเรือนดี ห้ามทำบันได'],
    9 => ['name' => 'ไสเจ้า', 'type' => 'good', 'desc' => 'มีคนช่วยเหลือ ผู้ใหญ่เมตตา รับสมบัติใหม่ดี'],
    10 => ['name' => 'ไสเสีย', 'type' => 'bad', 'desc' => 'ระวังลูกเมียบริวารเจ็บป่วย บวชภาวนาดี'],
    11 => ['name' => 'ท้ายพ้าว (ท้ายป้าว)', 'type' => 'neutral', 'desc' => 'เป็นข้าท้าวพระยาดี ค้าทางบกดี ห้ามค้าทางน้ำ'],
    12 => ['name' => 'ยีเพียง', 'type' => 'good', 'desc' => 'มีบริวารคู่เคียง ทำไร่นาดี มีทรัพย์สิน'],
];

function getWanKaoKong($horaMonth, $branchIdx)
{
    // B_start = (8 - M_hora) mod 12
    $bStart = ((7 - $horaMonth) % 12 + 12) % 12;
    $idx = (($branchIdx - $bStart + 12) % 12) + 1;
    return array_merge(['index' => $idx], KAO_KONG_DATA[$idx]);
}

/**
 * 4.4 วันฟ้าตีแฉ่ง (ฟ้าตี่แสง) (MD Section 6 & 16)
 * เกณฑ์: เศษ 0-8 เดินหน้าวันละ +5 mod 9
 * คำทำนาย:
 *  - 2, 4, 5, 6: ดีนัก (เป็นมงคลยิ่ง)
 *  - 3, 7: บ่ดี (ระวังไฟไหม้ อุบัติเหตุ อันตราย)
 *  - 0, 1, 8: บ่ดีอย่างยิ่ง (ห้ามกระทำมงคลเด็ดขาด)
 */
function getFaTeeSaeng($y, $m, $d, $ld)
{
    if ($ld['thaiMonth'] <= 0)
        return null;

    $CS = ($m > 4 || ($m == 4 && $d >= 16)) ? ($y - 638) : ($y - 639);
    $c_ref = $CS % 108;
    $lannaMonth = (($ld['thaiMonth'] - 1 + 2) % 12) + 1;
    $monthRule = ($lannaMonth >= 8) ? ($lannaMonth - 7) : ($lannaMonth + 5);
    $dithi = $ld['lunarDaySeq'];
    $sum = $c_ref + $monthRule + $dithi;
    $val = ($sum * 5) - 7;
    $remainder = ($val % 9 + 9) % 9;

    if (in_array($remainder, [2, 4, 5, 6])) {
        $quality = 'good';
        $qualityText = 'ดีนัก';
        $desc = 'เป็นมงคลยิ่ง สมปรารถนา มีสุขสมบูรณ์ด้วยทรัพย์ศฤงคาร (สมบูรณ์สูงสุดเมื่อลัคนาตกในราศีธาตุดินหรือธาตุน้ำ)';
    } elseif (in_array($remainder, [3, 7])) {
        $quality = 'bad';
        $qualityText = 'บ่ดี';
        $desc = 'ระวังไฟไหม้ อุบัติเหตุ อันตรายแก่ผู้ใหญ่ เสียทรัพย์สินเงินทอง';
    } else {
        $quality = 'worst';
        $qualityText = 'บ่ดีอย่างยิ่ง';
        $desc = 'แม้เป็นพระยาอินทราธิราชขึ้นทรงปราสาทก็จักฉิบหายวายวอด ห้ามกระทำมงคลเด็ดขาด';
    }

    return [
        'remainder' => $remainder,
        'quality' => $quality,
        'qualityText' => $qualityText,
        'desc' => $desc
    ];
}

/**
 * 4.5 วันขวัญมา (MD Section 8)
 * ข้างขึ้น: 1, 2, 4, 5, 6, 7, 8, 11, 12, 13, 15 ค่ำ
 * ข้างแรม: 1, 2, 3, 4, 5, 6, 7, 8 ค่ำ
 */
function isWanKwanMa($waxing, $lunarDay)
{
    if ($waxing) {
        return in_array($lunarDay, [1, 2, 4, 5, 6, 7, 8, 11, 12, 13, 15]);
    } else {
        return in_array($lunarDay, [1, 2, 3, 4, 5, 6, 7, 8]);
    }
}

/**
 * วันหัวเรียงหมอน (ดิถีเรียงหมอน) — ถอดจากปฏิทินล้านนา ม.เชียงใหม่ ปี 2569
 * ออก = ขึ้น (W), แรม = R ตามดิถีที่พิมพ์ในปฏิทิน ไม่ผูกกับวันในสัปดาห์
 */
const WAN_HUA_RIANG = ['W2', 'W7', 'W10', 'W11', 'W12', 'W13', 'R4', 'R7', 'R10', 'R13', 'R14'];

function checkHuaRiangMon($waxing, $lunarDay, $thaiMonth, $isSecond8, $paklemMonth)
{
    if (!in_array(($waxing ? 'W' : 'R') . $lunarDay, WAN_HUA_RIANG))
        return null;

    $isVassa = false;
    if ($thaiMonth == 8 && $isSecond8 && !$waxing) {
        $isVassa = true;
    } elseif ($thaiMonth == 9 || $thaiMonth == 10) {
        $isVassa = true;
    } elseif ($thaiMonth == 11 && $waxing) {
        $isVassa = true;
    }

    $isEvenMonth = ($paklemMonth % 2 == 0);

    return [
        'isHuaRiangMon' => true,
        'isVassa' => $isVassa,
        'isEvenMonth' => $isEvenMonth,
        'isIdeal' => (!$isVassa && $isEvenMonth),
        'note' => $isVassa ? 'ห้ามแต่งงานเข้าหอช่วงเข้าพรรษา' : (!$isEvenMonth ? 'เดือนคี่ (โบราณนิยมเดือนคู่)' : 'ดิถีมงคลหัวเรียงหมอนยอดเยี่ยม')
    ];
}

/**
 * 4.7 ดิถีทั้ง 5 (นันทา, ภัทรา, ไชยา, ลิตตา, ปุณณา) (MD Section 11)
 */
const DITHI_5 = [
    0 => ['name' => 'นันทาดิถี', 'days' => '1, 6, 11 ค่ำ', 'wd' => 5, 'desc' => 'ควรปลูกสร้างบ้านใหม่ ปลูกข้าวในนา ทำขวัญข้าว ตัดเย็บเสื้อผ้า ทำมุ้ง ดีนัก'],
    1 => ['name' => 'ภัททราดิถี', 'days' => '2, 7, 12 ค่ำ', 'wd' => 3, 'desc' => 'ควรแก่การเข้าหาผู้ใหญ่ เจรจาความขึ้นศาล ตั้งชื่อบุตรหลาน และกระทำการวิวาห์'],
    2 => ['name' => 'ไชยาดิถี', 'days' => '3, 8, 13 ค่ำ', 'wd' => 2, 'desc' => 'ควรสร้างเครื่องศาสตราวุธ ประกาศสงคราม และต่อสู้คดีความ'],
    3 => ['name' => 'ริทธาดิถี', 'days' => '4, 9, 14 ค่ำ', 'wd' => 6, 'desc' => 'เหมาะแก่การทำความสะอาดที่อยู่อาศัย ประกอบพิธีรดน้ำมนต์ ดำหัวเพื่อความเป็นสิริมงคล ทำเครื่องประดับ และสร้างโรงช้าง คอกม้า วัว ควาย'],
    4 => ['name' => 'ปุณณาดิถี', 'days' => '5, 10, 15 ค่ำ', 'wd' => 4, 'desc' => 'เหมาะแก่การเริ่มเรียนหนังสือ เรียนธรรมะ บรรพชา อุปสมบท ตั้งชื่อ ตั้งฉายา ขนานนามท้าวพญา ทำแก้วแหวนดีนัก'],
];

function getDithi5($lunarDay)
{
    $idx = ($lunarDay - 1) % 5;
    return DITHI_5[$idx];
}

/**
 * 4.8 ยามดี 8 ยาม (วัดเมืองลัง อ.เมือง จ.เชียงใหม่) และ ยามแพ้วัน (MD Section 12 & 13)
 */
const YAM_8_NAMES = [
    1 => ['time' => '06:01 – 07:30 น.', 'name' => 'ตูดเช้า'],
    2 => ['time' => '07:31 – 09:00 น.', 'name' => 'กลองงาย'],
    3 => ['time' => '09:01 – 10:30 น.', 'name' => 'แตรสู่เที่ยง'],
    4 => ['time' => '10:31 – 12:00 น.', 'name' => 'เที่ยง'],
    5 => ['time' => '12:01 – 13:30 น.', 'name' => 'ตูดช้าย'],
    6 => ['time' => '13:31 – 15:00 น.', 'name' => 'กลองแลง'],
    7 => ['time' => '15:01 – 16:30 น.', 'name' => 'แตรสู่ค่ำ'],
    8 => ['time' => '16:31 – 18:00 น.', 'name' => 'พาดลันค่ำ'],
];

const YAM_REMAINDER_MEANINGS = [
    1 => ['label' => 'มหาลาโภ', 'type' => 'good', 'desc' => 'มีลาภมาก'],
    3 => ['label' => 'ชยลาโภ', 'type' => 'good', 'desc' => 'มีลาภ ชัยชนะ'],
    5 => ['label' => 'มหาสุโข', 'type' => 'good', 'desc' => 'มีสุขมาก'],
    6 => ['label' => 'มหาลาโภ', 'type' => 'good', 'desc' => 'มีลาภมาก'],
    2 => ['label' => 'ทุกขปริโต', 'type' => 'bad', 'desc' => 'เป็นทุกข์'],
    4 => ['label' => 'ปราชโย', 'type' => 'bad', 'desc' => 'พ่ายแพ้ ถูกท่านฆ่า'],
    0 => ['label' => 'มรณัญจ', 'type' => 'bad', 'desc' => 'จักตายเที่ยงแท้'],
];

const YAM_PHAE_WAN = [
    0 => [
        4 => 'เจ้ามโหสถแพ้เกวัฏฏพราหมณ์',
        8 => 'อังคุลีมาลแพ้ศัตรู'
    ],
    1 => [
        2 => 'ช้างแพ้ราชสีห์'
    ],
    2 => [
        1 => 'พระเจ้าแพ้มาร'
    ],
    3 => [
        3 => 'นกไส้แพ้ช้างสาร, ลูกควายแพ้พ่อควาย'
    ],
    4 => [
        3 => 'นางอัสสมุขีได้พราหมณ์เป็นผัว',
        5 => 'ลูกกำพร้าได้เป็นพระยา',
        8 => 'พระยาอินทร์แพ้ไอศวรรย์'
    ],
    5 => [
        4 => 'พระยาวิเทหะได้อุทุมพรามาเป็นเทวี'
    ],
    6 => [
        5 => 'พระยากุสสราชได้นางปัพภาวดีเป็นเทวี'
    ]
];

function getYamMuangLangTable($weekday)
{
    $w = $weekday + 1; // 1=Sun..7=Sat
    $table = [];
    $phae = array_key_exists($weekday, YAM_PHAE_WAN) ? YAM_PHAE_WAN[$weekday] : [];
    for ($y = 1; $y <= 8; $y++) {
        $rem = (4 - $w + ($y - 1) + 70) % 7;
        $meaning = YAM_REMAINDER_MEANINGS[$rem];
        if ($w == 4 && $y == 8) {
            $meaning = ['label' => 'ชยลาโภ', 'type' => 'good', 'desc' => 'มีลาภ ชัยชนะ (ข้อยกเว้นพิเศษวันพุธ ยาม 8)'];
        }
        $yamPhaeDesc = isset($phae[$y]) ? $phae[$y] : null;
        $table[$y] = array_merge(YAM_8_NAMES[$y], $meaning, [
            'remainder' => $rem,
            'yamPhae' => $yamPhaeDesc
        ]);
    }
    return $table;
}

/**
 * 4.9 โฉลกวันไชยฤกษ์ผีหัวหลวง 30 ดิถี (MD Section 14)
 */
const CHALOKE_30_DITHI = [
    'wax_1' => ['name' => 'หม้อซ้อนหม้อ', 'type' => 'good', 'desc' => 'ดี มีกินมีใช้ สมบูรณ์พูนผล'],
    'wax_2' => ['name' => 'จุมปลวกป้อกองหลัว', 'type' => 'bad', 'desc' => 'บ่ดี เป็นอุปสรรค ขัดสนยากแค้น'],
    'wax_3' => ['name' => 'ก่ายขัวเข้าคุ้ม', 'type' => 'good', 'desc' => 'ดี ได้พึ่งพาผู้ใหญ่ เจริญก้าวหน้า'],
    'wax_4' => ['name' => 'ตีกลองอุ่มพระญา', 'type' => 'good', 'desc' => 'ดี มีชื่อเสียง เกียรติยศ'],
    'wax_5' => ['name' => 'ปลาเข้าส้อน', 'type' => 'good', 'desc' => 'ดี โชคลาภเข้ามาหา ได้ทรัพย์ง่าย'],
    'wax_6' => ['name' => 'ได้ผ้าผ่อนผืนลาย', 'type' => 'good', 'desc' => 'ดี ได้ของถูกใจ มีเครื่องนุ่งห่มบริบูรณ์'],
    'wax_7' => ['name' => 'บ่ตายก็ป่วยใหญ่', 'type' => 'bad', 'desc' => 'บ่ดี ระวังเจ็บป่วย อุบัติเหตุ'],
    'wax_8' => ['name' => 'ไถ่นงค์นางมาเฝ้า', 'type' => 'good', 'desc' => 'ดี ได้คู่ครอง บริวารซื่อสัตย์'],
    'wax_9' => ['name' => 'ข้าวล้นขื่อแวงหัก', 'type' => 'good', 'desc' => 'ดี ทรัพย์สินเงินทองล้นเหลือ'],
    'wax_10' => ['name' => 'ตักเข้าตักออก', 'type' => 'neutral', 'desc' => 'ปานกลาง มีจ่ายมีรับเสมอตัว'],
    'wax_11' => ['name' => 'เถ้าย้อมหงอกกินเมือง', 'type' => 'good', 'desc' => 'ดี อายุยืน มีอำนาจวาสนา'],
    'wax_12' => ['name' => 'ได้คำเหลืองเต็มไท่', 'type' => 'good', 'desc' => 'ดีมาก ได้ทองคำ ทรัพย์สินก้อนใหญ่'],
    'wax_13' => ['name' => 'ไถ่ม้าแก้วมาโรง', 'type' => 'good', 'desc' => 'ดี ได้พาหนะ ได้บริวารชั้นเลิศ'],
    'wax_14' => ['name' => 'ได้ธำมรงค์สุบสอบ', 'type' => 'good', 'desc' => 'ดี ได้แหวนทอง มงคลเกียรติยศ'],
    'wax_15' => ['name' => 'พระเจ้ายอดจิกฉัตร', 'type' => 'good', 'desc' => 'ดีเลิศ สูงสุด เป็นมงคลยิ่งใหญ่'],
    'wan_1' => ['name' => 'ช้างแก้วขึ้นสู่โรงคำ', 'type' => 'good', 'desc' => 'ดี ได้ยศถาบรรดาศักดิ์ รุ่งเรือง'],
    'wan_2' => ['name' => 'ฟังธรรมกลางป่าช้า', 'type' => 'bad', 'desc' => 'บ่ดี วังเวง เสียเปล่า ไร้ประโยชน์'],
    'wan_3' => ['name' => 'ซ่วยมือถ้าดากิน', 'type' => 'good', 'desc' => 'ดี สบาย มีคนปรนนิบัติเลี้ยงดู'],
    'wan_4' => ['name' => 'นอนปลายตีนตากแดด', 'type' => 'bad', 'desc' => 'บ่ดี ลำบาก ตรากตรำ เหน็ดเหนื่อย'],
    'wan_5' => ['name' => 'ผีแวดอุ้มพรองเอา', 'type' => 'bad', 'desc' => 'บ่ดี เสียของ ถูกลักขโมย เบียดเบียน'],
    'wan_6' => ['name' => 'ลงสะเพาไพค้า', 'type' => 'good', 'desc' => 'ดี เดินทางค้าขายมีกำไร มั่งคั่ง'],
    'wan_7' => ['name' => 'เคราะห์อยู่ถ้าดาชน', 'type' => 'bad', 'desc' => 'บ่ดี เคราะห์ร้ายรออยู่ เกิดวิวาท'],
    'wan_8' => ['name' => 'สาละวนบ่เมี้ยน', 'type' => 'bad', 'desc' => 'บ่ดี ทำสิ่งใดคั่งค้าง ไม่เสร็จสิ้น'],
    'wan_9' => ['name' => 'ถูกเสี้ยนพระราม', 'type' => 'bad', 'desc' => 'บ่ดี ถูกศัตรูทำร้าย เสียเลือดเนื้อ'],
    'wan_10' => ['name' => 'หาทางงามบ่ได้', 'type' => 'bad', 'desc' => 'บ่ดี มืดแปดด้าน ขัดข้องติดขัด'],
    'wan_11' => ['name' => 'ขี้ไร้กลายเปนดี', 'type' => 'good', 'desc' => 'ดี พลิกฟื้นจากยากจนเป็นมั่งมี'],
    'wan_12' => ['name' => 'บ่มีดีสักอยาด', 'type' => 'bad', 'desc' => 'บ่ดี ไม่มีดีสักอย่าง เลี่ยงมงคล'],
    'wan_13' => ['name' => 'ไชยะปราบชมพู', 'type' => 'good', 'desc' => 'ดีมาก มีชัยชนะ ปราบศัตรูราบคาบ'],
    'wan_14' => ['name' => 'ศัตรูปองกระทำร้าย', 'type' => 'bad', 'desc' => 'บ่ดี ระวังศัตรูปองร้าย หักหลัง'],
    'wan_15' => ['name' => 'วอดวายย้อนผีหัวหลวง', 'type' => 'bad', 'desc' => 'บ่ดี เสียหายย่อยยับ ผีหัวหลวงลง'],
];

function getChaloke30Dithi($waxing, $lunarDay)
{
    $key = ($waxing ? 'wax_' : 'wan_') . $lunarDay;
    return array_key_exists($key, CHALOKE_30_DITHI) ? CHALOKE_30_DITHI[$key] : ['name' => '-', 'type' => 'neutral', 'desc' => '-'];
}

/**
 * 4.10 วันราหูเกตุตก (MD Section 15)
 */
const RAHU_KETU_FALL = [
    0 => ['place' => 'ขุม (หลุม/บ่อ)', 'rule' => 'ห้ามขุดหลุม ขุดบ่อน้ำ ถมดิน'],
    1 => ['place' => 'หนทาง (ถนน/ทางเดิน)', 'rule' => 'ห้ามสร้างหรือซ่อมแซมถนน ทางเดิน สะพาน'],
    2 => ['place' => 'ไฟ (เตาไฟ/บริเวณหุงต้ม)', 'rule' => 'ห้ามตั้งเตา ก่อเตาไฟ หรือทำเกี่ยวกับเตา'],
    3 => ['place' => 'บ้าน (ตัวเรือน/เสาเรือน)', 'rule' => 'ห้ามยกเสาเรือน ปลูกเรือนใหม่ หรือซ่อมหลังคา'],
    4 => ['place' => 'ป่า (สวน/ป่าไม้)', 'rule' => 'ห้ามตัดไม้ใหญ่ ถางป่า ทำสวน'],
    5 => ['place' => 'ที่นอน (ห้องนอน/เตียงนอน)', 'rule' => 'ห้ามจัดห้องหอ ซ่อมเตียง ย้ายที่นอน'],
    6 => ['place' => 'นา (ทุ่งนา/พื้นที่กสิกรรม)', 'rule' => 'ห้ามแรกนา ดำนา หว่านกล้า'],
];

/**
 * 4.11 ฤกษ์ฟ้า 27 ตัว 9 หมวด และ โยคทั้ง 7 (MD Section 10)
 */
const NAKSHATRA_NAMES = [
    1 => ['name' => 'อัศวินี (ม้าหางหอน)', 'ruling' => 'ดาวเกตุ'],
    2 => ['name' => 'ภรณี (แม่ไก่)', 'ruling' => 'ดาวศุกร์'],
    3 => ['name' => 'กฤตติกา (ดาววี/ลูกไก่)', 'ruling' => 'ดาวอาทิตย์'],
    4 => ['name' => 'โรหิณี (จมูกม้า)', 'ruling' => 'ดาวจันทร์'],
    5 => ['name' => 'มฤคศิระ (หัวเนื้อ)', 'ruling' => 'ดาวอังคาร'],
    6 => ['name' => 'อารทรา (ฉัตร)', 'ruling' => 'ดาวราหู'],
    7 => ['name' => 'ปุนัพสุ (ตาเรือเรือน)', 'ruling' => 'ดาวพฤหัส'],
    8 => ['name' => 'ปุษยะ (สมอสำเภา)', 'ruling' => 'ดาวเสาร์'],
    9 => ['name' => 'อาศเลษา (แขนสั้น)', 'ruling' => 'ดาวพุธ'],
    10 => ['name' => 'มฆะ (วานร/โคมูตร)', 'ruling' => 'ดาวเกตุ'],
    11 => ['name' => 'บุรพผลคุนี (เพดานหน้า)', 'ruling' => 'ดาวศุกร์'],
    12 => ['name' => 'อุตรผลคุนี (เพดานหลัง)', 'ruling' => 'ดาวอาทิตย์'],
    13 => ['name' => 'หัสตะ (หัตถ์/ช้างสาร)', 'ruling' => 'ดาวจันทร์'],
    14 => ['name' => 'จิตระ (ตาจระเข้)', 'ruling' => 'ดาวอังคาร'],
    15 => ['name' => 'สวาตี (กระบือ)', 'ruling' => 'ดาวราหู'],
    16 => ['name' => 'วิศาขา (เขากวาง)', 'ruling' => 'ดาวพฤหัส'],
    17 => ['name' => 'อนุราธะ (หน้าช้าง)', 'ruling' => 'ดาวเสาร์'],
    18 => ['name' => 'เชษฐา (งาช้าง)', 'ruling' => 'ดาวพุธ'],
    19 => ['name' => 'มูละ (ช้างตกมัน)', 'ruling' => 'ดาวเกตุ'],
    20 => ['name' => 'ปุรพษาฒ (เสือ)', 'ruling' => 'ดาวศุกร์'],
    21 => ['name' => 'อุตราษาฒ (สิงห์)', 'ruling' => 'ดาวอาทิตย์'],
    22 => ['name' => 'ศรวณะ (หาบน้ำ)', 'ruling' => 'ดาวจันทร์'],
    23 => ['name' => 'ธนิษฐา (กา)', 'ruling' => 'ดาวอังคาร'],
    24 => ['name' => 'ศตภิษัช (มังกร)', 'ruling' => 'ดาวราหู'],
    25 => ['name' => 'ปุรพภัทรบท (ราชสีห์)', 'ruling' => 'ดาวพฤหัส'],
    26 => ['name' => 'อุตรภัทรบท (เพดาน)', 'ruling' => 'ดาวเสาร์'],
    27 => ['name' => 'เรวดี (ปลาตะเพียน)', 'ruling' => 'ดาวพุธ'],
];

const NAKSHATRA_CATEGORIES = [
    1 => ['name' => 'ทลิทโทฤกษ์', 'desc' => 'ดีทวงหนี้ ห่อหมากถามสาว ค้าขายรายย่อย ขอความเมตตา'],
    2 => ['name' => 'มหัทธโนฤกษ์', 'desc' => 'ดีแต่งงาน ขึ้นบ้านใหม่ เปิดร้านค้า ตั้งชื่อร้าน ลงทุน'],
    3 => ['name' => 'โจโรฤกษ์', 'desc' => 'ดีปราบศัตรู เดินป่า ล่าสัตว์ ค้าขายทางไกลด้วยม้า/วัวต่าง'],
    4 => ['name' => 'ภูมิปาโลฤกษ์', 'desc' => 'ดียกเรือน ปลูกบ้าน สร้างเมือง ส้อมเจ้าที่ ทำกสิกรรม'],
    5 => ['name' => 'เทศาตรีฤกษ์', 'desc' => 'ดีเปิดสถานบันเทิง ท่องเที่ยว การละเล่น ขนส่งสัญจร'],
    6 => ['name' => 'เทวีฤกษ์', 'desc' => 'ดีกิจการของสตรี ความงาม เสื้อผ้า แพรพรรณ ขอความรัก'],
    7 => ['name' => 'เพชฌฆาตฤกษ์', 'desc' => 'ดีตีมีดดาบ ศาสตราวุธ ทำเครื่องรางของขลัง ข่ามคง'],
    8 => ['name' => 'ราชาฤกษ์', 'desc' => 'ดีการมงคลใหญ่ ราชาภิเษก รับตำแหน่ง ขึ้นบ้านใหม่ เจรจาผู้ใหญ่'],
    9 => ['name' => 'สมโณฤกษ์', 'desc' => 'ดีสร้างโบสถ์ วิหาร ศาลา บวชเรียน พุทธาภิเษก สมโภชพระ'],
];

const YOGA_7_NAMES = [
    0 => ['name' => 'มัจจุโยค', 'type' => 'bad', 'desc' => 'เจ็บไข้ ได้ทุกข์ มรณะ (บ่ดี)'],
    1 => ['name' => 'อมตโยค', 'type' => 'good', 'desc' => 'ยืนยง มั่นคง ไม่เสื่อมคลาย (ดีมาก)'],
    2 => ['name' => 'อุปปาตโยค', 'type' => 'bad', 'desc' => 'เกิดเหตุร้าย อุบัติเหตุ เภทภัย (บ่ดี)'],
    3 => ['name' => 'สิทธิโยค', 'type' => 'good', 'desc' => 'สำเร็จ สมปรารถนา ราบรื่น (ดี)'],
    4 => ['name' => 'กาลกิณีโยค', 'type' => 'bad', 'desc' => 'อัปมงคล เสนียดจัญไร (บ่ดี)'],
    5 => ['name' => 'สาธุโยค', 'type' => 'good', 'desc' => 'เรียบร้อย มงคล เจริญสุข (ดี)'],
    6 => ['name' => 'อุตตมโยค', 'type' => 'good', 'desc' => 'สูงสุด ประเสริฐ ยอดเยี่ยม (ดีมาก)'],
];

function getMoonNakshatra($jd, $weekday)
{
    $d = $jd - 2451545.0;
    $L = fmod(218.3164477 + 13.17639648934 * $d, 360.0);
    $D = fmod(297.8501921 + 12.19074912002 * $d, 360.0);
    $M = fmod(357.5291092 + 0.98560028096 * $d, 360.0);
    $Mm = fmod(134.9633964 + 13.06499295099 * $d, 360.0);
    $F = fmod(93.2720950 + 13.22935026122 * $d, 360.0);

    $rD = deg2rad($D);
    $rM = deg2rad($M);
    $rMm = deg2rad($Mm);
    $rF = deg2rad($F);

    $dLambda = 6.288774 * sin($rMm)
        + 1.274027 * sin(2 * $rD - $rMm)
        + 0.658309 * sin(2 * $rD)
        + 0.213618 * sin(2 * $rMm)
        - 0.185116 * sin($rM)
        - 0.114332 * sin(2 * $rF)
        + 0.058793 * sin(2 * $rD - 2 * $rMm)
        + 0.057066 * sin(2 * $rD - $rM - $rMm)
        + 0.053322 * sin(2 * $rD + $rMm)
        + 0.046100 * sin(2 * $rD - $rM);

    $eclipticLong = fmod($L + $dLambda + 3600.0, 360.0);
    $T = $d / 36525.0;
    $ayanamsha = 23.8583 + 1.396 * $T;
    $siderealLong = fmod($eclipticLong - $ayanamsha + 360.0, 360.0);

    $nakIdx = (int) floor($siderealLong / (360.0 / 27.0)) + 1;
    if ($nakIdx < 1)
        $nakIdx = 1;
    if ($nakIdx > 27)
        $nakIdx = 27;

    $catIdx = (($nakIdx - 1) % 9) + 1;
    $w = $weekday + 1; // 1=Sun..7=Sat
    $yogaIdx = ($w + $nakIdx - 1) % 7;

    return [
        'nakshatraIndex' => $nakIdx,
        'nakshatraName' => NAKSHATRA_NAMES[$nakIdx]['name'],
        'ruling' => NAKSHATRA_NAMES[$nakIdx]['ruling'],
        'categoryIndex' => $catIdx,
        'categoryName' => NAKSHATRA_CATEGORIES[$catIdx]['name'],
        'categoryDesc' => NAKSHATRA_CATEGORIES[$catIdx]['desc'],
        'yogaIndex' => $yogaIdx,
        'yogaName' => YOGA_7_NAMES[$yogaIdx]['name'],
        'yogaType' => YOGA_7_NAMES[$yogaIdx]['type'],
        'yogaDesc' => YOGA_7_NAMES[$yogaIdx]['desc']
    ];
}

/**
 * 4.12 วันฟู วันจม
 */
function isWanFoo($lunarDay, $waxing)
{
    if ($waxing) {
        return in_array($lunarDay, [1, 2, 3, 4, 5, 7, 10, 12, 13, 15]);
    } else {
        return in_array($lunarDay, [1, 2, 3, 6, 7, 8, 13]);
    }
}

/**
 * 4.13 วันโชค 5 ชนิด และวันมัจจุ/ไหม้ — ถอดจากปฏิทินล้านนา ม.เชียงใหม่ ปี 2569
 * ค่าในตารางคือดิถี (1-15 ทั้งข้างขึ้นและข้างแรม) ตามลำดับวันอาทิตย์..เสาร์ (0 = ไม่พบในข้อมูลอ้างอิง)
 * วันโชค/วันหัวเรียงหมอน/ดิถีทั้ง 5 จะไม่แสดงเมื่อตรงกับวันเสีย มัจจุ วอดวาย หรือไหม้
 */
const WAN_CHOKE = [
    'chaiya' => [8, 3, 11, 7, 4, 1, 11],
    'racha' => [6, 3, 9, 6, 10, 1, 5],
    'sitthi' => [11, 5, 0, 10, 9, 11, 4],
    'mahasitthi' => [14, 12, 13, 4, 0, 10, 15],
    'amrita' => [8, 3, 9, 2, 4, 1, 5],
];
const WAN_MAI = [1, 4, 6, 9, 5, 3, 7];

/**
 * ตรวจสอบ วันพระ (Wan Phra)
 */
function isWanPhra($lunarDay, $waxing, $isLongMonth)
{
    if ($waxing)
        return in_array($lunarDay, [8, 15]);
    return in_array($lunarDay, [8, $isLongMonth ? 15 : 14]);
}

/**
 * 4.14 ฟังก์ชันคำนวณป้ายสัญลักษณ์และคะแนนความมงคลของวัน
 * ปรับน้ำหนักคะแนนตามลำดับครูบาเตชะ วัดป่าแดด เมืองแจ่ม:
 * โยค > ฤกษ์ > วันเม็ง > วันไท > เดือน
 */
function getDayLabel($ld, $weekday, $y = null, $m = null, $d = null, $jd = null)
{
    $paklemMonth = thaiToLannaMonth($ld['thaiMonth']);
    $horaMonth = thaiToHoraMonth($ld['thaiMonth']);
    $day = $ld['lunarDay'];
    $wx = $ld['waxing'];

    $labels = [];

    // 1. วันพระ
    $isPhra = isWanPhra($day, $wx, isset($ld['isLongMonth']) ? $ld['isLongMonth'] : true);
    if ($isPhra) {
        $moonHtml = '';
        if ($wx) {
            $moonHtml = ($day == 15) ? '<span class="moon-icon full-gold">🌕</span>' : '<span class="moon-icon half-gold">🌓</span>';
        } else {
            $moonHtml = ($day == 8) ? '<span class="moon-icon half-gold">🌗</span>' : '<span class="moon-icon dark-gray">🌑</span>';
        }
        $labels[] = ['text' => $moonHtml . 'วันพระ', 'class' => 'tag-wanphra', 'title' => 'วันพระทางพุทธศาสนา'];
    }

    // 2. ปีกาลโยค
    $isAthipadi = ($weekday === 4);
    $isThongchai = ($weekday === 6);
    if ($isAthipadi) {
        $labels[] = ['text' => 'วันอธิบดี', 'class' => 'tag-athipadi', 'title' => 'วันอธิบดีประจำปีกาลโยค (พฤหัสบดี) ให้ความเจริญ บารมี'];
    }
    if ($isThongchai) {
        $labels[] = ['text' => 'วันทองชัย', 'class' => 'tag-thongchai', 'title' => 'วันทองชัยประจำปีกาลโยค (เสาร์) ให้ชัยชนะ โชคลาภ'];
    }

    // 3. วันเสียประจำเดือน (เดือนปากเล้ม) + วันมัจจุ / วอดวาย / ไหม้
    $isSiaPaklem = in_array($weekday, array_key_exists($paklemMonth, WAN_SIA) ? WAN_SIA[$paklemMonth] : []);
    $isSiaHora = in_array($weekday, array_key_exists($horaMonth, WAN_SIA) ? WAN_SIA[$horaMonth] : []);
    if ($m == 4 && $d == 16)
        $isSiaPaklem = false; // วันพญาวัน ปฏิทินไม่ถือเป็นวันเสีย
    $isMatju = ($day == 12 - $weekday);
    $isMai = ($day == WAN_MAI[$weekday]);
    $isWodwai = ($day == 7 + (int) floor((($paklemMonth + 5) % 12) / 3));
    $isBadDay = $isSiaPaklem || $isMatju || $isMai || $isWodwai;

    if ($isSiaPaklem) {
        $labels[] = ['text' => 'วันเสีย', 'class' => 'tag-wansia-paklem', 'title' => 'วันเสียประจำเดือน ควรงดเว้นการจัดงานมงคลทุกชนิด'];
    }
    if ($isMatju) {
        $labels[] = ['text' => 'วันมัจจุ', 'class' => 'tag-matju', 'title' => 'วันมัจจุ เป็นวันแห่งความตาย ไม่เหมาะกับงานมงคลใดๆ'];
    }
    if ($isWodwai) {
        $labels[] = ['text' => 'วันวอดวาย', 'class' => 'tag-wodwai', 'title' => 'วันวอดวาย เป็นวันแห่งความหายนะ ไม่เหมาะกับงานมงคลใดๆ'];
    }
    if ($isMai) {
        $labels[] = ['text' => 'วันไหม้', 'class' => 'tag-mai', 'title' => 'วันไหม้ เป็นวันแห่งความหายนะ ไม่เหมาะกับงานมงคลใดๆ'];
    }

    // 4. วันโชค 5 ชนิด (ไม่แสดงในวันเสีย/มัจจุ/วอดวาย/ไหม้) + วันฟู/วันจม
    $chokeInfo = [
        'chaiya' => ['ไชยโชค', 'tag-chaiya'],
        'racha' => ['ราชาโชค', 'tag-racha'],
        'sitthi' => ['สิทธิโชค', 'tag-sitthi'],
        'mahasitthi' => ['มหาสิทธิโชค', 'tag-mahasitthi'],
        'amrita' => ['อมริสสโชค', 'tag-amrita'],
    ];
    $isAmrita = $isChaiya = $isSitthi = false;
    if (!$isBadDay) {
        foreach (WAN_CHOKE as $chokeKey => $chokeTable) {
            if ($chokeTable[$weekday] != $day)
                continue;
            $labels[] = ['text' => $chokeInfo[$chokeKey][0], 'class' => $chokeInfo[$chokeKey][1], 'title' => 'วัน' . $chokeInfo[$chokeKey][0] . ' เป็นวันดี เหมาะสำหรับการมงคล ซื้อบ้าน ซื้อรถ'];
            if ($chokeKey === 'amrita')
                $isAmrita = true;
            if ($chokeKey === 'chaiya' || $chokeKey === 'racha')
                $isChaiya = true;
            if ($chokeKey === 'sitthi' || $chokeKey === 'mahasitthi')
                $isSitthi = true;
        }
    }
    $isFoo = isWanFoo($day, $wx);

    if ($isFoo) {
        $labels[] = ['text' => 'วันฟู', 'class' => 'tag-foo', 'title' => 'วันฟู — วันมงคลตามจันทรคติ กิจการรุ่งเรือง'];
    } else {
        $labels[] = ['text' => 'วันจม', 'class' => 'tag-jom', 'title' => 'วันจม — ควรระมัดระวัง ไม่ควรเริ่มงานใหญ่'];
    }

    // 5. ฟ้าตีแฉ่ง (ฟ้าตี่แสง)
    $fts = null;
    if ($y !== null && $m !== null && $d !== null) {
        $fts = getFaTeeSaeng($y, $m, $d, $ld);
        if ($fts !== null) {
            $rem = $fts['remainder'];
            $thaiNums = ['๐', '๑', '๒', '๓', '๔', '๕', '๖', '๗', '๘'];
            $remThai = isset($thaiNums[$rem]) ? $thaiNums[$rem] : $rem;
            if ($fts['quality'] === 'good') {
                $labels[] = ['text' => "ฟ้าตีแฉ่ง {$remThai} (ดีนัก)", 'class' => 'tag-fts-good', 'title' => "ฟ้าตีแฉ่ง เศษ {$remThai}: " . $fts['desc']];
            } elseif ($fts['quality'] === 'bad') {
                $labels[] = ['text' => "ฟ้าตีแฉ่ง {$remThai} (บ่ดี)", 'class' => 'tag-fts-bad', 'title' => "ฟ้าตีแฉ่ง เศษ {$remThai}: " . $fts['desc']];
            } else {
                $labels[] = ['text' => "ฟ้าตีแฉ่ง {$remThai} (ห้ามมงคล)", 'class' => 'tag-fts-worst', 'title' => "ฟ้าตีแฉ่ง เศษ {$remThai}: " . $fts['desc']];
            }
        }
    }

    // 6. วันหนไท 60 วัน & วันผีกิน
    $taiDay = null;
    if ($jd !== null) {
        $taiDay = getLannaTaiDayInfo($jd);
        $labels[] = [
            'text' => $taiDay['name'],
            'class' => 'tag-taiday',
            'title' => $taiDay['meaning']
        ];
        $labels[] = [
            'text' => 'ผีกิน' . $taiDay['ghost'],
            'class' => 'tag-pheekin',
            'title' => 'วันผีกิน: ผีกิน' . $taiDay['ghost'] . ' — ' . $taiDay['ghostRule']
        ];
    }

    // 7. วันเก้ากอง
    $kaoKong = null;
    if ($taiDay !== null) {
        $kaoKong = getWanKaoKong($horaMonth, $taiDay['branchIdx']);
        $kkClass = ($kaoKong['type'] === 'good') ? 'tag-kaokong-good' : (($kaoKong['type'] === 'bad') ? 'tag-kaokong-bad' : 'tag-kaokong-neutral');
        $labels[] = [
            'text' => 'เก้ากอง: ' . $kaoKong['name'],
            'class' => $kkClass,
            'title' => 'วันเก้ากอง ลำดับที่ ' . $kaoKong['index'] . ' (' . $kaoKong['name'] . '): ' . $kaoKong['desc']
        ];
    }

    // 8. วันขวัญมา
    $isKwanMa = isWanKwanMa($wx, $day);
    if ($isKwanMa) {
        $labels[] = [
            'text' => 'ขวัญมา',
            'class' => 'tag-kwanma',
            'title' => 'วันขวัญมา — ขวัญอยู่กับเนื้อกับตัว เป็นมงคลสำหรับพิธีสู่ขวัญ (ฮ้องขวัญ) บายศรี ผูกข้อมือ'
        ];
    }

    // 9. วันหัวเรียงหมอน
    $huaRiangMon = checkHuaRiangMon($wx, $day, $ld['thaiMonth'], isset($ld['isSecond8']) ? $ld['isSecond8'] : false, $paklemMonth);
    if ($isBadDay)
        $huaRiangMon = null;
    if ($huaRiangMon !== null) {
        $labels[] = [
            'text' => 'หัวเรียงหมอน ↑↑',
            'class' => 'tag-huariangmon',
            'title' => 'วันหัวเรียงหมอน (ฤกษ์แต่งงานเข้าห้องหอ): ' . $huaRiangMon['note']
        ];
    }

    // 10. ฤกษ์ฟ้า 27 ตัว และ โยคทั้ง 7
    $nakshatra = null;
    if ($jd !== null) {
        $nakshatra = getMoonNakshatra($jd, $weekday);
    }

    // 11. ดิถีทั้ง 5 & โฉลกวันไชยฤกษ์ผีหัวหลวง & ราหูเกตุตก & ยามเมืองลัง
    $dithi5 = getDithi5($day);
    $chaloke30 = getChaloke30Dithi($wx, $day);
    $rahuKetu = RAHU_KETU_FALL[$weekday];
    $yamTable = getYamMuangLangTable($weekday);

    if (!$isBadDay && $dithi5['wd'] === $weekday) {
        $labels[] = ['text' => $dithi5['name'], 'class' => 'tag-dithi5', 'title' => $dithi5['name'] . ' (' . $dithi5['days'] . '): ' . $dithi5['desc']];
    }

    // ─────────────────────────────────────────────────────────────
    // คำนวณคะแนนความมงคล (Auspiciousness Score 0-100%)
    // ตามลำดับครูบาเตชะ: โยค > ฤกษ์ > วันเม็ง > วันไท > เดือน
    // ─────────────────────────────────────────────────────────────
    $score = 50;

    // 1. โยค / โชค (น้ำหนักหลัก)
    if ($isAmrita)
        $score += 25;
    if ($isChaiya)
        $score += 15;
    if ($isSitthi)
        $score += 12;
    if ($isFoo)
        $score += 8;
    else
        $score -= 10;

    if ($nakshatra !== null) {
        if ($nakshatra['yogaType'] === 'good')
            $score += 10;
        else
            $score -= 10;

        // ฤกษ์ฟ้า
        if (in_array($nakshatra['categoryIndex'], [2, 4, 8, 9]))
            $score += 8;
        elseif (in_array($nakshatra['categoryIndex'], [3, 7]))
            $score -= 5;
    }

    // 2. วันเม็ง (วันเสียประจำเดือน)
    if ($isSiaPaklem)
        $score -= 25;
    if ($isMatju || $isWodwai || $isMai)
        $score -= 15;

    if ($isAthipadi)
        $score += 8;
    if ($isThongchai)
        $score += 8;

    // 3. ฟ้าตีแฉ่ง
    if ($fts !== null) {
        if ($fts['quality'] === 'good')
            $score += 12;
        elseif ($fts['quality'] === 'bad')
            $score -= 10;
        else
            $score -= 20;
    }

    // 4. วันไท / เก้ากอง / ขวัญมา / หัวเรียงหมอน / ผีหัวหลวง
    if ($kaoKong !== null) {
        if ($kaoKong['type'] === 'good')
            $score += 8;
        elseif ($kaoKong['type'] === 'bad')
            $score -= 8;
    }
    if ($isKwanMa)
        $score += 5;
    if ($huaRiangMon !== null && $huaRiangMon['isIdeal'])
        $score += 8;
    if ($chaloke30['type'] === 'good')
        $score += 4;
    elseif ($chaloke30['type'] === 'bad')
        $score -= 5;

    $score = max(0, min(100, $score));

    return [
        'labels' => $labels,
        'score' => $score,
        'isSiaPaklem' => $isSiaPaklem,
        'isSiaHora' => $isSiaHora,
        'specialDays' => [
            'phra' => $isPhra,
            'sia' => $isSiaPaklem,
            'matju' => $isMatju,
            'wodwai' => $isWodwai,
            'mai' => $isMai,
            'racha' => !$isBadDay && WAN_CHOKE['racha'][$weekday] == $day,
            'chaiya' => !$isBadDay && WAN_CHOKE['chaiya'][$weekday] == $day,
            'amrita' => !$isBadDay && WAN_CHOKE['amrita'][$weekday] == $day,
            'mahasitthi' => !$isBadDay && WAN_CHOKE['mahasitthi'][$weekday] == $day,
            'sitthi' => !$isBadDay && WAN_CHOKE['sitthi'][$weekday] == $day,
            'hua' => $huaRiangMon !== null,
            'nanta' => !$isBadDay && $dithi5['wd'] === $weekday && $dithi5['name'] === 'นันทาดิถี',
            'phattha' => !$isBadDay && $dithi5['wd'] === $weekday && $dithi5['name'] === 'ภัททราดิถี',
            'chaiyadithi' => !$isBadDay && $dithi5['wd'] === $weekday && $dithi5['name'] === 'ไชยาดิถี',
            'ritta' => !$isBadDay && $dithi5['wd'] === $weekday && $dithi5['name'] === 'ริทธาดิถี',
            'punna' => !$isBadDay && $dithi5['wd'] === $weekday && $dithi5['name'] === 'ปุณณาดิถี',
        ],
        'taiDay' => $taiDay,
        'kaoKong' => $kaoKong,
        'faTeeSaeng' => $fts,
        'isKwanMa' => $isKwanMa,
        'huaRiangMon' => $huaRiangMon,
        'dithi5' => $dithi5,
        'chaloke30' => $chaloke30,
        'rahuKetu' => $rahuKetu,
        'yamTable' => $yamTable,
        'nakshatra' => $nakshatra,
    ];
}

/* ─────────────────────────────────────────────────────────────
   5. THAI PUBLIC HOLIDAYS & LANNA FESTIVALS
   ───────────────────────────────────────────────────────────── */
const THAI_PUBLIC_HOLIDAYS = [
    '01-01' => 'วันขึ้นปีใหม่',
    '04-06' => 'วันจักรี',
    '04-13' => 'วันสงกรานต์',
    '04-14' => 'วันสังขานต์ล่อง',
    '04-15' => 'วันเน่า',
    '04-16' => 'วันพญาวัน',
    '04-17' => 'วันปากปีล้านนา',
    '05-01' => 'วันแรงงานแห่งชาติ',
    '05-05' => 'วันฉัตรมงคล',
    '06-03' => 'วันเฉลิมพระชนมพรรษาสมเด็จพระราชินี',
    '07-28' => 'วันเฉลิมพระชนมพรรษาในหลวง ร.10',
    '08-12' => 'วันแม่แห่งชาติ',
    '10-13' => 'วันนวมินทรมหาราช (ร.9)',
    '10-23' => 'วันปิยมหาราช',
    '12-05' => 'วันพ่อแห่งชาติ',
    '12-10' => 'วันรัฐธรรมนูญ',
    '12-31' => 'วันสิ้นปี',
];

const LUNAR_HOLIDAYS = [
    [10, true, 15, 'วันสิบสองเป็ง', true],
    [12, true, 15, 'วันลอยกระทง (ยี่เป็ง)', true],
    [3, true, 15, 'วันมาฆบูชา'],
    [6, true, 15, 'วันวิสาขบูชา'],
    [8, true, 15, 'วันอาสาฬหบูชา'],
    [8, false, 1, 'วันเข้าพรรษา'],
    [11, true, 15, 'วันออกพรรษา', true],
];

// วันสำคัญที่ไม่ใช่วันหยุดราชการ (สากลที่นิยมในไทย)
const THAI_SPECIAL_DAYS = [
    '02-14' => 'วันวาเลนไทน์',
    '12-25' => 'วันคริสต์มาส',
];

/**
 * ข้อมูลล้านนาของวันที่กำหนดในครั้งเดียว (ใช้ร่วมกับหน้าอื่น เช่น Dashboard)
 * ส่ง $newMoons ที่สร้างไว้แล้วมาเพื่อลดการคำนวณซ้ำเมื่อเรียกหลายวัน
 */
function getLannaDayData($y, $m, $d, $newMoons = null)
{
    if ($newMoons === null) {
        $newMoons = buildNewMoonTable($y - 1, $y + 1);
    }
    $weekday = (int) (new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $d), new DateTimeZone('Asia/Bangkok')))->format('w');
    $jd = lanna_gregorianToJD($y, $m, $d) + 0.5;
    $ld = getLunarDate($jd, $newMoons);
    if ($ld['thaiMonth'] <= 0) {
        return null;
    }
    $mmdd = sprintf('%02d-%02d', $m, $d);
    return [
        'ld' => $ld,
        'info' => getDayLabel($ld, $weekday, $y, $m, $d, $jd),
        'year' => getLannaYearInfo($y, $m, $d),
        'paklem' => thaiToLannaMonth($ld['thaiMonth']),
        'hora' => thaiToHoraMonth($ld['thaiMonth']),
        'holiday' => array_key_exists($mmdd, THAI_PUBLIC_HOLIDAYS) ? THAI_PUBLIC_HOLIDAYS[$mmdd] : null,
        'weekday' => $weekday,
    ];
}

// ใช้เป็นไลบรารีคำนวณจากหน้าอื่น (เช่น Dashboard) โดยไม่เรนเดอร์ปฏิทิน
if (defined('LANNA_CALENDAR_LIB_ONLY')) {
    return;
}

/* ─────────────────────────────────────────────────────────────
   6. BUILD CALENDAR DATA FOR REQUESTED MONTH
   ───────────────────────────────────────────────────────────── */
$newMoons = buildNewMoonTable($viewYear - 1, $viewYear + 1);
$firstOfMonth = new DateTimeImmutable("{$viewYear}-{$viewMonth}-01", new DateTimeZone('Asia/Bangkok'));
$daysInMonth = (int) $firstOfMonth->format('t');
$startWeekday = (int) $firstOfMonth->format('w'); // 0=Sun

$calDays = [];
for ($d = 1; $d <= $daysInMonth; $d++) {
    $date = new DateTimeImmutable("{$viewYear}-{$viewMonth}-{$d}", new DateTimeZone('Asia/Bangkok'));
    $jd = lanna_gregorianToJD($viewYear, $viewMonth, $d) + 0.5; // noon Bangkok
    $ld = getLunarDate($jd, $newMoons);
    $weekday = (int) $date->format('w');

    $labelInfo = ($ld['thaiMonth'] > 0)
        ? getDayLabel($ld, $weekday, $viewYear, $viewMonth, $d, $jd)
        : ['labels' => [], 'score' => 50, 'isSiaPaklem' => false, 'isSiaHora' => false];

    $mmdd = sprintf('%02d-%02d', $viewMonth, $d);
    $holiday = array_key_exists($mmdd, THAI_PUBLIC_HOLIDAYS) ? THAI_PUBLIC_HOLIDAYS[$mmdd] : null;
    $special = array_key_exists($mmdd, THAI_SPECIAL_DAYS) ? THAI_SPECIAL_DAYS[$mmdd] : null;
    // วันเด็กแห่งชาติ = วันเสาร์ที่ 2 ของเดือนมกราคม
    if ($viewMonth == 1 && $weekday == 6 && $d >= 8 && $d <= 14)
        $special = 'วันเด็กแห่งชาติ';

    if ($ld['thaiMonth'] > 0) {
        $isLeapYear = isset($ld['isLeapYear']) ? $ld['isLeapYear'] : false;
        $isSecond8 = isset($ld['isSecond8']) ? $ld['isSecond8'] : false;

        foreach (LUNAR_HOLIDAYS as $lh) {
            $hMonth = $lh[0];
            $hWaxing = $lh[1];
            $hDay = $lh[2];
            $hName = $lh[3];

            $match = false;
            if ($isLeapYear) {
                if ($hName === 'วันมาฆบูชา') {
                    $match = ($ld['thaiMonth'] == 4 && $ld['waxing'] == $hWaxing && $ld['lunarDay'] == $hDay);
                } elseif ($hName === 'วันวิสาขบูชา') {
                    $match = ($ld['thaiMonth'] == 7 && $ld['waxing'] == $hWaxing && $ld['lunarDay'] == $hDay);
                } elseif ($hName === 'วันอาสาฬหบูชา' || $hName === 'วันเข้าพรรษา') {
                    $match = ($ld['thaiMonth'] == 8 && $isSecond8 && $ld['waxing'] == $hWaxing && $ld['lunarDay'] == $hDay);
                } else {
                    $match = ($ld['thaiMonth'] == $hMonth && $ld['waxing'] == $hWaxing && $ld['lunarDay'] == $hDay);
                }
            } else {
                if ($hName === 'วันอาสาฬหบูชา' || $hName === 'วันเข้าพรรษา') {
                    $match = ($ld['thaiMonth'] == 8 && !$isSecond8 && $ld['waxing'] == $hWaxing && $ld['lunarDay'] == $hDay);
                } else {
                    $match = ($ld['thaiMonth'] == $hMonth && $ld['waxing'] == $hWaxing && $ld['lunarDay'] == $hDay);
                }
            }

            if ($match) {
                if (!empty($lh[4])) {
                    $special = $special ? $special . ' / ' . $hName : $hName;
                } else {
                    $holiday = $holiday ? $holiday . ' / ' . $hName : $hName;
                }
                break;
            }
        }
    }

    $paklemMonth = thaiToLannaMonth($ld['thaiMonth']);
    $horaMonth = thaiToHoraMonth($ld['thaiMonth']);
    $yearInfo = getLannaYearInfo($viewYear, $viewMonth, $d);

    $calDays[$d] = [
        'date' => $date,
        'jd' => $jd,
        'lunarData' => $ld,
        'paklemMonth' => $paklemMonth,
        'horaMonth' => $horaMonth,
        'yearInfo' => $yearInfo,
        'weekday' => $weekday,
        'labelInfo' => $labelInfo,
        'holiday' => $holiday,
        'special' => $special,
        'isToday' => ($d == (int) $today->format('d') && $viewMonth == (int) $today->format('n') && $viewYear == (int) $today->format('Y')),
    ];
}

// ข้อมูลอ้างอิงกลางเดือน (วันที่ 15)
$refDay = isset($calDays[15]) ? $calDays[15] : (isset($calDays[1]) ? $calDays[1] : null);
$mainPaklemMonth = $refDay ? $refDay['paklemMonth'] : 1;
$mainHoraMonth = $refDay ? $refDay['horaMonth'] : 12;
$mainThaiMonth = $refDay ? $refDay['lunarData']['thaiMonth'] : 1;
$mainYearInfo = $refDay ? $refDay['yearInfo'] : getLannaYearInfo($viewYear, $viewMonth, 15);
$mainPaliMonth = array_key_exists($mainPaklemMonth, PALI_MONTH_NAMES) ? PALI_MONTH_NAMES[$mainPaklemMonth] : '';

// Navigation months
$prevMonth = $viewMonth - 1;
$prevYear = $viewYear;
if ($prevMonth < 1) {
    $prevMonth = 12;
    $prevYear--;
}
$nextMonth = $viewMonth + 1;
$nextYear = $viewYear;
if ($nextMonth > 12) {
    $nextMonth = 1;
    $nextYear++;
}

$thaiMonthNames = [
    '',
    'มกราคม',
    'กุมภาพันธ์',
    'มีนาคม',
    'เมษายน',
    'พฤษภาคม',
    'มิถุนายน',
    'กรกฎาคม',
    'สิงหาคม',
    'กันยายน',
    'ตุลาคม',
    'พฤศจิกายน',
    'ธันวาคม'
];
$thaiDayNamesFull = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'];
$be = $viewYear + 543;

// วันเสียประจำเดือนของเดือนหลัก
$wanSiaPaklemDays = array_key_exists($mainPaklemMonth, WAN_SIA) ? WAN_SIA[$mainPaklemMonth] : [];
$wanSiaHoraDays = array_key_exists($mainHoraMonth, WAN_SIA) ? WAN_SIA[$mainHoraMonth] : [];
$wanSiaPaklemNames = array_map(function ($i) use ($thaiDayNamesFull) {
    return $thaiDayNamesFull[$i]; }, $wanSiaPaklemDays);
$wanSiaHoraNames = array_map(function ($i) use ($thaiDayNamesFull) {
    return $thaiDayNamesFull[$i]; }, $wanSiaHoraDays);
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ปฏิทินล้านนา <?= $thaiMonthNames[$viewMonth] ?> <?= $be ?> (ปากเล้ม <?= $mainPaklemMonth ?> / โหรา
        <?= $mainHoraMonth ?>) — <?= $mainYearInfo['lannaYearName'] ?></title>
    <style>
        :root {
            --bg: transparent;
            --bg-card: #ffffff;
            --bg-card2: #f8fafc;
            --border: #e2e8f0;
            --text: #1e293b;
            --text-muted: #64748b;
            --text-dim: #94a3b8;
            --accent-gold: #b8860b;
            --accent-green: #16a34a;
            --accent-red: #dc2626;
            --accent-blue: #2563eb;
            --accent-purple: #7e22ce;
            --accent-lanna: #9a3412;
            --today-bg: rgba(184, 134, 11, 0.12);
            --today-border: #b8860b;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.06);
            --radius: 12px;
            --radius-sm: 6px;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            font-size: 15px;
        }

        body {
            font-family: 'Sarabun', 'Noto Sans Thai', Tahoma, sans-serif;
            color: var(--text);
            background: #f8fafc;
            min-height: 100vh;
            line-height: 1.5;
        }

        .public-header {
            text-align: center;
            padding: 2rem 1rem 0;
        }

        .public-header h1 {
            color: #4b3b6b;
            font-size: 1.6rem;
        }

        .public-header p {
            margin-top: 0.4rem;
            color: var(--text-muted);
        }

        .fa-calendar-check-o::before { content: "▦"; }
        .fa-star::before { content: "★"; }
        .fa-moon-o::before { content: "☾"; }
        .fa-sun-o::before { content: "☀"; }
        .fa-balance-scale::before { content: "⚖"; }
        .fa-heart::before { content: "♥"; }
        .fa-clock-o::before { content: "◷"; }
        .fa-times-circle::before { content: "✕"; }

        .cal-nav {
            display: flex;
            gap: 0.5rem;
            align-items: center;
            justify-content: center;
            margin-top: 1.2rem;
        }

        .cal-nav a,
        .cal-nav span {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            text-decoration: none;
            font-size: 1.1rem;
            transition: all 0.2s;
        }

        .cal-nav a {
            background: var(--bg-card);
            border: 1px solid var(--border);
            color: var(--text);
        }

        .cal-nav a:hover {
            background: rgba(184, 134, 11, 0.15);
            border-color: var(--accent-gold);
            color: var(--accent-gold);
        }

        .cal-nav .nav-label {
            font-family: 'Prompt', 'Noto Serif Thai', serif;
            font-size: 1.05rem;
            font-weight: 600;
            color: var(--text);
            width: auto;
            padding: 0 1rem;
            border-radius: var(--radius-sm);
            background: var(--bg-card2);
            border: 1px solid var(--border);
        }

        .cal-nav .year-group {
            display: flex;
            gap: 0.3rem;
            margin-left: 0.5rem;
        }

        .cal-nav .year-group a {
            background: var(--bg-card);
            border: 1px solid var(--border);
            width: auto;
            border-radius: var(--radius-sm);
            padding: 0 0.6rem;
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        .cal-nav .year-group a:hover {
            background: rgba(184, 134, 11, 0.1);
            color: var(--accent-gold);
            border-color: var(--accent-gold);
        }

        .cal-grid-wrap {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        .cal-weekdays {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            background: rgba(184, 134, 11, 0.08);
            border-bottom: 1px solid var(--border);
        }

        .cal-weekdays div {
            text-align: center;
            padding: 0.7rem 0.3rem;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-muted);
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        .cal-weekdays div:first-child {
            color: var(--accent-red);
        }

        .cal-weekdays div:last-child {
            color: var(--accent-red);
        }

        .cal-days {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
        }

        .cal-cell {
            border-right: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
            padding: 0.5rem 0.55rem 0.55rem;
            min-height: 110px;
            position: relative;
        }

        .cal-cell:nth-child(7n) {
            border-right: none;
        }

        .cal-cell.is-today {
            background: var(--today-bg);
            border-color: var(--today-border);
            outline: 2px solid rgba(184, 134, 11, 0.5);
            outline-offset: -2px;
        }

        .cell-day {
            font-size: 1.1rem;
            font-weight: 600;
            line-height: 1;
            margin-bottom: 0.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }

        .cell-day .greg {
            color: var(--text);
        }

        .cell-day .greg.sun-sat {
            color: var(--accent-red);
        }

        .cell-day .today-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--accent-gold);
            display: inline-block;
        }

        .cell-lunar {
            font-size: 0.7rem;
            color: var(--text-muted);
            margin-bottom: 0.3rem;
            line-height: 1.3;
        }

        .cell-lunar .lanna-month {
            color: var(--accent-lanna);
            font-size: 0.65rem;
            font-weight: 500;
        }

        .lunar-day-wax {
            color: var(--accent-green);
            font-weight: 600;
        }

        .lunar-day-wan {
            color: var(--accent-blue);
            font-weight: 600;
        }

        .cell-tags {
            display: flex;
            flex-direction: column;
            gap: 0.18rem;
            margin-top: 0.2rem;
        }

        .tag {
            display: inline-block;
            padding: 0.08rem 0.35rem;
            border-radius: 3px;
            font-size: 0.62rem;
            font-weight: 600;
            line-height: 1.5;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .tag-wanphra {
            background: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .moon-icon {
            font-size: 0.95rem;
            line-height: 1;
            display: inline-block;
            vertical-align: -1px;
            margin-right: 4px;
        }

        .moon-icon.full-gold {
            filter: drop-shadow(0 0 2px #eab308);
        }

        .moon-icon.half-gold {
            filter: drop-shadow(0 0 1px #eab308);
        }

        .moon-icon.dark-gray {
            opacity: 0.55;
            filter: grayscale(100%);
        }

        .tag-dithi5 {
            background: #ecfeff;
            color: #0e7490;
            border: 1px solid #a5f3fc;
        }

        /* poster-style calendar */
        .poster {
            background: #fff;
            padding: 8px;
        }

        .poster .cal-weekdays {
            background: none;
            border: none;
            gap: 6px;
            margin-bottom: 6px;
        }

        .poster .cal-weekdays div {
            background: #7b5ea7;
            color: #fff;
            border-radius: 8px;
            padding: 0.5rem 0.2rem;
            text-transform: none;
        }

        .poster .cal-weekdays div:first-child {
            background: #e07b72;
            color: #fff;
        }

        .poster .cal-weekdays div:last-child {
            background: #e8a93a;
            color: #fff;
        }

        .poster .cal-days {
            gap: 6px;
        }

        .poster .cal-cell {
            border: none;
            border-radius: 8px;
            min-height: 125px;
            padding: 0.4rem 0.5rem;
        }

        .poster .pc-week {
            background: #ebe8f1;
        }

        .poster .pc-sun {
            background: #fbe0da;
        }

        .poster .pc-sat {
            background: #fdefd0;
        }

        .poster .pc-week:hover {
            background: #ddd7ea !important;
        }

        .poster .pc-sun:hover {
            background: #f8cdc4 !important;
        }

        .poster .pc-sat:hover {
            background: #fae3b3 !important;
        }

        .poster .cal-cell.empty {
            background: #f6f3f8;
        }

        .pc-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 4px;
            margin-bottom: 0.25rem;
        }

        .pc-titles {
            font-size: 0.68rem;
            font-weight: 600;
            line-height: 1.3;
        }

        .pc-red {
            color: #dc2626;
        }

        .pc-blue {
            color: #2563eb;
        }

        .has-tip {
            cursor: help;
            border-bottom: 1px dotted #9ca3af;
        }

        .calc-boxes {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 10px;
            margin-top: 14px;
        }

        .calc-box {
            background: #faf8fc;
            border: 1px solid #e5e0ee;
            border-radius: 8px;
            padding: 0.7rem 0.9rem;
            font-size: 0.8rem;
            line-height: 1.55;
        }

        .calc-box h4 {
            font-size: 0.88rem;
            margin-bottom: 0.25rem;
            color: #4b3b6b;
        }

        .calc-box a {
            color: #2563eb;
            font-size: 0.75rem;
        }

        .pc-special {
            color: #0f766e;
            font-weight: 600;
        }

        /* clean toolbar + summary */
        .nav-panel {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 12px 0 22px;
        }

        .nav-panel .cal-nav {
            display: grid;
            grid-template-columns: 44px minmax(0, auto) 44px;
            gap: 14px 12px;
            max-width: 100%;
            margin-top: 0;
        }

        .nav-panel .cal-nav>a {
            width: 44px;
            height: 44px;
            flex-shrink: 0;
            font-size: 1rem;
        }

        .nav-panel .cal-nav a:focus-visible {
            outline: 2px solid #7b5ea7;
            outline-offset: 3px;
        }

        .nav-panel .cal-nav .nav-label {
            width: auto;
            min-width: 250px;
            height: auto;
            min-height: 48px;
            gap: 6px;
            padding: 10px 20px;
            background: #fff;
            border: 1px solid #e5e0ee;
            color: #4b3b6b;
            font-size: 1.15rem;
            white-space: nowrap;
        }

        .nav-panel .cal-nav .nav-label small {
            font-size: 0.8rem;
            font-weight: 400;
            color: #94a3b8;
        }

        .nav-panel .cal-nav .year-group {
            grid-column: 1 / -1;
            justify-content: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-left: 0;
        }

        .nav-panel .cal-nav .year-group a {
            width: auto;
            min-width: 72px;
            height: 44px;
            padding: 0 16px;
            font-size: 0.9rem;
            white-space: nowrap;
        }

        .month-summary {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .month-summary .chip {
            background: #f4f1f8;
            color: #4b3b6b;
            border-radius: 999px;
            padding: 0.25rem 0.85rem;
            font-size: 0.8rem;
        }

        .month-summary .chip b {
            font-weight: 600;
            margin-right: 0.2rem;
        }

        .month-summary .chip.gold {
            background: #fdf3dc;
            color: #8b5a00;
        }

        .month-summary .chip.lanna {
            background: #fbe9e2;
            color: #9a3412;
        }

        .month-summary .chip.sia {
            background: #fde8e8;
            color: #b91c1c;
        }

        .month-summary .chip small {
            opacity: 0.75;
        }

        .poster {
            border: none;
            box-shadow: 0 4px 18px rgba(75, 59, 107, 0.08);
        }

        .legend-section {
            box-shadow: none;
        }

        @media (max-width: 640px) {
            .nav-panel .cal-nav {
                grid-template-columns: 44px minmax(0, 1fr) 44px;
                width: 100%;
                column-gap: 10px;
            }

            .nav-panel .cal-nav .nav-label {
                min-width: 0;
                flex-direction: column;
                gap: 2px;
                padding: 10px 12px;
                font-size: 1.05rem;
            }

            .nav-panel .cal-nav .year-group {
                gap: 8px;
            }

            .nav-panel .cal-nav .year-group a {
                min-width: 60px;
                padding: 0 10px;
            }
        }

        .pc-moon {
            font-size: 0.68rem;
            color: #b45309;
        }

        .pc-date {
            font-size: 1.2rem;
            font-weight: 500;
            line-height: 1;
            color: #4b3b6b;
        }

        .pc-date.red {
            color: #dc2626;
        }

        .pc-line {
            font-size: 0.66rem;
            color: #374151;
            line-height: 1.4;
        }

        .poster .tag-more {
            margin-top: 0.2rem;
        }

        .cal-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 10px;
            margin-top: 14px;
        }

        .cal-summary .sum-item {
            background: #f4f1f8;
            border-radius: 8px;
            padding: 0.6rem 0.8rem;
            font-size: 0.8rem;
        }

        .cal-summary .sum-days {
            font-weight: 600;
            color: #4b3b6b;
        }

        .cal-summary .sum-desc {
            font-weight: 600;
            margin-top: 2px;
        }

        @media (max-width: 640px) {
            .poster .pc-line {
                display: none;
            }

            .poster .cal-cell {
                min-height: 70px;
            }

            .pc-titles {
                font-size: 0.55rem;
            }
        }

        .tag-matju {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
            font-weight: 700;
        }

        .tag-more {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
            cursor: pointer;
            align-self: flex-start;
        }

        .cell-extra {
            display: none;
            flex-direction: column;
            gap: 0.18rem;
        }

        .cell-extra.open {
            display: flex;
        }

        .tag-taiday {
            background: #f3e8ff;
            color: #7e22ce;
            border: 1px solid #e9d5ff;
        }

        .tag-amrita {
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }

        .tag-chaiya {
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }

        .tag-sitthi {
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }

        .tag-foo {
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }

        .tag-jom {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }

        .tag-athipadi {
            background: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
        }

        .tag-thongchai {
            background: #fef9c3;
            color: #854d0e;
            border: 1px solid #fef08a;
        }

        .tag-holiday {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
            font-size: 0.58rem;
        }

        /* Wan Sia tags */
        .tag-wansia-both {
            background: #ffe4e6;
            color: #be123c;
            border: 1px solid #fda4af;
            font-weight: 700;
        }

        .tag-wansia-paklem {
            background: #fff1f2;
            color: #e11d48;
            border: 1px solid #fecdd3;
        }

        .tag-wansia-hora {
            background: #fae8ff;
            color: #a21caf;
            border: 1px solid #f5d0fe;
        }

        /* Fa Tee Saeng tags */
        .tag-fts-good {
            background: #f0fdf4;
            color: #15803d;
            border: 1px solid #86efac;
        }

        .tag-fts-bad {
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .tag-fts-worst {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
            font-weight: 700;
        }

        /* Kao Kong & Kwan Ma & Hua Riang Mon */
        .tag-kaokong-good {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }

        .tag-kaokong-neutral {
            background: #f8fafc;
            color: #475569;
            border: 1px solid #e2e8f0;
        }

        .tag-kaokong-bad {
            background: #fff1f2;
            color: #be123c;
            border: 1px solid #fecdd3;
        }

        .tag-pheekin {
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #cbd5e1;
        }

        .tag-kwanma {
            background: #f0fdfa;
            color: #0f766e;
            border: 1px solid #99f6e4;
            font-weight: 700;
        }

        .tag-huariangmon {
            background: #fff1f2;
            color: #e11d48;
            border: 1px solid #fecdd3;
            font-weight: 700;
        }

        /* Cell background styles */
        .day-holiday {
            background-color: #fff5f5 !important;
        }

        .day-weekend {
            background-color: #fffbf5 !important;
        }

        .day-religion {
            background-color: #fffbeb !important;
        }

        .day-good {
            background-color: #f0fdf4 !important;
        }

        .day-bad {
            background-color: #f8fafc !important;
        }

        .day-perfect-good {
            box-shadow: inset 0 0 0 2.5px #16a34a !important;
        }

        /* Star animation */
        @keyframes star-glow {
            0% {
                transform: scale(1);
                filter: drop-shadow(0 0 1px #ffd700);
            }

            100% {
                transform: scale(1.15);
                filter: drop-shadow(0 0 4px #ffd700);
            }
        }

        .star-glowing {
            color: #ffd700;
            text-shadow: 0 0 3px rgba(255, 215, 0, 0.8);
            margin-right: 2px;
            display: inline-block;
            animation: star-glow 1s infinite alternate ease-in-out;
        }

        .cal-cell.empty {
            background: rgba(0, 0, 0, 0.02);
            cursor: default;
        }

        .cal-cell.empty:hover {
            background: rgba(0, 0, 0, 0.02) !important;
            box-shadow: none;
        }

        /* Month info bar */
        .month-info-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 0.8rem;
            margin-bottom: 1.2rem;
        }

        .info-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 0.7rem 1.1rem;
        }

        .info-card .label {
            font-size: 0.7rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.2rem;
        }

        .info-card .value {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text);
        }

        .info-card .value.gold {
            color: var(--accent-gold);
        }

        .info-card .value.lanna {
            color: var(--accent-lanna);
        }

        /* Notice bar for Wan Sia */
        .wansia-notice {
            background: #fff1f2;
            border: 1px solid #fecdd3;
            border-radius: var(--radius-sm);
            padding: 0.65rem 1rem;
            font-size: 0.82rem;
            color: #9f1239;
            margin-bottom: 1.2rem;
            line-height: 1.5;
        }

        .wansia-notice strong {
            font-weight: 700;
        }

        /* Legend Section */
        .legend-section {
            margin-top: 1.5rem;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.2rem 1.5rem;
        }

        .legend-section h3 {
            font-family: 'Noto Serif Thai', serif;
            font-size: 1.05rem;
            color: var(--accent-gold);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .legend-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 0.7rem;
        }

        .legend-item {
            display: flex;
            align-items: flex-start;
            gap: 0.6rem;
            padding: 0.6rem 0.8rem;
            background: var(--bg-card2);
            border-radius: var(--radius-sm);
        }

        .legend-dot {
            width: 28px;
            height: 28px;
            border-radius: var(--radius-sm);
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
            font-weight: 700;
        }

        .legend-text strong {
            font-size: 0.85rem;
            display: block;
            margin-bottom: 0.1rem;
        }

        .legend-text small {
            font-size: 0.72rem;
            color: var(--text-muted);
            line-height: 1.4;
            display: block;
        }

        .cal-footer {
            margin-top: 1.5rem;
            padding: 1.25rem;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            background: var(--bg-card);
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .cal-footer h2 {
            margin: 0.8rem 0 0.4rem;
            color: var(--text);
            font-size: 1rem;
        }

        .cal-footer h2:first-child {
            margin-top: 0;
        }

        .cal-footer p + p {
            margin-top: 0.4rem;
        }

        .cal-footer ul {
            margin: 0.4rem 0 0.4rem 1.3rem;
        }

        .cal-footer li + li {
            margin-top: 0.25rem;
        }

        @media (max-width: 640px) {
            .cal-cell {
                min-height: 85px;
                padding: 0.35rem;
            }

            .cell-day .greg {
                font-size: 0.95rem;
            }

            .cell-lunar {
                font-size: 0.62rem;
            }

            .tag {
                font-size: 0.55rem;
                padding: 0.05rem 0.25rem;
            }

            .month-info-bar {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <header class="public-header">
        <h1>ปฏิทินจันทรคติล้านนา</h1>
    </header>

    <!-- Header -->
     <!--
    <div class="car-page-header" style="background: linear-gradient(135deg, #7b5ea7 0%, #5b4585 100%);">
        <h1><i class="fa fa-calendar-check-o"></i> ปฏิทินจันทรคติล้านนา</h1>
        <div class="subtitle">
            ปีพุทธศักราช <?= $be ?> (ค.ศ. <?= $viewYear ?>) &nbsp;&middot;&nbsp;
            <?= $mainYearInfo['fullTitle'] ?> &nbsp;&middot;&nbsp;
            เดือน <?= $mainPaklemMonth ?> ปากเล้ม (<?= $mainPaliMonth ?>) / เดือน <?= $mainHoraMonth ?> โหรา
        </div>
        <div class="breadcrumb-links">
            <a href="index.php"><i class="fa fa-home"></i> หน้าหลัก</a>
            <a href="mobile_check.php"><i class="fa fa-mobile"></i> คำนวณเบอร์มือถือ</a>
            <a href="car_check.php"><i class="fa fa-car"></i> คำนวณทะเบียนรถ</a>
        </div>
    </div>-->

    <div class="row" style="margin: 0 auto; max-width: 1200px; padding: 0 20px;">
        <div class="col-lg-12">
            <div class="car-check-container" style="padding-top: 30px;">

                <!-- Navigation Panel -->
                <div class="nav-panel">
                    <nav class="cal-nav" aria-label="เลือกเดือนและปีปฏิทิน">
                        <a href="?y=<?= $prevYear ?>&m=<?= $prevMonth ?>" title="เดือนก่อน">&#x25c1;</a>
                        <span class="nav-label">
                            <?= $thaiMonthNames[$viewMonth] ?> <?= $be ?> <small>(ค.ศ. <?= $viewYear ?>)</small>
                        </span>
                        <a href="?y=<?= $nextYear ?>&m=<?= $nextMonth ?>" title="เดือนถัดไป">&#x25b7;</a>
                    </nav>
                </div>

                <!-- Calendar Grid -->
                <div class="cal-grid-wrap poster">
                    <div class="cal-weekdays">
                        <?php foreach ($thaiDayNamesFull as $wd): ?>
                            <div><?= $wd ?></div>
                        <?php endforeach; ?>
                    </div>

                    <div class="cal-days">
                        <!-- Empty cells before day 1 -->
                        <?php for ($e = 0; $e < $startWeekday; $e++): ?>
                            <div class="cal-cell empty"></div>
                        <?php endfor; ?>

                        <!-- Day cells -->
                        <?php foreach ($calDays as $d => $cd):
                            $labelInfo = $cd['labelInfo'];
                            $isToday = $cd['isToday'];
                            $isSunSat = in_array($cd['weekday'], [0, 6]);
                            $lunarDay = $cd['lunarData']['lunarDay'];
                            $waxing = $cd['lunarData']['waxing'];
                            $thaiM = $cd['lunarData']['thaiMonth'];

                            $kind = ($cd['weekday'] === 0) ? 'pc-sun' : (($cd['weekday'] === 6) ? 'pc-sat' : 'pc-week');
                            $cellClasses = 'cal-cell ' . $kind . ($isToday ? ' is-today' : '');

                            $redT = [];
                            $blueT = [];
                            $moonTxt = '';
                            foreach ($labelInfo['labels'] as $tagInfo) {
                                $c = $tagInfo['class'];
                                if ($c === 'tag-wanphra') {
                                    $moonTxt = $tagInfo['text'];
                                } elseif (strpos($c, 'tag-wansia') === 0) {
                                    $redT['sia'] = 'วันเสีย';
                                } elseif ($c === 'tag-matju') {
                                    $redT['matju'] = 'วันมัจจุ';
                                } elseif ($c === 'tag-wodwai') {
                                    $redT['wodwai'] = 'วันวอดวาย';
                                } elseif ($c === 'tag-mai') {
                                    $redT['mai'] = 'วันไหม้';
                                } elseif ($c === 'tag-huariangmon') {
                                    $blueT['hua'] = 'วันหัวเรียงหมอน';
                                } elseif (in_array($c, ['tag-amrita', 'tag-chaiya', 'tag-racha', 'tag-sitthi', 'tag-mahasitthi', 'tag-dithi5'])) {
                                    $blueT[$c] = 'วัน' . $tagInfo['text'];
                                } elseif (strpos($c, 'tag-fts') === 0 || strpos($c, 'tag-kaokong') === 0 || $c === 'tag-taiday') {
                                    continue;
                                }
                            }
                            $thaiDigits = function ($n) {
                                return strtr((string) $n, ['0' => '๐', '1' => '๑', '2' => '๒', '3' => '๓', '4' => '๔', '5' => '๕', '6' => '๖', '7' => '๗', '8' => '๘', '9' => '๙']); };
                            $pm = $cd['paklemMonth'];
                            $monthTxt = ($pm == 1) ? 'เกี๋ยง' : (($pm == 2) ? 'ยี่' : ' ' . $thaiDigits($pm));
                            $line1 = 'เดือน' . $monthTxt . ' ' . ($waxing ? 'ออก' : 'แรม') . ' ' . $thaiDigits($lunarDay) . ' ค่ำ';
                            $line2 = !empty($labelInfo['faTeeSaeng']) ? 'ฟ้าตีแส่งเศษ ' . $thaiDigits($labelInfo['faTeeSaeng']['remainder']) : '';
                            $line3 = '';
                            if (!empty($labelInfo['taiDay'])) {
                                $tipTai = $labelInfo['taiDay']['meaning'] . ' · ผีกิน' . $labelInfo['taiDay']['ghost'] . ': ' . $labelInfo['taiDay']['ghostRule'];
                                $line3 .= '<span class="has-tip" title="' . htmlspecialchars($tipTai) . '">' . htmlspecialchars($labelInfo['taiDay']['name']) . '</span>';
                            }
                            if (!empty($labelInfo['kaoKong'])) {
                                $tipKk = 'วัน' . $labelInfo['kaoKong']['name'] . ' (ลำดับที่ ' . $labelInfo['kaoKong']['index'] . '): ' . $labelInfo['kaoKong']['desc'];
                                $line3 .= ' <span class="has-tip" title="' . htmlspecialchars($tipKk) . '">วัน' . htmlspecialchars($labelInfo['kaoKong']['name']) . '</span>';
                            }
                            $line2Tip = !empty($labelInfo['faTeeSaeng']) ? $labelInfo['faTeeSaeng']['qualityText'] . ': ' . $labelInfo['faTeeSaeng']['desc'] : '';

                            ?>
                            <div class="<?= $cellClasses ?>">
                                <div class="pc-top">
                                    <div class="pc-titles">
                                        <?php if ($moonTxt): ?>
                                            <div class="pc-moon"><?= $moonTxt ?></div><?php endif; ?>
                                        <?php if ($cd['holiday']): ?>
                                            <div class="pc-red"><?= htmlspecialchars($cd['holiday']) ?></div><?php endif; ?>
                                        <?php if ($cd['special']): ?>
                                            <div class="pc-special"><?= htmlspecialchars($cd['special']) ?></div><?php endif; ?>
                                        <?php foreach ($redT as $t): ?>
                                            <div class="pc-red"><?= $t ?></div><?php endforeach; ?>
                                        <?php foreach ($blueT as $t): ?>
                                            <div class="pc-blue"><?= $t ?></div><?php endforeach; ?>
                                    </div>
                                    <div class="pc-date<?= ($cd['holiday'] || $cd['weekday'] === 0) ? ' red' : '' ?>">
                                        <?= $thaiDigits($d) ?>    <?php if ($isToday): ?> <span
                                                class="today-dot"></span><?php endif; ?></div>
                                </div>
                                <?php if ($thaiM > 0): ?>
                                    <div class="pc-line"><?= $line1 ?></div>
                                    <?php if ($line2): ?>
                                        <div class="pc-line has-tip" title="<?= htmlspecialchars($line2Tip) ?>"><?= $line2 ?></div>
                                    <?php endif; ?>
                                    <?php if ($line3): ?>
                                        <div class="pc-line"><?= $line3 ?></div><?php endif; ?>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>

                        <!-- Empty trailing cells -->
                        <?php
                        $totalCells = $startWeekday + $daysInMonth;
                        $remaining = (7 - ($totalCells % 7)) % 7;
                        for ($e = 0; $e < $remaining; $e++):
                            ?>
                            <div class="cal-cell empty"></div>
                        <?php endfor; ?>
                    </div>
                </div>
<!--
                <?php
                $sumGroups = [
                    ['วันดี', 'ควรแก่การประกอบกิจอันเป็นมงคล', 'pc-blue', []],
                    ['วันหัวเรียงหมอน', 'ควรแก่การจัดงานพิธีมงคลสมรส', 'pc-blue', []],
                    ['วันเสีย', 'ไม่ควรประกอบกิจมงคล', 'pc-red', []],
                    ['วันวอดวาย', 'เป็นวันแห่งความหายนะ', 'pc-red', []],
                    ['วันมัจจุ', 'เป็นวันมัจจุ', 'pc-red', []],
                    ['วันไหม้', 'เป็นวันไหม้', 'pc-red', []],
                    ['วันเก้ากอง', 'ไม่ควรเผาศพ', '', []],
                ];
                foreach ($calDays as $sd => $scd) {
                    foreach ($scd['labelInfo']['labels'] as $sl) {
                        $sc = $sl['class'];
                        if (in_array($sc, ['tag-amrita', 'tag-chaiya', 'tag-racha', 'tag-sitthi', 'tag-mahasitthi', 'tag-dithi5']))
                            $sumGroups[0][3][$sd] = $sd;
                        elseif ($sc === 'tag-huariangmon')
                            $sumGroups[1][3][$sd] = $sd;
                        elseif (strpos($sc, 'tag-wansia') === 0)
                            $sumGroups[2][3][$sd] = $sd;
                        elseif ($sc === 'tag-wodwai')
                            $sumGroups[3][3][$sd] = $sd;
                        elseif ($sc === 'tag-matju')
                            $sumGroups[4][3][$sd] = $sd;
                        elseif ($sc === 'tag-mai')
                            $sumGroups[5][3][$sd] = $sd;
                    }
                    if (!empty($scd['labelInfo']['kaoKong']) && $scd['labelInfo']['kaoKong']['index'] == 1)
                        $sumGroups[6][3][$sd] = $sd;
                }
                ?>
                <div class="cal-summary">
                    <?php foreach ($sumGroups as $sg):
                        if (!$sg[3])
                            continue; ?>
                        <div class="sum-item">
                            <div class="sum-days"><?= implode(' ', array_map($thaiDigits, $sg[3])) ?></div>
                            <div class="sum-desc <?= $sg[2] ?>"><?= $sg[0] ?> &mdash; <?= $sg[1] ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="calc-boxes">
                    <div class="calc-box">
                        <h4>วันที่ค่ำและเดือน</h4>นับดิถีเฉลี่ย 703 ดิถี ต่อ 692 วัน (เดือนละ 29 หรือ 30 วัน)
                        เดือนปากเล้ม = เดือนไทย + 2<br><a href="lanna_calendar_help.php#lunar"
                            target="_blank">ดูรายละเอียด</a>
                    </div>
                    <div class="calc-box">
                        <h4>ฟ้าตีแส่งเศษ</h4>เศษ 0-8 เดินวันละ +5 (mod 9) เศษ 2, 4, 5, 6 ดี เศษ 1, 3, 7, 8, 0
                        หลีกเลี่ยง<br><a href="lanna_calendar_help.php#fts" target="_blank">ดูรายละเอียด</a>
                    </div>
                    <div class="calc-box">
                        <h4>วันหนไท และเก้ากอง</h4>แม่วัน 10 × ลูกวัน 12 คำนวณจาก JDN เก้ากองอิงเดือนโหรากับลูกวัน<br><a
                            href="lanna_calendar_help.php#tai" target="_blank">ดูรายละเอียด</a>
                    </div>
                    <div class="calc-box">
                        <h4>วันเสีย มัจจุ วอดวาย ไหม้</h4>วันเสียดูจากเดือนปากเล้มกับวันในสัปดาห์
                        ส่วนอีกสามชนิดดูจากวันกับค่ำ<br><a href="lanna_calendar_help.php#bad"
                            target="_blank">ดูรายละเอียด</a>
                    </div>
                    <div class="calc-box">
                        <h4>วันโชค ดิถีทั้ง 5 หัวเรียงหมอน</h4>วันดีที่ตามตารางวัน×ค่ำ
                        ไม่แสดงในวันที่เป็นวันเสียหรือวันร้าย<br><a href="lanna_calendar_help.php#good"
                            target="_blank">ดูรายละเอียด</a>
                    </div>
                </div>
-->

                <!-- Legend Section -->
                 <!--
                <div class="legend-section">
                    <h3><i class="fa fa-book"></i> คำอธิบายสัญลักษณ์และหลักการคำนวณโหราศาสตร์ล้านนา</h3>
                    <div class="legend-grid">

                        <div class="legend-item">
                            <div class="legend-dot"
                                style="background:#dcfce7; color:#15803d; border:1px solid #bbf7d0;">✦</div>
                            <div class="legend-text">
                                <strong>วันอมฤตโชค, วันชัยโชค, วันสิทธิโชค</strong>
                                <small>ศุภโชคแห่งวันจันทรคติผสมวันเม็ง — อมฤตโชค (ดีเลิศ มั่นคงถาวร), ชัยโชค (มีชัยชนะ
                                    ค้าขายดี), สิทธิโชค (สำเร็จสมปรารถนา)</small>
                            </div>
                        </div>

                        <div class="legend-item">
                            <div class="legend-dot"
                                style="background:#ffe4e6; color:#be123c; border:1px solid #fda4af;">✕</div>
                            <div class="legend-text">
                                <strong>วันเสียประจำเดือน (วันปรัสสทา)</strong>
                                <small>วันห้ามประกอบมงคล เช่น ปลูกเรือน แต่งงาน เริ่มต้นกิจการ — แสดงผลแยกชัดเจนทั้ง
                                    <strong>ระบบปากเล้ม (เชียงใหม่)</strong> และ <strong>ระบบโหรา
                                        (ไทลื้อ/น่าน)</strong></small>
                            </div>
                        </div>

                        <div class="legend-item">
                            <div class="legend-dot"
                                style="background:#f3e8ff; color:#7e22ce; border:1px solid #e9d5ff;">ไท</div>
                            <div class="legend-text">
                                <strong>วันหนไท 60 วัน (แม่วัน 10 - ลูกวัน 12)</strong>
                                <small>รอบวันโบราณล้านนา เกิดจากแม่วัน 10 ตัว (กาบ ดับ รวาย เมือง เปิก กัด กด ร้วง เต่า
                                    ก่า) ผสมลูกวัน 12 ตัว (ใจ้ เป้า ยี เหม้า สี ใส้ สะง้า เม็ด สัน เร้า เส็ด
                                    ใค้)</small>
                            </div>
                        </div>

                        <div class="legend-item">
                            <div class="legend-dot"
                                style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;">๙</div>
                            <div class="legend-text">
                                <strong>วันเก้ากอง (12 ลำดับ คัมภีร์ทวยมื้อทันวันดี)</strong>
                                <small>คัมภีร์วัดราชฐานหลวงเชียงยืน นครเชียงตุง: เก้ากอง(1), รองพืน(2), พืนดอก(3),
                                    พืนดาย(4), สุพัก(5), รับได้(6), รับตาย(7), ขว้ำได้(8), ไสเจ้า(9), ไสเสีย(10),
                                    ท้ายพ้าว(11), ยีเพียง(12)</small>
                            </div>
                        </div>

                        <div class="legend-item">
                            <div class="legend-dot"
                                style="background:#f0fdf4; color:#15803d; border:1px solid #86efac;">แฉ่ง</div>
                            <div class="legend-text">
                                <strong>วันฟ้าตีแฉ่ง (ฟ้าตี่แสง) เศษ 0-8</strong>
                                <small><strong>เศษ 2, 4, 5, 6:</strong> ดีนัก เป็นมงคลยิ่ง &nbsp;|&nbsp; <strong>เศษ 3,
                                        7:</strong> บ่ดี ระวังไฟไหม้ เสียทรัพย์ &nbsp;|&nbsp; <strong>เศษ 0, 1,
                                        8:</strong> บ่ดีอย่างยิ่ง ห้ามมงคลเด็ดขาด</small>
                            </div>
                        </div>

                        <div class="legend-item">
                            <div class="legend-dot"
                                style="background:#f1f5f9; color:#334155; border:1px solid #cbd5e1;">ผี</div>
                            <div class="legend-text">
                                <strong>วันผีกิน 10 ชนิด (วัดพระธาตุลำปางหลวง)</strong>
                                <small>ผูกกับแม่วัน 10 ตัว: กาบ=คน, ดับ=ไก่, รวาย=เป็ด, เมือง=หมา, เปิก=หมู, กัด=วัว,
                                    กด=ควาย, ร้วง=ม้า, เต่า=ช้าง, ก่า=ผี (ห้ามนำสิ่งนั้นเข้าบ้านในวันดังกล่าว)</small>
                            </div>
                        </div>

                        <div class="legend-item">
                            <div class="legend-dot"
                                style="background:#f0fdfa; color:#0f766e; border:1px solid #99f6e4;">ขวัญ</div>
                            <div class="legend-text">
                                <strong>วันขวัญมา & วันหัวเรียงหมอน</strong>
                                <small><strong>ขวัญมา:</strong> ขวัญอยู่กับตัว เหมาะแก่การสู่ขวัญ ผูกข้อมือ
                                    &nbsp;|&nbsp; <strong>หัวเรียงหมอน:</strong> ขึ้น 7,10,13 แรม 4,8,10,14 ค่ำ
                                    ฤกษ์แต่งงานเข้าห้องหอ (ห้ามในพรรษา นิยมเดือนคู่)</small>
                            </div>
                        </div>

                        <div class="legend-item">
                            <div class="legend-dot"
                                style="background:#fef3c7; color:#b45309; border:1px solid #fde68a;">ยาม</div>
                            <div class="legend-text">
                                <strong>ยามดี 8 ยาม (วัดเมืองลัง) & ยามแพ้วัน</strong>
                                <small>ช่วงเวลา 06:01 - 18:00 น. แบ่ง 8 ยาม คำนวณเศษ มหาลาโภ, ชยลาโภ, มหาสุโข,
                                    ทุกขปริโต, ปราชโย, มรณัญจ พร้อมระบุยามแพ้วันตามนิทานโบราณ</small>
                            </div>
                        </div>

                        <div class="legend-item"
                            style="grid-column: 1/-1; background: rgba(184, 134, 11, 0.05); border: 1px solid rgba(184, 134, 11, 0.2);">
                            <div class="legend-dot"
                                style="background: rgba(184, 134, 11, 0.2); color: var(--accent-gold); font-size: 0.9rem;">
                                ᪁</div>
                            <div class="legend-text">
                                <strong>ลำดับอำนาจและคุณค่าฤกษ์ยามล้านนา (ครูบาเตชะ วัดป่าแดด เมืองแจ่ม)</strong>
                                <small style="margin-top:0.25rem;">
                                    <em>"ปีดี (1) &lt; เดือนดี (10) &lt; วันไทดี (100) &lt; วันเม็งดี (1,000) &lt;
                                        ฤกษ์ดี (10,000) &lt; โยคดี (100,000) &lt; อุตตมยาม (1,000 คำ)"</em>
                                    <br>
                                    โยคและยามดีมีอำนาจชนะวันเม็งและวันไทอันร้ายทั้งปวง อุตตมยามมีคุณควรค่าพันคำ
                                    วันทั้งมวลร้ายก็ดีได้ด้วยยามเดียว!
                                </small>
                            </div>
                        </div>

                    </div>
                </div>
-->

                <footer class="cal-footer">
                    <h2>แหล่งอ้างอิง</h2>
                    <p>คำทำนายของวันไท คำทำนายระบบวันเก้ากอง และเกณฑ์พิจารณาเลือกวัน:
                        ปฏิทินล้านนา 2569 มื้อจั๋นวันดี ฉบับมหาวิทยาลัยเชียงใหม่
                        สำนักส่งเสริมศิลปวัฒนธรรมและล้านนาสร้างสรรค์ มหาวิทยาลัยเชียงใหม่
                        คำนวณโดย อาจารย์สนั่น ธรรมธิ</p>
                    <p>ปฏิทินล้านนา โหรา - ปากเล้ม ๒๕๖๙ ศูนย์วัฒนธรรมศึกษา มหาวิทยาลัยเทคโนโลยีราชมงคลล้านนา</p>
                    <p>เว็บไซต์หลักของโค้ด: <a href="https://www.lannaway.com/gongmu/lanna_calendar.php">ปฏิทินล้านนา Lanna Way</a></p>

                    <p>ซอร์สโค้ดในชุดนี้เผยแพร่ภายใต้ CC0 1.0; สิทธิ์ในเอกสารอ้างอิงเป็นไปตามที่เจ้าของผลงานแต่ละรายกำหนด</p>
                </footer>
            </div><!-- /car-check-container -->
        </div><!-- /col-lg-12 -->
    </div><!-- /row -->

    <script>
        // Keyboard navigation
        (function () {
            const y = <?= $viewYear ?>;
            const m = <?= $viewMonth ?>;
            document.addEventListener('keydown', function (e) {
                let ny = y, nm = m;
                if (e.key === 'ArrowLeft') { nm--; if (nm < 1) { nm = 12; ny--; } }
                if (e.key === 'ArrowRight') { nm++; if (nm > 12) { nm = 1; ny++; } }
                if (e.key === 'Home') {
                    const t = new Date();
                    ny = t.getFullYear(); nm = t.getMonth() + 1;
                }
                if (e.key === 'ArrowLeft' || e.key === 'ArrowRight' || e.key === 'Home') {
                    window.location.href = '?y=' + ny + '&m=' + nm;
                }
            });
        })();
    </script>
</body>

</html>
