<?php
/**
 * Standalone CLI test for resources/func_pdf_logo.php (RYU logo, top-right of every PDF page).
 * Builds PDFs in memory only - never touches the DB, session or $_POST.
 * Run: php tests/test_pdf_logo.php
 */

require_once __DIR__ . '/../ezpdfclass/class/class.ezpdf.php';
require_once __DIR__ . '/../resources/func_pdf2tab.php';
require_once __DIR__ . '/../resources/func_pdf_logo.php';

$failures = 0;
function check($label, $ok)
{
    global $failures;
    echo ($ok ? "PASS" : "FAIL") . " - $label\n";
    if (!$ok) {
        $failures++;
    }
}

// drawing commands of the content objects that place the logo (read before compression)
function logo_commands($pdf)
{
    $c = '';
    foreach ($pdf->objects as $obj) {
        if ($obj['t'] === 'contents' && strpos($obj['c'], ' Do') !== false) {
            $c .= $obj['c'];
        }
    }
    return $c;
}

// ids of the content objects that draw the logo, and how many pages show each of them
function logo_usage($pdf)
{
    $logo_ids = array();
    foreach ($pdf->objects as $id => $obj) {
        if ($obj['t'] === 'contents' && strpos($obj['c'], ' Do') !== false) {
            $logo_ids[] = $id;
        }
    }
    $pages = 0;
    foreach ($pdf->objects as $obj) {
        if ($obj['t'] === 'page' && !empty($obj['info']['contents']) && array_intersect($logo_ids, $obj['info']['contents'])) {
            $pages++;
        }
    }
    return array('objects' => count($logo_ids), 'pages' => $pages);
}

// --- landscape: 45x45 at x=725, y=552 (15pt from top, 22pt from right) ----
$pdf = new Cezpdf('Letter', 'landscape');
pdf_add_logo($pdf);
check('landscape: logo drawn 45x45 at top-right (725,552)', strpos(logo_commands($pdf), '45.000 0 0 45.000 725.000 552.000 cm') !== false);
check('landscape: logo box stays inside the page', 725 + 45 <= 792 - 22 && 552 + 45 <= 612 - 15);

// --- portrait: 45x45 at x=545, y=732 ---------------------------------------
$pdf = new Cezpdf('Letter', 'portrait');
pdf_add_logo($pdf);
check('portrait: logo drawn 45x45 at top-right (545,732)', strpos(logo_commands($pdf), '45.000 0 0 45.000 545.000 732.000 cm') !== false);

// --- multi-page: image embedded once, shown on every page -------------------
$pdf = new Cezpdf('Letter', 'landscape');
$pdf->selectFont(__DIR__ . '/../ezpdfclass/fonts/Helvetica.afm');
pdf_add_logo($pdf);
$pdf->ezPlaceData(25, 580, '<b>Page one</b>', 15, 'left');
$pdf->ezNewPage();
$pdf->ezPlaceData(25, 515, 'Page two row', 9, 'left');
$pdf->ezNewPage();
$pdf->ezPlaceData(25, 515, 'Page three row', 9, 'left');
$out = $pdf->ezOutput();
$usage = logo_usage($pdf);
check('multi-page: image embedded exactly once', substr_count($out, '/Subtype /Image') === 1);
check('multi-page: one shared logo object', $usage['objects'] === 1);
check('multi-page: logo shown on all 3 pages', $usage['pages'] === 3);

// --- tab/Excel export: no image at all ------------------------------------
$tab = new tab_ezpdf('Letter', 'landscape');
pdf_add_logo($tab);
$has_image = false;
foreach ($tab->objects as $obj) {
    if ($obj['t'] === 'image') {
        $has_image = true;
    }
}
check('tab export: no logo added', !$has_image);

