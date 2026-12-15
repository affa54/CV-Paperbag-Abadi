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

Alpine.data('customOrder', (customer, address, url) => ({
    customer, address, templateId: '', step: 1, quote: null, summary: [], error: '', sequence: 0,
    steps: ['Pelanggan', 'Spesifikasi', 'Harga', 'Desain', 'Konfirmasi'],
    previewUrl: null,
    previewDesign(file) {
        if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
        this.previewUrl = ['image/jpeg', 'image/png', 'image/webp'].includes(file?.type) ? URL.createObjectURL(file) : null;
    },
    destroy() {
        if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
    },
    go(step) {
        for (let i = 1; i < step; i++) {
            const section = this.$root.querySelector('[x-show="step === ' + i + '"]');
            const invalid = section?.querySelector(':invalid');
            if (invalid) {
                this.step = i;
                this.$nextTick(() => invalid.reportValidity());
                return;
            }
        }
        this.step = step;
        this.$nextTick(() => this.$root.scrollIntoView({ block: 'start' }));
        if (step >= 3) this.estimate();
        if (step === 5) {
            this.summary = Array.from(this.$root.elements)
                .filter(el => el.name && el.name !== '_token' && el.value && (el.type !== 'checkbox' || el.checked))
                .map(el => ({
                    label: el.labels?.[0]?.textContent.trim().split('\n')[0] || el.name.replaceAll('_', ' '),
                    value: el.files?.[0]?.name || el.selectedOptions?.[0]?.text || (el.type === 'checkbox' ? 'Dipilih' : el.value),
                }));
        }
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
    get total() {
        if (!this.quote) return this.error;
        return 'Dasar ' + this.rupiah(this.quote.harga_dasar_total) + ' + opsi ' + this.rupiah(this.quote.total_biaya_opsi)
            + ' = ' + this.rupiah(this.quote.harga_kalkulasi_total);
    },
    optionCost(id) {
        const item = this.quote?.breakdown.find(row => row.opsi_custom_id === id);
        return item ? this.rupiah(item.nominal_snapshot) + ' × ' + item.jumlah_pengali : 'Pilih untuk menghitung tarif';
    },
}));

Alpine.start();
