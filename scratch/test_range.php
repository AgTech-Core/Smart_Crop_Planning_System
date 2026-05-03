<?php
// test_range.php
$months_list = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug',
    9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec'
];

function format_months($csv, $list) {
    if (empty($csv)) return '—';
    $nums  = explode(',', $csv);
    sort($nums, SORT_NUMERIC);
    $names = [];
    foreach ($nums as $n) {
        if (isset($list[intval($n)])) $names[] = $list[intval($n)];
    }
    return implode(', ', $names);
}

function format_month_range($csv, $list) {
    if (empty($csv)) return '—';
    $nums = explode(',', $csv);
    sort($nums, SORT_NUMERIC);
    if (count($nums) < 2) return format_months($csv, $list);
    $gaps = [];
    for ($i = 0; $i < count($nums) - 1; $i++) {
        if (intval($nums[$i+1]) != intval($nums[$i]) + 1) {
            $gaps[] = $i;
        }
    }
    if (empty($gaps)) {
        return $list[intval($nums[0])] . ' - ' . $list[intval(end($nums))];
    }
    if (count($gaps) === 1) {
        $gap_idx = $gaps[0];
        return $list[intval($nums[$gap_idx + 1])] . ' - ' . $list[intval($nums[$gap_idx])];
    }
    return format_months($csv, $list);
}

echo "1,2,3: " . format_month_range("1,2,3", $months_list) . "\n";
echo "11,12,1,2: " . format_month_range("11,12,1,2", $months_list) . "\n";
echo "1,3,5: " . format_month_range("1,3,5", $months_list) . "\n";
echo "1: " . format_month_range("1", $months_list) . "\n";
