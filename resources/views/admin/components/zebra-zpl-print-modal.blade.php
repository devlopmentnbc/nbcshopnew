{{--
    Zebra ZPL Waybill Printer
    -------------------------
    Fetches the Citypak 4x6 waybill PDF, renders it in the browser with PDF.js,
    converts every page to a 1-bit ^GFA graphic (ZPL) and sends it to a Zebra
    printer through Zebra Browser Print (local service on the packing PC).

    Usage: @include('admin.components.zebra-zpl-print-modal', ['zplPdfUrl' => $url, 'zplFileName' => 'waybill'])
--}}
<div id="zebraZplModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/60 backdrop-blur-sm p-4 flex items-center justify-center">
    <div class="relative w-full max-w-2xl rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-4">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                    <i data-lucide="printer" class="h-5 w-5"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Print Waybill to Zebra (4x6 ZPL)</h3>
                    <p class="text-xs text-slate-500">PDF is converted to ZPL in your browser and sent via Zebra Browser Print.</p>
                </div>
            </div>
            <button type="button" onclick="ZebraZpl.close()" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition-colors">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Preview -->
            <div class="flex items-start justify-center rounded-lg border border-slate-200 bg-slate-50 p-2" style="min-height: 320px;">
                <div id="zplPreviewWrap" style="width:100%; text-align:center;">
                    <p id="zplPreviewEmpty" class="text-xs text-slate-400" style="padding-top:140px;">Preview will appear here…</p>
                </div>
            </div>

            <!-- Settings -->
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Printer</label>
                    <div class="flex gap-2">
                        <select id="zplPrinterSelect" class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50/50 px-2 text-xs text-slate-800 focus:outline-none">
                            <option value="">Searching for printers…</option>
                        </select>
                        <button type="button" onclick="ZebraZpl.discoverPrinters()" title="Refresh printers" class="h-9 rounded-lg border border-slate-200 px-2 text-slate-600 hover:bg-slate-100">
                            <i data-lucide="refresh-cw" class="h-4 w-4"></i>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Printer DPI</label>
                        <select id="zplDpi" class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50/50 px-2 text-xs text-slate-800 focus:outline-none">
                            <option value="203" selected>203 dpi (8 dots/mm)</option>
                            <option value="300">300 dpi (12 dots/mm)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Copies</label>
                        <input id="zplCopies" type="number" min="1" max="20" value="1" class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50/50 px-2 text-xs text-slate-800 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Black threshold <span id="zplThresholdVal" class="text-slate-400">160</span>
                    </label>
                    <input id="zplThreshold" type="range" min="60" max="230" value="160" style="width:100%;">
                    <p class="text-[11px] text-slate-400">Higher = darker print. Lower if barcodes look bold/blurry.</p>
                </div>

                <div id="zplStatus" class="rounded-lg bg-slate-50 border border-slate-200 p-2 text-[12px] text-slate-600">Ready.</div>

                <div class="flex flex-wrap gap-2 pt-1">
                    <button type="button" id="zplPrintBtn" onclick="ZebraZpl.print()" class="flex-1 h-9 rounded-lg bg-brand-600 px-3 text-[13px] font-semibold text-white hover:bg-brand-700 flex items-center justify-center gap-1.5 cursor-pointer">
                        <i data-lucide="printer" class="h-4 w-4"></i> Print to Zebra
                    </button>
                    <button type="button" onclick="ZebraZpl.download()" class="h-9 rounded-lg border border-slate-200 px-3 text-[13px] font-semibold text-slate-700 hover:bg-slate-100 flex items-center justify-center gap-1.5 cursor-pointer">
                        <i data-lucide="download" class="h-4 w-4"></i> .zpl
                    </button>
                </div>
                <p class="text-[11px] text-slate-400 leading-snug">
                    Requires <a href="https://www.zebra.com/us/en/support-downloads/software/printer-software/browser-print.html" target="_blank" class="underline">Zebra Browser Print</a>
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
        $('zebraZplModal').classList.remove('hidden');
        if (window.lucide) lucide.createIcons();
        discoverPrinters();
        buildZpl().catch(function (e) { status(e.message || String(e), 'err'); });
    }

    function close() { $('zebraZplModal').classList.add('hidden'); }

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
