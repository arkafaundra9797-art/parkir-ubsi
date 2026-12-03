import Alpine from 'alpinejs';
import jsQR from 'jsqr';
import QRCode from 'qrcode';

// Form kendaraan: pratinjau plat langsung (S17)
Alpine.data('plateForm', (initial = '') => ({
    plate: initial,
    file: '',
    get preview() {
        const n = this.plate.toUpperCase().replace(/[^A-Z0-9]/g, '');
        const m = n.match(/^([A-Z]{1,2})(\d{1,4})([A-Z]{0,3})$/);
        return m ? [m[1], m[2], m[3]].filter(Boolean).join(' ') : (n || 'B 1234 ABC');
    },
}));

// Scan QR masuk (S07)
Alpine.data('entryScanner', (cfg) => ({
    camera: 'idle', // idle | on | denied | unsupported
    torchOk: false,
    torchOn: false,
    manual: false,
    code: '',
    picker: false,
    vehicles: [],
    vehicleId: null,
    pending: null,
    busy: false,
    error: '',
    stream: null,
    timer: null,
    cool: 0,

    init() {
        this.startCamera();
    },

    async startCamera() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            this.camera = 'unsupported';
            this.manual = true;
            return;
        }
        try {
            this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
            const video = this.$refs.video;
            video.srcObject = this.stream;
            await video.play();
            this.camera = 'on';
            const track = this.stream.getVideoTracks()[0];
            const caps = track.getCapabilities ? track.getCapabilities() : {};
            this.torchOk = !!caps.torch;
            this.scanLoop();
        } catch (e) {
            this.camera = 'denied';
            this.manual = true;
        }
    },

    scanLoop() {
        const video = this.$refs.video;
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        this.timer = setInterval(() => {
            if (this.busy || this.picker || this.manual || Date.now() < this.cool || video.readyState < 2) return;
            const scale = Math.min(1, 640 / video.videoWidth);
            canvas.width = Math.round(video.videoWidth * scale);
            canvas.height = Math.round(video.videoHeight * scale);
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            const frame = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const hit = jsQR(frame.data, frame.width, frame.height, { inversionAttempts: 'dontInvert' });
            if (hit && hit.data) this.submit({ qr_token: hit.data });
        }, 250);
    },

    async toggleTorch() {
        const track = this.stream && this.stream.getVideoTracks()[0];
        if (!track) return;
        this.torchOn = !this.torchOn;
        try {
            await track.applyConstraints({ advanced: [{ torch: this.torchOn }] });
        } catch (e) {
            this.torchOn = !this.torchOn;
        }
    },

    stop() {
        clearInterval(this.timer);
        if (this.stream) this.stream.getTracks().forEach((t) => t.stop());
    },

    async submit(payload) {
        if (this.busy) return;
        this.busy = true;
        this.error = '';
        const body = Object.assign({}, payload);
        if (this.vehicleId) body.vehicle_id = this.vehicleId;

        try {
            const res = await fetch(cfg.url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                body: JSON.stringify(body),
            });
            const data = await res.json().catch(() => ({}));

            if (data.redirect) {
                this.stop();
                window.location.href = data.redirect;
                return;
            }

            if (data.code === 'VEHICLE_REQUIRED' && data.vehicles && data.vehicles.length) {
                this.pending = payload;
                this.vehicles = data.vehicles;
                const def = data.vehicles.find((v) => v.primary) || data.vehicles[0];
                this.vehicleId = def.id;
                this.picker = true;
                this.manual = false;
            } else {
                this.error = data.message || 'Terjadi kesalahan. Coba lagi.';
                this.cool = Date.now() + 2500;
            }
        } catch (e) {
            this.error = 'Tidak dapat terhubung ke server.';
            this.cool = Date.now() + 2500;
        }
        this.busy = false;
    },
}));

// Layar bayar (S12 QRIS, S13 Tunai): QR, timer dari waktu server, polling status
Alpine.data('payScreen', (cfg) => ({
    qr: '',
    remaining: cfg.remaining,
    total: cfg.total,
    deadline: performance.now() + cfg.remaining * 1000,
    handled: false,
    checking: false,
    message: '',

    async init() {
        this.tick();
        setInterval(() => this.tick(), 1000);
        setInterval(() => this.poll(), 4000);

        if (cfg.qr) {
            this.qr = await QRCode.toDataURL(cfg.qr, { errorCorrectionLevel: 'H', margin: 0, width: 406 });
        }
    },

    tick() {
        this.remaining = Math.max(0, Math.round((this.deadline - performance.now()) / 1000));
        if (this.remaining === 0 && !this.handled) {
            this.handled = true;
            window.location.reload(); // server menampilkan keadaan "kedaluwarsa"
        }
    },

    get clock() {
        const m = String(Math.floor(this.remaining / 60)).padStart(2, '0');
        const s = String(this.remaining % 60).padStart(2, '0');
        return `${m}:${s}`;
    },

    get pct() {
        return this.total > 0 ? Math.min(100, (this.remaining / this.total) * 100) : 0;
    },

    async poll() {
        if (document.hidden || this.handled) return;
        this.handle(await this.call(cfg.statusUrl, 'GET'));
    },

    async check() {
        this.checking = true;
        this.message = '';
        const data = await this.call(cfg.checkUrl, 'POST');
        this.checking = false;
        if (!this.handle(data)) {
            this.message = 'Pembayaran belum diterima. Coba lagi beberapa saat.';
        }
    },

    async call(url, method) {
        try {
            const res = await fetch(url, {
                method,
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
            });
            return await res.json();
        } catch (e) {
            return null;
        }
    },

    handle(data) {
        if (!data) return false;
        if (data.status === 'success' && data.redirect) {
            this.handled = true;
            window.location.href = data.redirect;
            return true;
        }
        if (['failed', 'expired', 'cancelled'].includes(data.status)) {
            this.handled = true;
            window.location.reload();
            return true;
        }
        return false;
    },
}));

