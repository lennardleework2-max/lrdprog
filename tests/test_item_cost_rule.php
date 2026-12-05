<?php
/**
 * Standalone CLI test: shared item cost rule (resources/func_item_cost.php), copied from the
 * Sales Costing report (trndate_rep_sales_cost.php), and its use in:
 *   stock_card_rep.php, stock_card3_rep.php, stock_valuation_pdf.php,
 *   top_sales_item_pdf.php, customer_sales_rep.php, gen_dashboard_data.php
 * Unit cost = mf_salesitemprice "Cost" price; if missing/0, the latest PUR untprc (<= today)
 * with the same item + UOM; else 0.
 * Runs the helper against an in-memory SQLite DB - never touches the real DB.
 * Run: php tests/test_item_cost_rule.php
 */

require_once __DIR__ . '/../resources/func_item_cost.php';

$failures = 0;
function check($label, $ok)
{
    global $failures;
    echo ($ok ? "PASS" : "FAIL") . " - $label\n";
    if (!$ok) {
        $failures++;
    }
}

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE mf_salespricetype (salesprice_id INTEGER, salesprice_desc TEXT)");
$db->exec("CREATE TABLE mf_salesitemprice (itmcde TEXT, salesprice_id INTEGER, price REAL)");
$db->exec("CREATE TABLE tranfile1 (docnum TEXT, trncde TEXT, trndte TEXT)");
$db->exec("CREATE TABLE tranfile2 (recid INTEGER, docnum TEXT, itmcde TEXT, unmcde TEXT, untprc REAL)");
$db->exec("INSERT INTO mf_salespricetype VALUES (1, 'Distributor Price'), (7, 'Cost')");
$db->exec("INSERT INTO mf_salesitemprice VALUES
    ('A', 1, 999), ('A', 7, 12.5),
    ('B', 7, 40),
    ('C', 1, 55),
    ('D', 7, 0),
    ('Z', 7, 1)");
$future = date('Y-m-d', strtotime('+5 days'));
$db->exec("INSERT INTO tranfile1 VALUES
    ('P1', 'PUR', '2026-01-01'),
    ('P2', 'PUR', '2026-02-01'),
    ('P3', 'PUR', '$future'),
    ('P0', 'PUR', '2025-12-01'),
    ('S1', 'SAL', '2026-03-01')");
$db->exec("INSERT INTO tranfile2 VALUES
    (10, 'P1', 'A', 'pcs', 5),
    (11, 'P1', 'C', 'pcs', 20),
    (12, 'P2', 'C', 'pcs', 22),
    (13, 'P3', 'C', 'pcs', 99),
    (14, 'S1', 'C', 'pcs', 150),
    (17, 'P1', 'C', 'box', 200),
    (18, 'P2', 'C', 'box', 210),
    (15, 'P2', 'D', 'pcs', 30),
    (16, 'P1', '1001', 'pcs', 8),
    (19, 'P0', 'C', 'pcs', 77)");

echo "== helper: get_item_cost_caches + resolve_item_unit_cost ==\n";
list($cost_cache, $pur_cost_cache) = get_item_cost_caches($db, array('A', 'B', 'C', 'D', 'E', '1001', 'A', ''));
$unit = function ($itm, $unm = 'pcs') use ($cost_cache, $pur_cost_cache) {
    return resolve_item_unit_cost($cost_cache, $pur_cost_cache, $itm, $unm);
};
check('A uses Cost price, not Distributor price or purchase', $unit('A') == 12.5);
check('B uses Cost price', $unit('B') == 40);
check('C pcs uses latest pcs purchase <= today, ignoring future PUR, sales and box lines', $unit('C', 'pcs') == 22);
check('C box uses latest box purchase', $unit('C', 'box') == 210);
check('backdated PUR with higher recid does not win', $unit('C', 'pcs') != 77);
check('C with a UOM never purchased gives 0', $unit('C', 'case') == 0);
check('D (Cost = 0) falls back to purchase untprc', $unit('D') == 30);
check('D in box but only bought in pcs gives 0', $unit('D', 'box') == 0);
check('E (no cost, no purchase) gives 0', $unit('E') == 0);
check('numeric item code 1001 matches', $unit('1001') == 8);
check('items not requested are not loaded', !isset($cost_cache['Z']));
check('empty item list returns empty caches', get_item_cost_caches($db, array()) === array(array(), array()));
check('valuation = unit cost x stock (a x b unchanged)', $unit('A') * 4 == 50);

echo "\n== helper: chunking over 500 items ==\n";
$many = array();
for ($i = 0; $i < 1500; $i++) {
    $many[] = 'X' . $i;
}
$many[] = 'B';
$many[] = 'D';
list($cc, $pc) = get_item_cost_caches($db, $many);
check('Cost price found when item is in a later chunk', resolve_item_unit_cost($cc, $pc, 'B', 'pcs') == 40);
check('purchase fallback found when item is in a later chunk', resolve_item_unit_cost($cc, $pc, 'D', 'pcs') == 30);

echo "\n== pages use the shared rule ==\n";
$pages = array(
    'stock_card_rep.php',
    'stock_card3_rep.php',
    'stock_valuation_pdf.php',
    'top_sales_item_pdf.php',
    'customer_sales_rep.php',
    'gen_dashboard_data.php',
);
foreach ($pages as $file) {
    $src = file_get_contents(__DIR__ . '/../' . $file);
    check("$file includes func_item_cost.php", strpos($src, 'resources/func_item_cost.php') !== false);
    check("$file loads cost caches", strpos($src, 'get_item_cost_caches($link') !== false);
    check("$file resolves unit cost", strpos($src, 'resolve_item_unit_cost(') !== false);
    if ($file === 'stock_valuation_pdf.php') {
        // The latest-purchase join stays only for the "Last Date Purchased" column
        check("$file no longer takes Last Cost from the purchase join", strpos($src, "\$rs_main['untprc']") === false && strpos($src, 'latest_cost_data.untprc') === false);
    } else {
        check("$file has no old pcs-only latest cost SQL", strpos($src, 'latest_cost_keys') === false && strpos($src, 'latest_purchase_cost_subquery') === false);
    }
}

foreach (array('stock_card_rep.php', 'stock_card3_rep.php') as $file) {
    $src = file_get_contents(__DIR__ . '/../' . $file);
    check("$file selects the line UOM", strpos($src, 'tranfile2.unmcde as tranfile2_unmcde') !== false);
    check("$file resolves cost with the line UOM", strpos($src, '$rs_main2["tranfile2_unmcde"]') !== false);
    check("$file XLS Cost column uses unit_cost", strpos($src, "\$tab_row['cost'] = number_format(\$transaction_row[\"unit_cost\"],2);") !== false);
    check("$file Price column still uses the line untprc", strpos($src, "\$tab_row['price'] = number_format(\$transaction_row[\"tranfile2_untprc\"],2);") !== false);
}

$src = file_get_contents(__DIR__ . '/../stock_valuation_pdf.php');
check('stock valuation keeps cost x stock formula', strpos($src, '$item_cost = $untprc * $item_total;') !== false);

foreach (array('top_sales_item_pdf.php', 'customer_sales_rep.php') as $file) {
    $src = file_get_contents(__DIR__ . '/../' . $file);
    check("$file sets valuation = cost x current stock", preg_match("/\\['current_inventory_valuation'\\] = .*current_stock/", $src) === 1);
}

$src = file_get_contents(__DIR__ . '/../customer_sales_rep.php');
check('customer sales sorts valuation in PHP when chosen', strpos($src, '$sort_valuation_in_php') !== false && strpos($src, 'usort($report_rows') !== false);

echo $failures ? "\n$failures FAILED\n" : "\nALL PASSED\n";
exit($failures ? 1 : 0);
