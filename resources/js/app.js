import Alpine from 'alpinejs';
import { createIcons, AlertCircle, AlertTriangle, ArrowRight, BadgeCheck, Banknote, BarChart3, Bell, Boxes, Calendar, Check, CheckCircle2, ChevronDown, ChevronRight, ClipboardCheck, ClipboardList, Clock, Database, Eye, EyeOff, Factory, FileDown, FileEdit, FilePlus, FileText, History, Home, Inbox, Info, Layers, LayoutDashboard, Loader, Lock, LogIn, LogOut, MapPin, MapPinPlus, Menu, PackageCheck, PackageMinus, PackagePlus, PanelLeft, PlayCircle, Plus, Receipt, RefreshCw, RotateCcw, Save, Scale, ScanBarcode, Search, SearchCheck, Send, Sheet, ShieldAlert, ShieldQuestion, ShoppingBag, ShoppingCart, SlidersHorizontal, Sparkles, Tags, Target, Trash2, TrendingUp, Truck, Undo2, Upload, UserCheck, UserPlus, Users, Wallet, Warehouse, Wrench, X, XOctagon } from 'lucide';

window.Alpine = Alpine;
const icons = { AlertCircle, AlertTriangle, ArrowRight, BadgeCheck, Banknote, BarChart3, Bell, Boxes, Calendar, Check, CheckCircle2, ChevronDown, ChevronRight, ClipboardCheck, ClipboardList, Clock, Database, Eye, EyeOff, Factory, FileDown, FileEdit, FilePlus, FileText, History, Home, Inbox, Info, Layers, LayoutDashboard, Loader, Lock, LogIn, LogOut, MapPin, MapPinPlus, Menu, PackageCheck, PackageMinus, PackagePlus, PanelLeft, PlayCircle, Plus, Receipt, RefreshCw, RotateCcw, Save, Scale, ScanBarcode, Search, SearchCheck, Send, Sheet, ShieldAlert, ShieldQuestion, ShoppingBag, ShoppingCart, SlidersHorizontal, Sparkles, Tags, Target, Trash2, TrendingUp, Truck, Undo2, Upload, UserCheck, UserPlus, Users, Wallet, Warehouse, Wrench, X, XOctagon };
window.renderLucideIcons = () => createIcons({ icons });

document.addEventListener('submit', event => {
    const form = event.target;
    if (form.method !== 'post' || event.defaultPrevented) return;
    if (form.ariaBusy === 'true' || (form.dataset.confirm && !window.confirm(form.dataset.confirm))) {
        event.preventDefault();
        return;
    }
    if (!form.hasAttribute('data-download')) form.ariaBusy = 'true';
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[aria-busy]').forEach(form => form.removeAttribute('aria-busy'));
});
document.addEventListener('DOMContentLoaded', async () => {
    window.renderLucideIcons();
    if (document.getElementById('chartKomposisiPenjualan')) {
        const { default: Chart } = await import('chart.js/auto');
        document.dispatchEvent(new CustomEvent('chart-ready', { detail: Chart }));
    }
});

Alpine.data('orderDelivery', (contacts, initial) => ({
    ...initial,
    previousCustomer: initial.customer,
    showSaved: false,
    get addresses() {
        return contacts[this.customer]?.addresses ?? [];
    },
    changeCustomer(id) {
        if (this.previousCustomer && this.previousCustomer !== id) {
            this.address = '';
        }
        this.savedId = '';
        this.showSaved = false;
        this.previousCustomer = id;
        this.recipient = contacts[id]?.name ?? '';
        this.phone = contacts[id]?.phone ?? '';
    },
    useAddress(row) {
        this.savedId = row.id;
        this.address = row.address;
        this.phone = row.phone;
        this.recipient = row.recipient;
        this.showSaved = false;
        this.$nextTick(() => this.$root.querySelector('textarea').focus());
    },
}));

