<?php
/**
 * Item unit cost rule (same as Sales Costing report, trndate_rep_sales_cost.php):
 *   1. The item's "Cost" price in mf_salesitemprice (price type from mf_salespricetype).
 *   2. If missing or 0: untprc of the item's latest purchase (PUR) line dated <= today
 *      with the SAME unit of measure (unmcde). Latest = latest trndte, then highest recid.
 */

/**
 * Loads both cost lookups for the given item codes.
 * Returns array($cost_cache, $pur_cost_cache):
 *   $cost_cache     itmcde => Cost price
 *   $pur_cost_cache "itmcde|unmcde" => latest purchase untprc
 */
function get_item_cost_caches($link, $itmcdes)
{
    $cost_cache = array();
    $pur_cost_cache = array();
    $item_list = array_values(array_unique(array_filter(array_map('strval', $itmcdes), 'strlen')));

    // Chunked to keep placeholder counts small when every item is requested
    foreach (array_chunk($item_list, 500) as $chunk) {
        $placeholders = implode(',', array_fill(0, count($chunk), '?'));

        $cost_query = "SELECT sip.itmcde, sip.price
            FROM mf_salesitemprice sip
            WHERE sip.salesprice_id = (SELECT salesprice_id FROM mf_salespricetype WHERE salesprice_desc = 'Cost' LIMIT 1)
            AND sip.itmcde IN ($placeholders)";
        $stmt_cost = $link->prepare($cost_query);
        $stmt_cost->execute($chunk);
        $cost_cache += $stmt_cost->fetchAll(PDO::FETCH_KEY_PAIR);

        $no_cost_items = array();
        foreach ($chunk as $itm) {
            if (empty($cost_cache[$itm]) || (float)$cost_cache[$itm] == 0) {
                $no_cost_items[] = $itm;
            }
        }
        if (empty($no_cost_items)) {
            continue;
        }

        $pur_placeholders = implode(',', array_fill(0, count($no_cost_items), '?'));
        $pur_cost_query = "SELECT t2.itmcde, t2.unmcde, t2.untprc
            FROM tranfile2 t2
            INNER JOIN tranfile1 t1 ON t1.docnum = t2.docnum
            WHERE t1.trncde = 'PUR' AND t1.trndte <= ? AND t2.itmcde IN ($pur_placeholders)
            ORDER BY t1.trndte DESC, t2.recid DESC";
        $stmt_pur_cost = $link->prepare($pur_cost_query);
        $stmt_pur_cost->execute(array_merge(array(date('Y-m-d')), $no_cost_items));
        while ($pur_row = $stmt_pur_cost->fetch(PDO::FETCH_ASSOC)) {
            $pur_cost_key = $pur_row['itmcde'] . '|' . $pur_row['unmcde'];
            if (!isset($pur_cost_cache[$pur_cost_key])) {
                $pur_cost_cache[$pur_cost_key] = (float)$pur_row['untprc'];
            }
        }
    }

    return array($cost_cache, $pur_cost_cache);
}

/**
 * Unit cost for one item + unit of measure: Cost price, else latest purchase untprc, else 0.
 */
function resolve_item_unit_cost($cost_cache, $pur_cost_cache, $itmcde, $unmcde)
{
    $unit_cost = isset($cost_cache[$itmcde]) ? (float)$cost_cache[$itmcde] : 0;
    $pur_cost_key = $itmcde . '|' . $unmcde;
    if ($unit_cost == 0 && isset($pur_cost_cache[$pur_cost_key])) {
        $unit_cost = $pur_cost_cache[$pur_cost_key];
    }
    return $unit_cost;
}