// --- every in-use PDF export is wired; the skipped ones are not ----------
$wired = array(
    // transactions
    'tranfile1_pdf', 'tranfile2_pdf', 'sales_tranfile2_pdf', 'purchase_tranfile2_pdf', 'purchasesorder_tranfile2_pdf',
    'salesorder_tranfile2_pdf', 'salesret_tranfile2_pdf', 'invadj_tranfile2_pdf', 'prog_pdf', 'pdf_test',
    // sales
    'trndate_rep_sales', 'trndate_witem_rep_sales', 'item_rep_sales', 'docnum_rep_sales', 'so_rep_sales',
    'trndate_rep_sales_cost', 'item_rep_sales_cost', 'sales_salesman_pdf', 'customer_sales_rep', 'sales_roas_report_rep',
    'platform_cogs_rep', 'payout_comparison_rep', 'sales_payout_pdf', 'top_sales_item_pdf', 'top_sales_item_wo_cost_pdf',
    'top_sales_platform_pdf', 'top_sales_salesman_pdf', 'unpaid_route_customer_pdf_all_rep',
    // sales return
    'trndate_rep_salesret', 'trndate_witem_rep_salesret', 'item_rep_salesret', 'docnum_rep_salesret',
    // sales order
    'trndate_rep_salesorder', 'trndate_witem_rep_salesorder', 'item_rep_salesorder', 'docnum_rep_salesorder',
    'ordered_date_rep_salesorder', 'date_ordered_witem_rep_salesorder', 'item_ordered_date_rep_salesorder', 'salesorder_rep_so',
    // purchase
    'trndate_rep_purchase', 'trndate_witem_rep_purchase', 'item_rep_purchase', 'docnum_rep_purchase', 'po_rep_purchase',
    // purchase order
    'trndate_rep_purchasesorder', 'trndate_witem_rep_purchasesorder', 'item_rep_purchasesorder', 'docnum_rep_purchasesorder',
    'p_rep_purchaseorder', 'purchases_order_upload_export_pdf',
    // expenses
    'trndate_rep_expenses', 'docnum_rep_expenses', 'expensetype_rep_expenses',
    // inventory adjustment
    'trndate_rep_invadj', 'trndate_witem_rep_invadj', 'item_rep_invadj', 'docnum_rep_invadj',
    // inventory
    'inventory_balance_rep', 'inventory_balance_by_war_rep', 'stock_card_rep', 'stock_card2_rep', 'stock_card3_rep',
    'stock_valuation_pdf', 'critical_pdf_rep', 'slow_moving_pdf_rep',
    // uploads / master / utility
    'sales_fileupload_pdf', 'sales_filepaidupload_pdf', 'sales_del_upload_pdf', 'mf_item_uom_pdf', 'utl_useractivitylog_pdf',
);
// top-right already used by the report itself (or excluded by request)
$skipped = array('dr_rep_sales', 'trn_buyerbilling_pdf', 'unpaid_route_customer_rep', 'dr_declaration_form', 'mf_item_newpriceupload_pdf');

$not_wired = array();
foreach ($wired as $name) {
    $src = file_get_contents(__DIR__ . '/../' . $name . '.php');
    $creates = preg_match_all('/\$pdf\s*=\s*new\s+Cezpdf\s*\(/', $src);
    if (strpos($src, "require_once __DIR__ . '/resources/func_pdf_logo.php';") === false
        || substr_count($src, 'pdf_add_logo($pdf);') !== $creates) {
        $not_wired[] = $name;
    }
}
check(count($wired) . ' in-use PDF exports require the helper and call it once per PDF created', count($wired) === 71 && empty($not_wired));
if ($not_wired) {
    echo '      not wired: ' . implode(', ', $not_wired) . "\n";
}

$wrongly_wired = array();
foreach ($skipped as $name) {
    if (strpos(file_get_contents(__DIR__ . '/../' . $name . '.php'), 'pdf_add_logo') !== false) {
        $wrongly_wired[] = $name;
    }
}
check('skipped reports have no logo call', empty($wrongly_wired));

echo $failures === 0 ? "\nALL PASSED\n" : "\n$failures FAILED\n";
exit($failures === 0 ? 0 : 1);