Alpine.data('customOrder', (templates, templateId, url) => ({
    templates, templateId, step: 1, quote: null, summary: [], error: '', sequence: 0,
    steps: ['Pelanggan', 'Spesifikasi', 'Harga', 'Desain', 'Konfirmasi'],
    get template() {
        return this.templates[this.templateId];
    },
    applyTemplate(id) {
        const template = this.templates[id];
        if (!template) return;
        for (const [field, value] of Object.entries(template.fields)) {
            this.$root.elements.namedItem(field).value = value ?? '';
        }
    },
    previewUrl: null,
    previewDesign(file) {
        if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
        this.previewUrl = ['image/jpeg', 'image/png', 'image/webp'].includes(file?.type) ? URL.createObjectURL(file) : null;
    },
    destroy() {
        if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
    },
    go(step) {
        if (step > this.step) {
            for (let i = 1; i < step; i++) {
                const section = this.$root.querySelector('[data-step="' + i + '"]');
                const invalid = section?.querySelector('input:invalid, select:invalid, textarea:invalid');
                if (invalid) {
                    this.step = i;
                    this.$nextTick(() => invalid.reportValidity());
                    return;
                }
            }
        }
        this.step = step;
        this.$nextTick(() => this.$root.scrollIntoView({ block: 'start' }));
        if (step <= 2) {
            this.sequence++;
            this.quote = null;
        } else if (!this.quote) {
            this.estimate();
        }
        if (step === 5) this.review();
    },
    review() {
        const form = this.$root;
        const values = Object.fromEntries(new FormData(form));
        const options = Array.from(form.querySelectorAll('[name="opsi_ids[]"]:checked'), el => el.dataset.label);
        const list = (...items) => items.filter(Boolean).join(' · ');
        const customer = form.elements.pelanggan_id.selectedOptions[0]?.text;
        const recipient = list(values.nama_penerima, values.telepon_penerima);
        this.summary = {
            customer,
            channel: form.elements.sumber_pelayanan.selectedOptions[0]?.text,
            recipient: values.metode_penyerahan === 'ambil_sendiri' ? 'Ambil sendiri'
                : recipient && recipient !== customer ? 'Penerima · ' + recipient : '',
            address: values.alamat_pengiriman,
            product: values.jenis_produk,
            quantity: Number(values.jumlah_pcs).toLocaleString('id-ID') + ' pcs',
            size: [values.panjang_cm, values.lebar_cm, values.tinggi_cm].map(value => Number(value).toLocaleString('id-ID')).join(' × ') + ' cm',
            material: list(values.spesifikasi_bahan, values.warna, values.cetakan, values.tali, values.finishing),
            notes: values.catatan_khusus,
            target: values.target_selesai?.split('-').reverse().join('/'),
            options: options.join(', '),
            design: values.desain_file?.name || 'Desain menyusul',
            designNote: values.catatan_desain,
            price: Number(values.harga_kesepakatan_total),
        };
    },
    async estimate() {
        if (this.step < 3) return;
        const current = ++this.sequence;
        const data = new FormData();
        for (const [name, value] of new FormData(this.$root)) {
            if (['_token', 'jumlah_pcs', 'produk_id', 'bahan_baku_id', 'opsi_ids[]'].includes(name)) data.append(name, value);
        }
        this.quote = null;
        this.error = 'Menghitung tarif…';
        try {
            const result = await fetch(url, { method: 'POST', headers: { Accept: 'application/json' }, body: data });
            const body = await result.json();
            if (current !== this.sequence) return;
            if (result.ok) this.quote = body;
            else this.error = body.message;
        } catch {
            if (current === this.sequence) this.error = 'Periksa koneksi lalu ulangi perhitungan.';
        }
    },
    rupiah(value) { return 'Rp ' + Number(value).toLocaleString('id-ID'); },
    get finalPrice() {
        return this.rupiah(this.summary.price || this.quote?.harga_kalkulasi_total || 0);
    },
    optionCost(id) {
        const item = this.quote?.breakdown.find(row => row.opsi_custom_id === id);
        return item ? '+ ' + this.rupiah(item.subtotal) : '';
    },
}));

Alpine.data('readyOrder', (products, items, extra, discount) => ({
    products, items, extra, discount,
    price(row) {
        const rule = this.products[row.produk_id]?.prices.find(rate =>
            row.jumlah_pcs >= rate.min_qty && (!rate.max_qty || row.jumlah_pcs <= rate.max_qty));
        return Number(rule?.harga_satuan || 0);
    },
    get subtotal() {
        return this.items.reduce((sum, row) => sum + this.price(row) * Number(row.jumlah_pcs || 0), 0);
    },
    get total() {
        return Math.max(0, this.subtotal + Number(this.extra || 0) - Number(this.discount || 0));
    },
    get unavailable() {
        return this.items.some(row => row.jumlah_pcs > this.products[row.produk_id]?.stock);
    },
    get missingPrice() {
        return this.items.some(row => row.produk_id && !this.price(row));
    },
    rupiah(amount) { return 'Rp ' + amount.toLocaleString('id-ID'); },
}));

Alpine.start();
