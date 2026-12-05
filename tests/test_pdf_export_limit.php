<?php
/**
 * Standalone CLI test for the 15,000-record export cap (resources/func_pdf_limit.php)
 * and the background export wiring (js/pdf_export.js on the report pages).
 * No DB, session or $_POST - the exit paths run in a separate PHP process.
 * Run: php tests/test_pdf_export_limit.php
 */

require_once __DIR__ . '/../resources/func_pdf_limit.php';

$failures = 0;
function check($label, $ok)
{
    global $failures;
    echo ($ok ? "PASS" : "FAIL") . " - $label\n";
    if (!$ok) {
        $failures++;
    }
}

// runs PHP code (with the helper loaded) in its own process and returns what it printed
function run_isolated($code)
{
    $helper = var_export(realpath(__DIR__ . '/../resources/func_pdf_limit.php'), true);
    $file = tempnam(sys_get_temp_dir(), 'pdfcap');
    file_put_contents($file, "<?php require_once $helper; ob_start(); echo 'PARTIAL-PDF-OUTPUT'; $code");
    $out = shell_exec(escapeshellarg(PHP_BINARY) . ' -d xdebug.mode=off ' . escapeshellarg($file) . ' 2>&1');
    unlink($file);
    return (string)$out;
}

// --- message ----------------------------------------------------------------
check('limit is 15,000', PDF_EXPORT_MAX_ROWS === 15000);
check('0 rows can export', pdf_export_limit_message(0) === '');
check('exactly 15,000 rows can export', pdf_export_limit_message(15000) === '');
$msg = pdf_export_limit_message(15001);
check('15,001 rows are refused', $msg !== '');
check('message shows the count and the limit', strpos(pdf_export_limit_message(23412), '23,412') !== false && strpos($msg, '15,000') !== false);
check('message asks for more filters', stripos($msg, 'add more filters') !== false);

// --- pdf_export_check ---------------------------------------------------------
$out = run_isolated("pdf_export_check(15000); echo ' STILL-RUNNING';");
check('under the limit: export keeps running', strpos($out, 'STILL-RUNNING') !== false && strpos($out, 'Export not generated') === false);

$out = run_isolated("pdf_export_check(15001); echo ' STILL-RUNNING';");
check('over the limit: export stops', strpos($out, 'STILL-RUNNING') === false);
check('over the limit: error page with the message', strpos($out, 'Export not generated') !== false && strpos($out, '15,001') !== false);
check('over the limit: buffered PDF output is thrown away', strpos($out, 'PARTIAL-PDF-OUTPUT') === false);

// --- pdf_export_add_rows (running total for reports loaded in parts) ---------
$out = run_isolated("pdf_export_add_rows(10000); echo ' A'; pdf_export_add_rows(5000); echo ' B'; pdf_export_add_rows(1); echo ' C';");
check('running total: stops only after passing 15,000', strpos($out, 'Export not generated') !== false && strpos($out, '15,001') !== false && strpos($out, ' C') === false);

