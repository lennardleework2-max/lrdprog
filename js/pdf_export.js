/*
 * Background PDF / xls export with a green loading box on the report page.
 * Usage (instead of form.submit()):  pdf_export(document.forms.myforms);
 * The form's action / method / fields are sent as-is; the finished PDF opens in a new tab
 * (or an "Open PDF" button appears if the browser blocks it), xls files download, and
 * errors (over the 15,000-record limit, 503, timeout) show in red instead of a broken tab.
 */
(function (global) {
    'use strict';

    var RETRY_HINT = 'Please add more filters (e.g. a shorter date range) and try again.';

    // ---- pure helpers (tested in tests/pdf_export.test.js) ----------------------------------

    // What to do with the server's answer: open | download | text (read body, show it) | error.
    function pdf_export_result(status, contentType, disposition, errorHeader) {
        if (errorHeader) {
            var message = errorHeader;
            try { message = decodeURIComponent(errorHeader); } catch (e) { /* keep raw */ }
            return { action: 'error', message: message };
        }
        if (status >= 200 && status < 300) {
            if (/attachment/i.test(disposition || '')) {
                return { action: 'download', filename: pdf_export_filename(disposition) };
            }
            if (/application\/pdf/i.test(contentType || '')) {
                return { action: 'open' };
            }
            return { action: 'text' };
        }
        return {
            action: 'error',
            message: 'The server took too long to respond or failed (HTTP ' + status + '). ' + RETRY_HINT
        };
    }

    // File name from a Content-Disposition header ("attachment; filename=x.xls" or filename="x.xls").
    function pdf_export_filename(disposition) {
        var match = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(disposition || '');
        return match ? decodeURIComponent(match[1].trim()) : 'export';
    }

    // Readable text of an HTML/plain answer (e.g. a "no records" page), or a generic message.
    function pdf_export_text_message(body) {
        var text = String(body || '')
            .replace(/<(script|style)[\s\S]*?<\/\1>/gi, ' ')
            .replace(/<[^>]+>/g, ' ')
            .replace(/&nbsp;/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
        if (text === '') {
            return 'The export could not be generated. ' + RETRY_HINT;
        }
        return text.length > 300 ? text.slice(0, 300) + '...' : text;
    }

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = {
            pdf_export_result: pdf_export_result,
            pdf_export_filename: pdf_export_filename,
            pdf_export_text_message: pdf_export_text_message
        };
        return;
    }

    // ---- loading box (same look as the gen_dashboard.php loader) ------------------------------

    var CSS = ''
        + '.pdf-export-loading{display:none;position:fixed;top:1rem;left:50%;transform:translateX(-50%);width:min(560px,calc(100vw - 2rem));z-index:2000;background:#fff;border:1px solid rgba(33,37,41,.1);border-radius:.95rem;padding:.9rem 1rem;box-shadow:0 12px 24px rgba(33,37,41,.12);text-align:left}'
        + '.pdf-export-loading.active{display:block}'
        + '.pdf-export-loading-label{display:flex;align-items:center;gap:.55rem;font-weight:700;color:#212529}'
        + '.pdf-export-loading-percent{margin-left:auto;min-width:3rem;text-align:right;font-weight:700;color:#198754;font-size:.95rem}'
        + '.pdf-export-loading-bar{height:.5rem;border-radius:999px;overflow:hidden;background:#e5e7eb;margin-top:.55rem}'
        + '.pdf-export-loading-bar span{display:block;width:0;height:100%;background:linear-gradient(90deg,#198754 0%,#20c997 100%);border-radius:999px;transition:width .15s ease-out}'
        + '.pdf-export-loading-message{margin-top:.5rem;font-size:.85rem;color:#6b7280;font-weight:500;min-height:1.2em;transition:opacity .3s ease}'
        + '.pdf-export-loading .pdf-export-done{color:#198754}'
        + '.pdf-export-loading .pdf-export-error{color:#b02a37}'
        + '.pdf-export-close{margin-left:.5rem;border:0;background:none;font-size:1.2rem;line-height:1;color:#6b7280}'
        + '.pdf-export-hidden{display:none!important}';

    var MESSAGES = ['Gathering the records...', 'Building your file...', 'Large reports can take a minute...', 'Almost ready...', 'Just a little more...'];

    var ui = null;
    var busy = false;
    var progress = 0;
    var progressTimer = null;
    var messageTimer = null;
    var hideTimer = null;
    var readyUrl = null;

    function build_ui() {
        if (ui) {
            return ui;
        }
        var style = document.createElement('style');
        style.textContent = CSS;
        document.head.appendChild(style);

        var box = document.createElement('div');
        box.className = 'pdf-export-loading';
        box.setAttribute('role', 'status');
        box.setAttribute('aria-live', 'polite');
        box.innerHTML = ''
            + '<div class="pdf-export-loading-label">'
            + '<i class="fas fa-sync-alt fa-spin" data-el="icon"></i>'
            + '<span data-el="title"></span>'
            + '<span class="pdf-export-loading-percent" data-el="percent">0%</span>'
            + '<button type="button" class="pdf-export-close pdf-export-hidden" data-el="close" aria-label="Close">&times;</button>'
            + '</div>'
            + '<div class="pdf-export-loading-bar" data-el="bar"><span data-el="fill"></span></div>'
            + '<div class="pdf-export-loading-message" data-el="message"></div>'
            + '<div class="mt-2 pdf-export-hidden" data-el="openWrap">'
            + '<button type="button" class="btn btn-success btn-sm fw-bold" data-el="open"><i class="fas fa-file-pdf me-1"></i> Open PDF</button>'
            + '<div class="small text-muted mt-1">Your browser blocked the new tab. Allow pop-ups for this site to open PDFs automatically.</div>'
            + '</div>';
        document.body.appendChild(box);

        ui = { box: box };
        box.querySelectorAll('[data-el]').forEach(function (el) {
            ui[el.getAttribute('data-el')] = el;
        });
        ui.close.addEventListener('click', hide);
        ui.open.addEventListener('click', function () {
            window.open(readyUrl, '_blank');
            hide();
        });
        return ui;
    }

    function show(el, visible) {
        el.classList.toggle('pdf-export-hidden', !visible);
    }

    function hide() {
        if (ui) {
            ui.box.classList.remove('active');
        }
    }

    function set_progress(value) {
        progress = Math.min(100, Math.max(0, value));
        ui.fill.style.width = progress + '%';
        ui.percent.textContent = Math.round(progress) + '%';
    }

    function stop_timers() {
        clearInterval(progressTimer);
        clearInterval(messageTimer);
        clearTimeout(hideTimer);
    }

    // same creeping progress as the dashboard: slows down and waits at 98% until the file arrives
    function start(kind) {
        build_ui();
        stop_timers();
        ui.box.classList.add('active');
        ui.icon.className = 'fas fa-sync-alt fa-spin';
        ui.title.textContent = kind === 'xls' ? 'Generating Excel file...' : 'Generating PDF...';
        ui.title.className = '';
        ui.message.className = 'pdf-export-loading-message';
        show(ui.percent, true);
        show(ui.bar, true);
        show(ui.close, false);
        show(ui.openWrap, false);
        set_progress(0);

        var index = 0;
        ui.message.textContent = MESSAGES[0];
        messageTimer = setInterval(function () {
            index = (index + 1) % MESSAGES.length;
            ui.message.style.opacity = '0';
            setTimeout(function () {
                ui.message.textContent = MESSAGES[index];
                ui.message.style.opacity = '1';
            }, 150);
        }, 3000);
        progressTimer = setInterval(function () {
            var step = progress < 20 ? 0.8 : progress < 40 ? 0.6 : progress < 60 ? 0.5 : progress < 75 ? 0.4
                : progress < 85 ? 0.3 : progress < 95 ? 0.15 : 0.08;
            set_progress(Math.min(98, progress + step));
        }, 100);
    }

    function finish(title) {
        stop_timers();
        set_progress(100);
        ui.icon.className = 'fas fa-check-circle pdf-export-done';
        ui.title.textContent = title;
        ui.title.className = 'pdf-export-done';
        ui.message.textContent = '';
    }

    function done(title) {
        finish(title);
        hideTimer = setTimeout(hide, 3000);
    }

    function ready_blocked(url) {
        finish('Your PDF is ready');
        readyUrl = url;
        show(ui.openWrap, true);
        show(ui.close, true);
    }

    function fail(message) {
        stop_timers();
        ui.icon.className = 'fas fa-exclamation-circle pdf-export-error';
        ui.title.textContent = 'Export not generated';
        ui.title.className = 'pdf-export-error';
        show(ui.percent, false);
        show(ui.bar, false);
        show(ui.close, true);
        ui.message.className = 'pdf-export-loading-message pdf-export-error';
        ui.message.textContent = message;
    }

    // disables the form's buttons while the export runs (keeps buttons that were already disabled)
    function lock_buttons(form, locked) {
        form.querySelectorAll('button, input[type=button], input[type=submit]').forEach(function (btn) {
            if (locked) {
                btn.setAttribute('data-pdf-export-was', btn.disabled ? '1' : '0');
                btn.disabled = true;
            } else if (btn.hasAttribute('data-pdf-export-was')) {
                btn.disabled = btn.getAttribute('data-pdf-export-was') === '1';
                btn.removeAttribute('data-pdf-export-was');
            }
        });
    }

    function handle_response(response) {
        var result = pdf_export_result(
            response.status,
            response.headers.get('Content-Type'),
            response.headers.get('Content-Disposition'),
            response.headers.get('X-Export-Error')
        );
        if (result.action === 'error') {
            fail(result.message);
            return null;
        }
        if (result.action === 'text') {
            return response.text().then(function (body) {
                fail(pdf_export_text_message(body));
            });
        }
        return response.blob().then(function (blob) {
            var url = URL.createObjectURL(blob);
            if (result.action === 'download') {
                var link = document.createElement('a');
                link.href = url;
                link.download = result.filename;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(function () { URL.revokeObjectURL(url); }, 60000);
                done('Excel file downloaded');
                return;
            }
            var tab = window.open(url, '_blank');
            if (tab) {
                done('PDF opened in a new tab');
            } else {
                ready_blocked(url);
            }
        });
    }

    // kind: 'pdf' or 'xls'; defaults to xls when the form asks for the tab / xlsx output
    function pdf_export(form, kind) {
        if (busy) {
            return;
        }
        if (!kind) {
            var type = form.querySelector('[name=txt_output_type]');
            kind = type && /^(tab|xlsx?)$/i.test(type.value) ? 'xls' : 'pdf';
        }
        var method = (form.getAttribute('method') || form.method || 'post').toUpperCase();
        var url = form.action;
        var options = { method: method, credentials: 'same-origin' };
        if (method === 'GET') {
            var query = new URLSearchParams(new FormData(form)).toString();
            url += (url.indexOf('?') === -1 ? '?' : '&') + query;
        } else {
            options.body = new FormData(form);
        }
        pdf_export_url(url, kind, options, form);
    }

    // for exports opened by URL instead of a form (e.g. links); options default to a GET request
    function pdf_export_url(url, kind, options, form) {
        if (busy) {
            return;
        }
        busy = true;
        start(kind || 'pdf');
        if (form) {
            lock_buttons(form, true);
        }
        fetch(url, options || { credentials: 'same-origin' })
            .then(handle_response)
            .catch(function () {
                fail('Could not reach the server, or it took too long to respond. ' + RETRY_HINT);
            })
            .then(function () {
                busy = false;
                if (form) {
                    lock_buttons(form, false);
                }
            });
    }

    global.pdf_export = pdf_export;
    global.pdf_export_url = pdf_export_url;
})(typeof window !== 'undefined' ? window : this);
