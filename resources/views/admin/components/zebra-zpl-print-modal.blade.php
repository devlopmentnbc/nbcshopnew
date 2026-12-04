{{--
    Zebra ZPL Waybill Printer
    -------------------------
    Fetches the Citypak 4x6 waybill PDF, renders it in the browser with PDF.js,
    converts every page to a 1-bit ^GFA graphic (ZPL) and sends it to a Zebra
    printer through Zebra Browser Print (local service on the packing PC).

    Usage: @include('admin.components.zebra-zpl-print-modal', ['zplPdfUrl' => $url, 'zplFileName' => 'waybill'])
--}}
<style>
    #zebraZplModal { position: fixed; inset: 0; z-index: 9999; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(15, 23, 42, .6); overflow-y: auto; font-family: inherit; }
    #zebraZplModal.zz-open { display: flex; }
    #zebraZplModal .zz-panel { position: relative; width: 100%; max-width: 760px; background: #fff; color: #0f172a; border-radius: 16px; padding: 22px; box-shadow: 0 25px 50px -12px rgba(0,0,0,.35); max-height: calc(100vh - 32px); overflow-y: auto; }
    #zebraZplModal .zz-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; border-bottom: 1px solid #f1f5f9; padding-bottom: 14px; margin-bottom: 16px; }
    #zebraZplModal .zz-head-left { display: flex; align-items: center; gap: 12px; }
    #zebraZplModal .zz-icon { display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 12px; background: #f1f5f9; color: #334155; flex-shrink: 0; }
    #zebraZplModal .zz-title { margin: 0; font-size: 17px; font-weight: 700; line-height: 1.3; }
    #zebraZplModal .zz-sub { margin: 2px 0 0; font-size: 12px; color: #64748b; }
    #zebraZplModal .zz-x { border: 0; background: transparent; color: #94a3b8; padding: 6px; border-radius: 8px; cursor: pointer; }
    #zebraZplModal .zz-x:hover { background: #f1f5f9; color: #475569; }
    #zebraZplModal .zz-body { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
    @media (max-width: 680px) { #zebraZplModal .zz-body { grid-template-columns: 1fr; } }
    #zebraZplModal .zz-preview { display: flex; align-items: flex-start; justify-content: center; border: 1px solid #e2e8f0; background: #f8fafc; border-radius: 10px; padding: 8px; min-height: 320px; }
    #zebraZplModal .zz-preview canvas { width: 100%; max-width: 280px; border: 1px solid #e2e8f0; background: #fff; margin: 0 auto 6px; display: block; }
    #zebraZplModal .zz-empty { font-size: 12px; color: #94a3b8; padding-top: 140px; text-align: center; }
    #zebraZplModal .zz-field { margin-bottom: 12px; }
    #zebraZplModal .zz-label { display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 4px; }
    #zebraZplModal .zz-input { height: 36px; width: 100%; box-sizing: border-box; border: 1px solid #e2e8f0; background: #f8fafc; border-radius: 8px; padding: 0 8px; font-size: 13px; color: #1e293b; outline: none; }
    #zebraZplModal .zz-input:focus { border-color: #94a3b8; background: #fff; }
    #zebraZplModal .zz-row { display: flex; gap: 8px; }
    #zebraZplModal .zz-grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    #zebraZplModal .zz-btn-icon { height: 36px; width: 38px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border: 1px solid #e2e8f0; background: #fff; border-radius: 8px; color: #475569; cursor: pointer; }
    #zebraZplModal .zz-btn-icon:hover { background: #f1f5f9; }
    #zebraZplModal .zz-hint { font-size: 11px; color: #94a3b8; margin: 4px 0 0; line-height: 1.4; }
    #zebraZplModal .zz-hint a { color: #64748b; text-decoration: underline; }
    #zebraZplModal .zz-status { border: 1px solid #e2e8f0; background: #f8fafc; border-radius: 8px; padding: 8px 10px; font-size: 12px; color: #475569; margin-bottom: 12px; }
    #zebraZplModal .zz-actions { display: flex; gap: 8px; }
    #zebraZplModal .zz-btn { height: 38px; display: flex; align-items: center; justify-content: center; gap: 6px; border-radius: 8px; padding: 0 14px; font-size: 13px; font-weight: 600; cursor: pointer; border: 1px solid transparent; }
    #zebraZplModal .zz-btn-primary { flex: 1; background: #2563eb; color: #fff; }
    #zebraZplModal .zz-btn-primary:hover { background: #1d4ed8; }
    #zebraZplModal .zz-btn-primary:disabled { opacity: .6; cursor: wait; }
    #zebraZplModal .zz-btn-ghost { background: #fff; color: #334155; border-color: #e2e8f0; }
    #zebraZplModal .zz-btn-ghost:hover { background: #f1f5f9; }
    #zebraZplModal input[type=range] { width: 100%; }
    #zebraZplModal svg { width: 16px; height: 16px; }
    #zebraZplModal .zz-icon svg { width: 20px; height: 20px; }
</style>

<div id="zebraZplModal">
    <div class="zz-panel">
        <div class="zz-head">
            <div class="zz-head-left">
                <div class="zz-icon"><i data-lucide="printer"></i></div>
                <div>
                    <h3 class="zz-title">Print Waybill to Zebra (4x6 ZPL)</h3>
                    <p class="zz-sub">PDF is converted to ZPL in your browser and sent via Zebra Browser Print.</p>
                </div>
            </div>
            <button type="button" class="zz-x" onclick="ZebraZpl.close()" title="Close"><i data-lucide="x"></i></button>
        </div>

        <div class="zz-body">
            <div class="zz-preview">
                <div id="zplPreviewWrap" style="width:100%;">
                    <p class="zz-empty">Preview will appear here…</p>
                </div>
            </div>

            <div>
                <div class="zz-field">
                    <label class="zz-label">Printer</label>
                    <div class="zz-row">
                        <select id="zplPrinterSelect" class="zz-input"><option value="">Searching for printers…</option></select>
                        <button type="button" class="zz-btn-icon" onclick="ZebraZpl.discoverPrinters()" title="Refresh printers"><i data-lucide="refresh-cw"></i></button>
                    </div>
                </div>

                <div class="zz-field zz-grid2">
                    <div>
                        <label class="zz-label">Printer DPI</label>
                        <select id="zplDpi" class="zz-input">
                            <option value="203" selected>203 dpi</option>
                            <option value="300">300 dpi</option>
                        </select>
                    </div>
                    <div>
                        <label class="zz-label">Copies</label>
                        <input id="zplCopies" type="number" min="1" max="20" value="1" class="zz-input">
                    </div>
                </div>

                <div class="zz-field">
                    <label class="zz-label">Darkness threshold: <span id="zplThresholdVal" style="color:#94a3b8;">160</span></label>
                    <input id="zplThreshold" type="range" min="60" max="230" value="160">
                    <p class="zz-hint">Higher = darker print. Lower it if barcodes look bold or blurry.</p>
                </div>

                <div id="zplStatus" class="zz-status">Ready.</div>

                <div class="zz-actions">
                    <button type="button" id="zplPrintBtn" class="zz-btn zz-btn-primary" onclick="ZebraZpl.print()"><i data-lucide="printer"></i> Print to Zebra</button>
                    <button type="button" class="zz-btn zz-btn-ghost" onclick="ZebraZpl.download()" title="Download ZPL file"><i data-lucide="download"></i> .zpl</button>
                </div>
                <p class="zz-hint" style="margin-top:10px;">
                    Requires <a href="https://www.zebra.com/us/en/support-downloads/software/printer-software/browser-print.html" target="_blank" rel="noopener">Zebra Browser Print</a>
                    running on this computer. Without it, download the .zpl file and send it to the printer manually.
                </p>
            </div>
        </div>
    </div>
</div>


<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
window.ZebraZpl = (function () {
    var PDF_URL = @json($zplPdfUrl);
    var FILE_NAME = @json($zplFileName ?? 'waybill');
    var LABEL_IN = { w: 4, h: 6 };
    var BP_HOSTS = ['http://127.0.0.1:9100', 'https://127.0.0.1:9101'];

    var pdfDoc = null;   // cached PDF.js document
    var zpl = '';        // last generated ZPL
    var printers = [];   // Browser Print devices
    var bpHost = null;   // working Browser Print endpoint

    if (window.pdfjsLib) {
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    }

    function $(id) { return document.getElementById(id); }
    function status(msg, type) {
        var el = $('zplStatus');
        var colors = { ok: '#047857', err: '#b91c1c', info: '#475569' };
        el.style.color = colors[type || 'info'];
        el.textContent = msg;
    }

    /* ---------------- PDF -> 1-bit bitmap ---------------- */

    async function loadPdf() {
        if (pdfDoc) return pdfDoc;
        if (!window.pdfjsLib) throw new Error('PDF.js failed to load (check internet connection).');
        status('Downloading waybill PDF…');
        var res = await fetch(PDF_URL, { credentials: 'same-origin' });
        var type = res.headers.get('content-type') || '';
        if (!res.ok || type.indexOf('pdf') === -1) {
            var msg = 'Could not get waybill PDF (HTTP ' + res.status + ').';
            try { var j = await res.json(); if (j.message) msg = j.message; } catch (e) {}
            throw new Error(msg);
        }
        var data = new Uint8Array(await res.arrayBuffer());
        pdfDoc = await pdfjsLib.getDocument({ data: data }).promise;
        return pdfDoc;
    }

    // Render a PDF page onto a canvas sized exactly to the label in dots.
    async function renderPage(pageNo, dpi) {
        var page = await pdfDoc.getPage(pageNo);
        var dotsW = Math.round(LABEL_IN.w * dpi);
        dotsW = Math.ceil(dotsW / 8) * 8;          // ZPL rows are whole bytes
        var dotsH = Math.round(LABEL_IN.h * dpi);

        var base = page.getViewport({ scale: 1 });
        var landscape = base.width > base.height;  // rotate landscape PDFs to portrait
        var vp0 = page.getViewport({ scale: 1, rotation: landscape ? 90 : 0 });
        var scale = Math.min(dotsW / vp0.width, dotsH / vp0.height);
        var vp = page.getViewport({ scale: scale, rotation: landscape ? 90 : 0 });

        var canvas = document.createElement('canvas');
        canvas.width = dotsW;
        canvas.height = dotsH;
        var ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, dotsW, dotsH);

        var offX = Math.floor((dotsW - vp.width) / 2);
        var offY = Math.floor((dotsH - vp.height) / 2);
        await page.render({ canvasContext: ctx, viewport: vp, transform: [1, 0, 0, 1, offX, offY] }).promise;
        return canvas;
    }

    // Threshold canvas to monochrome; returns {bytes, bytesPerRow, rows} and repaints canvas as preview.
    function toMono(canvas, threshold) {
        var w = canvas.width, h = canvas.height;
        var ctx = canvas.getContext('2d');
        var img = ctx.getImageData(0, 0, w, h);
        var px = img.data;
        var bpr = w / 8;
        var bytes = new Uint8Array(bpr * h);

        for (var y = 0; y < h; y++) {
            for (var x = 0; x < w; x++) {
                var i = (y * w + x) * 4;
                var a = px[i + 3] / 255;
                var lum = (0.299 * px[i] + 0.587 * px[i + 1] + 0.114 * px[i + 2]) * a + 255 * (1 - a);
                var black = lum < threshold;
                if (black) bytes[y * bpr + (x >> 3)] |= (0x80 >> (x & 7));
                var v = black ? 0 : 255;
                px[i] = px[i + 1] = px[i + 2] = v; px[i + 3] = 255;
            }
        }
        ctx.putImageData(img, 0, 0);
        return { bytes: bytes, bytesPerRow: bpr, rows: h };
    }

    /* ---------------- ZPL ^GFA encoder (with ZPL ASCII compression) ---------------- */

    var HEX = '0123456789ABCDEF';

    function repeatCode(n) {
        // ZPL counts: G..Y = 1..19, g..z = 20..400 (steps of 20)
        var out = '';
        while (n > 400) { out += 'z'; n -= 400; }
        if (n >= 20) { out += String.fromCharCode('g'.charCodeAt(0) + Math.floor(n / 20) - 1); n %= 20; }
        if (n > 0) out += String.fromCharCode('G'.charCodeAt(0) + n - 1);
        return out;
    }

    function compressRow(hex) {
        // trailing zeros / ones -> ',' / '!'
        var m = hex.match(/0+$/), tail = '';
        if (m && m[0].length > 1) { hex = hex.slice(0, -m[0].length); tail = ','; }
        else if ((m = hex.match(/F+$/)) && m[0].length > 1) { hex = hex.slice(0, -m[0].length); tail = '!'; }

        var out = '';
        for (var i = 0; i < hex.length;) {
            var c = hex[i], j = i + 1;
            while (j < hex.length && hex[j] === c) j++;
            var run = j - i;
            out += (run > 1 ? repeatCode(run) : '') + c;
            i = j;
        }
        return out + tail;
    }

    function encodeGFA(mono) {
        var total = mono.bytes.length, bpr = mono.bytesPerRow;
        var out = [], prev = null;
        for (var y = 0; y < mono.rows; y++) {
            var hex = '';
            for (var x = 0; x < bpr; x++) {
                var b = mono.bytes[y * bpr + x];
                hex += HEX[b >> 4] + HEX[b & 15];
            }
            if (hex === prev) { out.push(':'); continue; }
            prev = hex;
            out.push(compressRow(hex));
        }
        return '^GFA,' + total + ',' + total + ',' + bpr + ',' + out.join('');
    }

    async function buildZpl() {
        var dpi = parseInt($('zplDpi').value, 10);
        var threshold = parseInt($('zplThreshold').value, 10);
        var copies = Math.max(1, Math.min(20, parseInt($('zplCopies').value, 10) || 1));
        await loadPdf();

        status('Converting ' + pdfDoc.numPages + ' page(s) to ZPL…');
        var wrap = $('zplPreviewWrap');
        wrap.innerHTML = '';
        var labels = [];

        for (var p = 1; p <= pdfDoc.numPages; p++) {
            var canvas = await renderPage(p, dpi);
            var mono = toMono(canvas, threshold);
            canvas.style.width = '100%';
            canvas.style.maxWidth = '260px';
            canvas.style.border = '1px solid #e2e8f0';
            canvas.style.marginBottom = '6px';
            canvas.style.background = '#fff';
            wrap.appendChild(canvas);

            labels.push(
                '^XA^CI28^PON^LH0,0^PW' + canvas.width + '^LL' + canvas.height +
                '^FO0,0' + encodeGFA(mono) + '^FS' +
                '^PQ' + copies + ',0,1,Y^XZ'
            );
        }
        zpl = labels.join('\n');
        status('ZPL ready: ' + pdfDoc.numPages + ' label(s), ' + Math.round(zpl.length / 1024) + ' KB.', 'ok');
        return zpl;
    }

    /* ---------------- Zebra Browser Print ---------------- */

    async function bpFetch(path, opts) {
        var hosts = bpHost ? [bpHost] : BP_HOSTS;
        var lastErr;
        for (var i = 0; i < hosts.length; i++) {
            try {
                var res = await fetch(hosts[i] + path, opts);
                if (!res.ok) throw new Error('HTTP ' + res.status);
                bpHost = hosts[i];
                return res;
            } catch (e) { lastErr = e; }
        }
        bpHost = null;
        throw lastErr || new Error('Browser Print not reachable');
    }

    async function discoverPrinters() {
        var sel = $('zplPrinterSelect');
        sel.innerHTML = '<option value="">Searching for printers…</option>';
        printers = [];
        try {
            var def = null;
            try { def = await (await bpFetch('/default?type=printer')).json(); } catch (e) {}
            var all = await (await bpFetch('/available')).json();
            printers = (all && all.printer) ? all.printer : [];
            if (def && def.uid && !printers.some(function (p) { return p.uid === def.uid; })) printers.unshift(def);

            if (!printers.length) {
                sel.innerHTML = '<option value="">No Zebra printer found</option>';
                status('Browser Print is running but no printer was found. Check USB/network connection.', 'err');
                return;
            }
            var saved = localStorage.getItem('zebraPrinterUid');
            sel.innerHTML = printers.map(function (p, i) {
                var selected = saved ? p.uid === saved : (def && p.uid === def.uid);
                return '<option value="' + i + '"' + (selected ? ' selected' : '') + '>' +
                    (p.name || p.uid) + ' (' + (p.connection || 'usb') + ')</option>';
            }).join('');
        } catch (e) {
            sel.innerHTML = '<option value="">Browser Print not running</option>';
            status('Zebra Browser Print not detected on this PC. Install/start it, or download the .zpl file.', 'err');
        }
    }

    async function print() {
        var btn = $('zplPrintBtn');
        btn.disabled = true;
        try {
            var data = await buildZpl();
            var idx = $('zplPrinterSelect').value;
            if (idx === '' || !printers[idx]) {
                await discoverPrinters();
                idx = $('zplPrinterSelect').value;
                if (idx === '' || !printers[idx]) throw new Error('No Zebra printer selected. Start Zebra Browser Print or download the .zpl file.');
            }
            var device = printers[idx];
            localStorage.setItem('zebraPrinterUid', device.uid);
            status('Sending to ' + (device.name || device.uid) + '…');
            await bpFetch('/write', {
                method: 'POST',
                headers: { 'Content-Type': 'text/plain;charset=UTF-8' },
                body: JSON.stringify({ device: device, data: data })
            });
            status('Sent to printer ' + (device.name || device.uid) + '.', 'ok');
        } catch (e) {
            status(e.message || String(e), 'err');
        } finally {
            btn.disabled = false;
        }
    }

    async function download() {
        try {
            var data = await buildZpl();
            var blob = new Blob([data], { type: 'application/octet-stream' });
            var a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = FILE_NAME + '.zpl';
            document.body.appendChild(a);
            a.click();
            setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
        } catch (e) {
            status(e.message || String(e), 'err');
        }
    }

    function open() {
        $('zebraZplModal').classList.add('zz-open');
        if (window.lucide) lucide.createIcons();
        discoverPrinters();
        buildZpl().catch(function (e) { status(e.message || String(e), 'err'); });
    }

    function close() { $('zebraZplModal').classList.remove('zz-open'); }

    document.addEventListener('DOMContentLoaded', function () {
        var t = $('zplThreshold');
        t.addEventListener('input', function () { $('zplThresholdVal').textContent = t.value; });
        t.addEventListener('change', function () { if (pdfDoc) buildZpl().catch(function (e) { status(e.message, 'err'); }); });
        $('zplDpi').addEventListener('change', function () { if (pdfDoc) buildZpl().catch(function (e) { status(e.message, 'err'); }); });
        $('zplCopies').addEventListener('change', function () { if (pdfDoc) buildZpl().catch(function (e) { status(e.message, 'err'); }); });
        $('zebraZplModal').addEventListener('click', function (e) { if (e.target.id === 'zebraZplModal') close(); });
    });

    return { open: open, close: close, print: print, download: download, discoverPrinters: discoverPrinters };
})();
</script>
