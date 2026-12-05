<?php
// 15,000-record cap for PDF / xls exports.
// Bigger exports time out on the live server, so they are refused with a message asking for more filters.
// js/pdf_export.js shows that message on the report page (it reads the X-Export-Error header).

const PDF_EXPORT_MAX_ROWS = 15000;

// '' when the export can run, otherwise the message for the user.
function pdf_export_limit_message($count)
{
    if ($count <= PDF_EXPORT_MAX_ROWS) {
        return '';
    }
    return 'Too many records to export (' . number_format($count) . '). The limit is '
        . number_format(PDF_EXPORT_MAX_ROWS) . ' records. Please add more filters (e.g. a shorter date range) and try again.';
}

// Stops the export when $count is over the limit. Call it before anything is drawn,
// e.g. pdf_export_check($stmt_main->rowCount()) right after the main query runs (queries are buffered).
function pdf_export_check($count)
{
    $message = pdf_export_limit_message($count);
    if ($message === '') {
        return;
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(422);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Export-Error: ' . rawurlencode($message));
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Export not generated</title></head>"
        . "<body style='font-family:Arial,sans-serif;padding:40px'>"
        . "<h3 style='color:#b02a37'>Export not generated</h3>"
        . '<p>' . htmlspecialchars($message) . '</p>'
        . '<p>You can close this tab and adjust the filters.</p></body></html>';
    exit;
}

// For reports that load their lines in parts (header rows, then detail rows per document / item):
// adds $count to the running total and stops the export once the total passes the limit.
function pdf_export_add_rows($count)
{
    static $total = 0;
    $total += $count;
    pdf_export_check($total);
}
