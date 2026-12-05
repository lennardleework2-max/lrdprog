// Tests for the response handling in js/pdf_export.js (no browser needed).
// Run: node --test tests/pdf_export.test.js
const test = require('node:test');
const assert = require('node:assert/strict');
const { pdf_export_result, pdf_export_filename, pdf_export_text_message } = require('../js/pdf_export.js');

test('a PDF answer opens in a new tab', () => {
    assert.deepEqual(pdf_export_result(200, 'application/pdf', 'inline; filename=file.pdf', null), { action: 'open' });
});

test('an xls attachment downloads under the server file name', () => {
    assert.deepEqual(
        pdf_export_result(200, 'application/download', 'attachment; filename=123abc.xls', null),
        { action: 'download', filename: '123abc.xls' }
    );
});

test('over the 15,000 limit: the server message is shown', () => {
    const message = 'Too many records to export (23,412). The limit is 15,000 records. Please add more filters (e.g. a shorter date range) and try again.';
    const result = pdf_export_result(422, 'text/html', null, encodeURIComponent(message));
    assert.equal(result.action, 'error');
    assert.equal(result.message, message);
});

test('503 / timeout from the host: asks for more filters with the status', () => {
    const result = pdf_export_result(503, 'text/html', null, null);
    assert.equal(result.action, 'error');
    assert.match(result.message, /HTTP 503/);
    assert.match(result.message, /add more filters/);
});

test('a 200 HTML page (e.g. "no records") is read and shown as text', () => {
    assert.deepEqual(pdf_export_result(200, 'text/html; charset=UTF-8', null, null), { action: 'text' });
    assert.equal(pdf_export_text_message('<h3>Export not generated</h3><p>No records &nbsp;found.</p>'), 'Export not generated No records found.');
});

test('an empty answer gets the generic message', () => {
    assert.match(pdf_export_text_message('   '), /could not be generated/);
});

test('file names: quoted, unquoted and missing', () => {
    assert.equal(pdf_export_filename('attachment; filename="Critical Inventory.xlsx"'), 'Critical Inventory.xlsx');
    assert.equal(pdf_export_filename('attachment; filename=report.xls'), 'report.xls');
    assert.equal(pdf_export_filename(null), 'export');
});