// --- every capped report is wired; printouts / upload summaries are not ------
$capped = array(
    'tranfile1_pdf', 'prog_pdf', 'trndate_rep_sales', 'trndate_witem_rep_sales', 'item_rep_sales', 'docnum_rep_sales',
    'so_rep_sales', 'trndate_rep_sales_cost', 'item_rep_sales_cost', 'customer_sales_rep', 'sales_roas_report_rep',
    'platform_cogs_rep', 'payout_comparison_rep', 'top_sales_item_pdf', 'top_sales_item_wo_cost_pdf', 'top_sales_platform_pdf',
    'top_sales_salesman_pdf', 'unpaid_route_customer_rep', 'unpaid_route_customer_pdf_all_rep',
    'trndate_rep_salesret', 'trndate_witem_rep_salesret', 'item_rep_salesret', 'docnum_rep_salesret',
    'trndate_rep_salesorder', 'trndate_witem_rep_salesorder', 'item_rep_salesorder', 'docnum_rep_salesorder',
    'ordered_date_rep_salesorder', 'date_ordered_witem_rep_salesorder', 'item_ordered_date_rep_salesorder', 'salesorder_rep_so',
    'trndate_rep_purchase', 'trndate_witem_rep_purchase', 'item_rep_purchase', 'docnum_rep_purchase', 'po_rep_purchase',
    'trndate_rep_purchasesorder', 'trndate_witem_rep_purchasesorder', 'item_rep_purchasesorder', 'docnum_rep_purchasesorder',
    'p_rep_purchaseorder', 'trndate_rep_expenses', 'docnum_rep_expenses', 'expensetype_rep_expenses',
    'trndate_rep_invadj', 'trndate_witem_rep_invadj', 'item_rep_invadj', 'docnum_rep_invadj',
    'inventory_balance_rep', 'inventory_balance_by_war_rep', 'stock_card_rep', 'stock_card2_rep', 'stock_card3_rep',
    'stock_valuation_pdf', 'critical_pdf_rep', 'slow_moving_pdf_rep', 'utl_useractivitylog_pdf',
);
// one document / one item / an upload just made (no filters to add), or already capped on its own
$not_capped = array(
    'tranfile2_pdf', 'sales_tranfile2_pdf', 'purchase_tranfile2_pdf', 'purchasesorder_tranfile2_pdf', 'salesorder_tranfile2_pdf',
    'salesret_tranfile2_pdf', 'invadj_tranfile2_pdf', 'dr_rep_sales', 'dr_declaration_form', 'trn_buyerbilling_pdf',
    'mf_item_uom_pdf', 'pdf_test', 'sales_payout_pdf', 'sales_fileupload_pdf', 'sales_filepaidupload_pdf',
    'sales_del_upload_pdf', 'purchases_order_upload_export_pdf', 'mf_item_newpriceupload_pdf', 'sales_salesman_pdf',
);

$missing = array();
foreach ($capped as $name) {
    $src = file_get_contents(__DIR__ . '/../' . $name . '.php');
    if (strpos($src, "require_once __DIR__ . '/resources/func_pdf_limit.php';") === false
        || !preg_match('/pdf_export_(check|add_rows)\(/', $src)) {
        $missing[] = $name;
    }
}
check(count($capped) . ' report exports have the 15,000-record cap', count($capped) === 57 && empty($missing));
if ($missing) {
    echo '      missing: ' . implode(', ', $missing) . "\n";
}

$wrong = array();
foreach ($not_capped as $name) {
    if (strpos(file_get_contents(__DIR__ . '/../' . $name . '.php'), 'func_pdf_limit.php') !== false) {
        $wrong[] = $name;
    }
}
check('printouts / upload summaries have no cap', empty($wrong));

// --- report pages export through the loading box ------------------------------
$footer = file_get_contents(__DIR__ . '/../includes/main_footer.php');
check('shared footer loads js/pdf_export.js', strpos($footer, 'js/pdf_export.js') !== false);

$pdf_targets = implode('|', array_map('preg_quote', array_merge($capped, $not_capped)));
$plain = array();
$wired_pages = 0;
foreach (glob(__DIR__ . '/../*.php') as $page) {
    $name = basename($page);
    if (preg_match('/_old|_copy|_bak|\d{4}_\d{2}|b4orderby|_working|_debug/', $name)) {
        continue;
    }
    $lines = file($page);
    $has_export = false;
    foreach ($lines as $i => $line) {
        if (!preg_match('/^\s*[^\/\s].*\.action\s*=\s*[\'"](' . $pdf_targets . ')\.php[\'"]/', $line)) {
            continue;
        }
        $has_export = true;
        for ($j = $i + 1; $j < min($i + 16, count($lines)); $j++) {
            if (preg_match('/^\s*[^\/\s].*\.submit\(\s*\)/', $lines[$j])) {
                $plain[] = $name . ':' . ($j + 1);
                break;
            }
            if (strpos($lines[$j], 'pdf_export(') !== false) {
                break;
            }
        }
    }
    if ($has_export && strpos(implode('', $lines), 'pdf_export(') !== false) {
        $wired_pages++;
    }
}
check("report pages export with pdf_export() ($wired_pages pages), none with a plain submit", $wired_pages >= 70 && empty($plain));
if ($plain) {
    echo '      plain submit left: ' . implode(', ', $plain) . "\n";
}

echo $failures === 0 ? "\nALL PASSED\n" : "\n$failures FAILED\n";
exit($failures === 0 ? 0 : 1);