// Toggle preferensi: simpan otomatis (S16)
Alpine.data('prefToggle', (cfg) => ({
    on: cfg.on,
    busy: false,

    async flip() {
        if (this.busy) return;
        this.busy = true;
        const next = !this.on;
        this.on = next; // tampil langsung, dikembalikan bila gagal

        try {
            const res = await fetch(cfg.url, {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                body: JSON.stringify({ key: cfg.key, value: next }),
            });
            if (!res.ok) throw new Error('gagal');
        } catch (e) {
            this.on = !next;
        }
        this.busy = false;
    },
}));

// Pemindai Panel Petugas: kamera, USB scanner (input keyboard), dan hasil besar hijau/merah
Alpine.data('staffScan', (cfg) => ({
    mode: cfg.mode, // 'exit' | 'cash'
    camera: 'idle',
    manual: '',
    busy: false,
    result: null,
    stream: null,
    timer: null,
    cool: 0,
    clearTimer: null,

    init() {
        this.startCamera();
        this.$nextTick(() => this.$refs.field && this.$refs.field.focus());
    },

    async startCamera() {
        if (!this.$refs.video || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            this.camera = 'unsupported';
            return;
        }
        try {
            this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
            this.$refs.video.srcObject = this.stream;
            await this.$refs.video.play();
            this.camera = 'on';
            this.scanLoop();
        } catch (e) {
            this.camera = 'denied';
        }
    },

    scanLoop() {
        const video = this.$refs.video;
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        this.timer = setInterval(() => {
            if (this.busy || Date.now() < this.cool || video.readyState < 2) return;
            const scale = Math.min(1, 640 / video.videoWidth);
            canvas.width = Math.round(video.videoWidth * scale);
            canvas.height = Math.round(video.videoHeight * scale);
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            const frame = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const hit = jsQR(frame.data, frame.width, frame.height, { inversionAttempts: 'dontInvert' });
            if (hit && hit.data) this.handle(hit.data);
        }, 250);
    },

    handle(text) {
        text = String(text).trim();

        if (this.mode === 'cash') {
            // QR tunai: UBSI-CASH|TRX|123456 (atau kode 6 digit langsung)
            const m = text.match(/^UBSI-CASH\|[^|]+\|(\d{6})$/);
            const code = m ? m[1] : (/^\d{6}$/.test(text) ? text : null);
            if (code) {
                this.stop();
                window.location.href = cfg.url + '?code=' + code;
            } else {
                this.cool = Date.now() + 2000;
            }
            return;
        }

        this.submit(text);
    },

    submitManual() {
        const value = this.manual.trim();
        if (!value) return;
        this.manual = '';
        this.handle(value);
    },

    async submit(token) {
        if (this.busy) return;
        this.busy = true;
        try {
            const res = await fetch(cfg.url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                body: JSON.stringify({ token }),
            });
            this.result = await res.json().catch(() => ({ ok: false, message: 'Respons tidak dikenali.' }));
        } catch (e) {
            this.result = { ok: false, message: 'Tidak dapat terhubung ke server.' };
        }
        this.busy = false;
        this.cool = Date.now() + 3000;

        // Kembali siaga untuk kendaraan berikutnya
        clearTimeout(this.clearTimer);
        this.clearTimer = setTimeout(() => {
            this.result = null;
            if (this.$refs.field) this.$refs.field.focus();
        }, 8000);
    },

    stop() {
        clearInterval(this.timer);
        if (this.stream) this.stream.getTracks().forEach((t) => t.stop());
    },
}));

window.Alpine = Alpine;
Alpine.start();

// Pembaruan otomatis ketersediaan (HOME-11)
setInterval(async () => {
    if (document.hidden || !document.querySelector('[data-live]')) return;
    try {
        const res = await fetch(window.location.href, { credentials: 'same-origin' });
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        document.querySelectorAll('[data-live]').forEach((el) => {
            const fresh = doc.querySelector(`[data-live="${el.dataset.live}"]`);
            if (fresh) el.innerHTML = fresh.innerHTML;
        });
    } catch (e) { /* abaikan, coba lagi 15 detik berikutnya */ }
}, 15000);