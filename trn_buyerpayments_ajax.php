<?php
/* BEAVER debug logs: time of every step -> bp_debug.log (next to this file) and "_dbg" in every JSON reply.
   Keep until the live slowness is confirmed fixed and the user says to remove them. Never logs amounts or passwords. */
date_default_timezone_set('Asia/Manila');
$bpa_t0 = microtime(true);
$bpa_steps = array();
define('BPA_LOG', __DIR__ . '/bp_debug.log');
define('BPA_REQ', substr(uniqid(), -6));
function bpa_dbg($msg)
{
    global $bpa_t0, $bpa_steps;
    $ms = (int)round((microtime(true) - $bpa_t0) * 1000);
    $bpa_steps[] = '+' . $ms . 'ms ' . $msg;
    @file_put_contents(BPA_LOG, date('Y-m-d H:i:s') . ' [' . BPA_REQ . '] +' . $ms . 'ms ' . $msg . "\n", FILE_APPEND | LOCK_EX);
}
function bpa_dbg_post($key)
{
    return isset($_POST[$key]) ? preg_replace('/[^A-Za-z0-9_\-]/', '', substr((string)$_POST[$key], 0, 30)) : '';
}
if (@filesize(BPA_LOG) > 2000000) {
    @unlink(BPA_LOG);
}
register_shutdown_function(function () {
    $e = error_get_last();
    $fatal = $e && in_array($e['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true);
    bpa_dbg('END peak_mem=' . round(memory_get_peak_usage(true) / 1048576, 1) . 'MB' .
            ($fatal ? ' FATAL: ' . $e['message'] . ' (line ' . $e['line'] . ')' : ''));
});
bpa_dbg('ARRIVE action=' . bpa_dbg_post('event_action') . ' cuscde=' . bpa_dbg_post('cuscde') . ' recid=' . bpa_dbg_post('recid'));

session_start();
bpa_dbg('session started');

require_once("resources/db_init.php");
require_once("resources/connect4.php");
require_once("resources/lx2.pdodb.php");
require_once("trn_buyerpayments_lib.php");
bpa_dbg('db connected');

header('Content-Type: application/json; charset=utf-8');

function bpa_respond($payload)
{
    bpa_dbg('respond');
    $payload['_dbg'] = $GLOBALS['bpa_steps'];
    echo json_encode($payload);
    exit;
}

function bpa_fail($msg, $extra = array())
{
    bpa_respond(array('status' => 0, 'msg' => $msg) + $extra);
}

function bpa_post($key, $default = '')
{
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : $default;
}

// docnums[] posted as an array -> unique non-empty strings
function bpa_post_list($key)
{
    $out = array();
    foreach (isset($_POST[$key]) && is_array($_POST[$key]) ? $_POST[$key] : array() as $v) {
        $v = trim((string)$v);
        if ($v !== '') {
            $out[$v] = true;
        }
    }
    return array_keys($out);
}

if (!isset($_SESSION['userdesc']) || !isset($_SESSION['usercode'])) {
    bpa_fail('Your session has expired. Please log in again.');
}
// Only reads the session from here on: unlock it so this shop's other requests (and other tabs) never wait for this one
session_write_close();
bpa_dbg('session released');

function bpa_log($link, $activity, $remarks)
{
    $user = $_SESSION['userdesc'];
    PDO_UserActivityLog($link, $user, '', date('Y-m-d H:i:s'), 'SHOP PAYMENTS', $activity,
        useractivitylog_get_session_fullname($link), $remarks, 0, '', '', '', '', $user, '', '');
}

function bpa_describe($p)
{
    $methods = bp_methods();
    $d = $methods[$p['method']] . ' ' . number_format((float)$p['amount'], 2) . ' for customer ' . $p['cuscde'] . ' dated ' . $p['pay_date'];
    if ($p['method'] === 'CHEQUE') {
        $d .= ' (Chq ' . $p['bank_name'] . ' #' . $p['cheque_no'] . ', ' . $p['status'] . ')';
    }
    return $d;
}

function bpa_payment_out($p)
{
    return array(
        'recid' => (int)$p['recid'], 'cuscde' => $p['cuscde'], 'pay_date' => substr((string)$p['pay_date'], 0, 10),
        'amount' => bp_money($p['amount']), 'method' => $p['method'], 'status' => $p['status'],
        'reference_no' => (string)$p['reference_no'], 'bank_name' => (string)$p['bank_name'], 'cheque_no' => (string)$p['cheque_no'],
        'cheque_date' => $p['cheque_date'] ? substr($p['cheque_date'], 0, 10) : '',
        'for_deposit_date' => $p['for_deposit_date'] ? substr($p['for_deposit_date'], 0, 10) : '',
        'cleared_date' => $p['cleared_date'] ? substr($p['cleared_date'], 0, 10) : '',
        'returned_date' => $p['returned_date'] ? substr($p['returned_date'], 0, 10) : '',
        'remarks' => (string)$p['remarks'],
    );
}

// one page of a customer's payments (History tab), newest first, filtered / searched
function bpa_payments_page($link, $cuscde)
{
    $page = bp_payment_page(bp_customer_payments($link, $cuscde), bpa_post('filter', 'All'), bpa_post('q'),
                            (int)bpa_post('pageno', '1'), bpa_post('page_action', 'first_p'));
    $page['rows'] = array_map('bpa_payment_out', $page['rows']);
    return array('status' => 1) + $page;
}

try {
    $perm = bp_page_permissions($link, 'trn_buyerpayments.php');
    bpa_dbg('permissions checked');
    if ($perm['view'] !== 1) {
        bpa_fail('You do not have access to Shop Payments.');
    }
    $action = bpa_post('event_action');
    $today = date('Y-m-d');
    $usercode = $_SESSION['usercode'];

    // RYU customer list (paged like trn_salesfile1) + KPI totals
    if ($action === 'list') {
        $page_action = bpa_post('page_action', 'same');
        $data = bp_fetch_customers($link, bpa_post('search'), bpa_post('status', 'All'), bpa_post('sort', 'outstanding'),
                               (int)bpa_post('pageno', '1'), $page_action);
        bpa_dbg('list: page rows=' . count($data['rows']) . ' of ' . $data['totalrec']);
        // totals scan every RYU customer: only recompute on load / search / after a change, not on every page click
        $data['totals'] = in_array($page_action, array('first_p', 'search', 'same'), true) ? bp_fetch_totals($link) : null;
        bpa_dbg('list: totals done');
        bpa_respond(array('status' => 1) + $data);
    }

    // customer picker for the payment form: RYU customers only
    if ($action === 'customer_search') {
        bpa_respond(array('status' => 1, 'rows' => bp_search_customers($link, bpa_post('q'))));
    }

    // one customer: summary (SQL totals). with_payments=1 (History pop-up) also sends the first Payments page, in the same request.
    // Sales records are loaded page by page with 'drs', only when that tab is open.
    if ($action === 'customer') {
        $cuscde = bpa_post('cuscde');
        $name = bp_customer_name($link, $cuscde);
        if ($name === null) {
            bpa_fail('Shop not found.');
        }
        $summary = bp_customer_summary($link, $cuscde);
        bpa_dbg('customer: summary dr_count=' . $summary['summary']['dr_count'] . ' payments=' . $summary['payment_count']);
        $out = array('status' => 1, 'cuscde' => $cuscde, 'cusdsc' => $name,
                     'summary' => $summary['summary'], 'payment_count' => $summary['payment_count']);
        if (bpa_post('with_payments') === '1') {
            $out['pays'] = bpa_payments_page($link, $cuscde);
        }
        bpa_respond($out);
    }

    if ($action === 'payments') {
        bpa_respond(bpa_payments_page($link, bpa_post('cuscde')));
    }

    // Sales records tab: one page of a customer's sales records; Paid rows can be ticked to set them Unpaid / Void
    if ($action === 'drs') {
        $cuscde = bpa_post('cuscde');
        $paid_by = array();     // payment recid => "Cash 11/28/2026"
        $methods = bp_methods();
        foreach (bp_customer_payments($link, $cuscde) as $p) {
            $paid_by[(int)$p['recid']] = $methods[$p['method']] . ' ' . date('m/d/Y', strtotime($p['pay_date']));
        }
        $rows = bp_record_rows(bp_customer_sales($link, $cuscde), bp_customer_marks($link, $cuscde));
        foreach ($rows as &$r) {
            $r['paid_by'] = isset($paid_by[$r['payment_recid']]) ? $paid_by[$r['payment_recid']] : '';
        }
        unset($r);
        $tickable = function ($r) { return $r['state'] === 'paid'; };
        $page = bp_dr_page($rows, bpa_post('filter', 'auto'), bpa_post('q'),
                           (int)bpa_post('pageno', '1'), bpa_post('page_action', 'first_p'), BP_PAGE_SIZE, $tickable);
        bpa_dbg('drs: page built, sel_ids=' . count($page['sel_ids']));
        bpa_respond(array('status' => 1) + $page);
    }

    // Add/Edit Payment form: the shop's sales records to tick (recid = payment being edited, its records come back ticked)
    if ($action === 'records') {
        $cuscde = bpa_post('cuscde');
        $edit_recid = (int)bpa_post('recid', '0');
        if ($edit_recid > 0) {
            $existing = bp_fetch_payment($link, $edit_recid);
            if (!$existing) {
                bpa_fail('Payment not found.');
            }
            $cuscde = $existing['cuscde'];
        }
        if (bp_customer_name($link, $cuscde) === null) {
            bpa_fail('Shop not found.');
        }
        $page = bp_payment_records($link, $cuscde, $edit_recid, 10, (int)bpa_post('pv_pageno', '1'),
                                   bpa_post('pv_page_action', 'first_p'), bpa_post('pv_filter', 'auto'), bpa_post('pv_q'));
        bpa_dbg('records: page built, sel_ids=' . count($page['sel_ids']));
        bpa_respond(array('status' => 1) + $page);
    }

    // Sales records tab: set ticked Paid records back to Unpaid, or Void the mark
    if ($action === 'unmark') {
        if ($perm['edit'] !== 1) {
            bpa_fail('You do not have permission to change paid records.');
        }
        $cuscde = bpa_post('cuscde');
        $status = bpa_post('mark_status');
        if (bp_customer_name($link, $cuscde) === null) {
            bpa_fail('Shop not found.');
        }
        if ($status !== 'UNPAID' && $status !== 'VOID') {
            bpa_fail('Unknown status.');
        }
        $changed = bp_set_marks($link, $cuscde, bpa_post_list('docnums'), $status, $usercode, date('Y-m-d H:i:s'));
        if (!$changed) {
            bpa_fail('None of the ticked records are marked paid any more. Please reload the list.');
        }
        bpa_log($link, 'edit', ($status === 'VOID' ? 'Voided' : 'Marked unpaid') . ' paid mark of ' . count($changed) . ' record(s) for customer ' . $cuscde . ': ' . implode(', ', $changed));
        bpa_respond(array('status' => 1, 'count' => count($changed),
                          'msg' => count($changed) . ' record' . (count($changed) === 1 ? '' : 's') . ($status === 'VOID' ? ' voided.' : ' set back to unpaid.')));
    }

    if ($action === 'get_payment') {
        $p = bp_fetch_payment($link, (int)bpa_post('recid'));
        if (!$p) {
            bpa_fail('Payment not found.');
        }
        bpa_respond(array('status' => 1, 'payment' => bpa_payment_out($p), 'cusdsc' => bp_customer_name($link, $p['cuscde'])));
    }

    if ($action === 'save') {
        $recid = (int)bpa_post('recid', '0');
        $existing = null;
        if ($recid > 0) {
            if ($perm['edit'] !== 1) {
                bpa_fail('You do not have permission to edit payments.');
            }
            $existing = bp_fetch_payment($link, $recid);
            if (!$existing) {
                bpa_fail('Payment not found. It may have been deleted.');
            }
        } elseif ($perm['add'] !== 1) {
            bpa_fail('You do not have permission to add payments.');
        }

        $res = bp_validate_payment($link, $_POST, $today, $existing);
        bpa_dbg('save: validated, ticked docnums=' . count(bpa_post_list('docnums')));
        if ($res['errors']) {
            bpa_fail('Please check the highlighted fields.', array('errors' => $res['errors']));
        }
        $v = $res['value'];
        if (bpa_post('confirm_dup') !== '1' && bp_possible_duplicate($link, $v, $recid)) {
            bpa_fail('A ' . bp_methods()[$v['method']] . ' payment of ' . number_format($v['amount'], 2) . ' on ' . date('m/d/Y', strtotime($v['pay_date'])) .
                     ' with the same reference is already recorded for this shop. Save it again anyway?', array('needs_confirm' => 1));
        }
        $links = null;
        try {
            $new_id = bp_save_payment($link, $v, $usercode, $today, $existing, bpa_post_list('docnums'), $links);
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                bpa_fail('This cheque is already recorded for this shop.', array('errors' => array('cheque_no' => 'This cheque is already recorded for this shop.')));
            }
            throw $ex;
        }
        bpa_dbg('save: saved #' . $new_id . ', ticked=' . count($links['ticked']) . ' unticked=' . count($links['unticked']));
        $saved = bp_fetch_payment($link, $new_id);
        $marked = ($links['ticked'] ? '; marked paid: ' . implode(', ', $links['ticked']) : '')
                . ($links['unticked'] ? '; set back to unpaid: ' . implode(', ', $links['unticked']) : '');
        if ($existing) {
            bpa_log($link, 'edit', 'Edited payment #' . $new_id . ': ' . bpa_describe($existing) . ' -> ' . bpa_describe($saved) . $marked);
        } else {
            bpa_log($link, 'add', 'Added payment #' . $new_id . ': ' . bpa_describe($saved) . $marked);
        }
        bpa_respond(array('status' => 1, 'msg' => 'Payment saved.', 'payment' => bpa_payment_out($saved),
                          'ticked' => count($links['ticked']), 'unticked' => count($links['unticked'])));
    }

    if ($action === 'set_status') {
        if ($perm['edit'] !== 1) {
            bpa_fail('You do not have permission to change cheque status.');
        }
        $p = bp_fetch_payment($link, (int)bpa_post('recid'));
        $status = bpa_post('status');
        $statuses = bp_cheque_statuses();
        if (!$p || $p['method'] !== 'CHEQUE') {
            bpa_fail('Cheque not found.');
        }
        if (!isset($statuses[$status])) {
            bpa_fail('Unknown cheque status.');
        }
        // For Deposit / Cleared / Bounced / Closed Account: the date the user picked (may be earlier than today if encoded late)
        $date = bpa_post('status_date');
        $err = bp_status_date_error($status, $date, $today);
        if ($err !== null) {
            bpa_fail($err, array('errors' => array('status_date' => $err)));
        }
        $date = bp_status_date_label($status) !== '' ? $date : null;
        bp_set_cheque_status($link, $p, $status, $usercode, $today, $date);
        bpa_log($link, 'edit', 'Cheque status #' . $p['recid'] . ' (' . $p['bank_name'] . ' #' . $p['cheque_no'] . ', ' .
                number_format((float)$p['amount'], 2) . ', customer ' . $p['cuscde'] . '): ' . $p['status'] . ' -> ' . $status .
                ($date ? ' on ' . $date : ''));
        bpa_respond(array('status' => 1, 'msg' => 'Cheque status updated.'));
    }

    if ($action === 'delete') {
        if ($perm['delete'] !== 1) {
            bpa_fail('You do not have permission to delete payments.');
        }
        $p = bp_fetch_payment($link, (int)bpa_post('recid'));
        if (!$p) {
            bpa_fail('Payment not found. It may have been deleted already.');
        }
        $unticked = bp_delete_payment($link, $p, $usercode);
        bpa_log($link, 'delete', 'Deleted payment #' . $p['recid'] . ': ' . bpa_describe($p) .
                ($unticked ? '; set back to unpaid: ' . implode(', ', $unticked) : ''));
        bpa_respond(array('status' => 1, 'msg' => 'Payment deleted.'));
    }

    bpa_fail('Invalid action.');
} catch (Exception $e) {
    if (isset($link) && $link->inTransaction()) {
        $link->rollBack();
    }
    error_log('trn_buyerpayments_ajax: ' . $e->getMessage());
    bpa_dbg('EXCEPTION ' . preg_replace('/\s+/', ' ', substr($e->getMessage(), 0, 300)));
    bpa_fail('Something went wrong. Nothing was saved. Please try again.');
}
