import './bootstrap';
import Alpine from 'alpinejs';
import facturaEditor from './factura-calculator';

window.Alpine = Alpine;
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

Alpine.data('facturaEditor', facturaEditor);
Alpine.data('shell', () => ({
    dark: false,
    menu: false,
    init() {
        try { this.dark = localStorage.getItem('losandes.dark') === '1'; } catch {}
    },
    toggleTheme() {
        this.dark = !this.dark;
        try { localStorage.setItem('losandes.dark', this.dark ? '1' : '0'); } catch {}
    },
}));

Alpine.data('rucLookup', url => ({
    loading: false,
    busy: false,
    message: '',
    async lookup() {
        const ruc = this.$refs.ruc.value.trim();
        if (!/^\d{11}$/.test(ruc)) {
            this.message = 'El RUC debe tener 11 dígitos.';
            return;
        }
        this.loading = true;
        this.message = '';
        try {
            const response = await fetch(url + '/' + ruc, { headers: { Accept: 'application/json' } });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.error || 'No se pudo consultar el RUC.');
            this.$refs.nombre.value = result.data.nombre;
            this.$refs.nombre.dispatchEvent(new Event('input', { bubbles: true }));
            this.message = 'Razón social encontrada.';
        } catch (error) {
            this.message = error.message || 'No se pudo conectar. Ingresa los datos manualmente.';
        } finally {
            this.loading = false;
        }
    },
}));

Alpine.data('invoiceList', url => ({
    selected: [],
    selectionMode: '',
    estado: 'CANCELADO',
    busy: false,
    message: '',
    contextVisible: false,
    init() {
        this.$nextTick(() => {
            if (!this.$refs.pageHead) return;
            this.observer = new IntersectionObserver(([entry]) => {
                this.contextVisible = !entry.isIntersecting;
            }, { rootMargin: '-76px 0px 0px 0px', threshold: 0 });
            this.observer.observe(this.$refs.pageHead);
        });
    },
    destroy() { this.observer?.disconnect(); },
    startSelection(mode) {
        this.selected = [];
        this.message = '';
        this.selectionMode = mode;
    },
    exitSelection() {
        this.selected = [];
        this.message = '';
        this.busy = false;
        this.selectionMode = '';
    },
    async apply() {
        if (this.selectionMode !== 'status' || !this.selected.length || !confirm('¿Marcar '+this.selected.length+' factura(s) como '+this.estado+'?')) return;
        this.busy = true;
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                body: JSON.stringify({ factura_ids: JSON.stringify(this.selected), estado_factura: this.estado }),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'No se pudo actualizar.');
            location.reload();
        } catch (error) {
            this.message = error.message;
            this.busy = false;
        }
    },
}));

Alpine.data('detailContext', () => ({
    contextVisible: false,
    init() {
        this.$nextTick(() => {
            if (!this.$refs.pageHead) return;
            this.observer = new IntersectionObserver(([entry]) => {
                this.contextVisible = !entry.isIntersecting;
                document.body.classList.toggle('context-visible', this.contextVisible);
            }, { rootMargin: '-76px 0px 0px 0px', threshold: 0 });
            this.observer.observe(this.$refs.pageHead);
        });
    },
    destroy() {
        this.observer?.disconnect();
        document.body.classList.remove('context-visible');
    },
}));

Alpine.data('auditFilter', (initialLabel = 'Todas las facturas') => ({
    open: false,
    query: '',
    label: initialLabel,
    get normalized() { return this.query.toLocaleLowerCase('es-PE').trim(); },
    matches(text) { return !this.normalized || text.toLocaleLowerCase('es-PE').includes(this.normalized); },
    choose(id, label) {
        this.label = label;
        this.$refs.invoice.value = id;
        this.open = false;
        this.$nextTick(() => this.$refs.form.submit());
    },
}));

document.addEventListener('submit', event => {
    const message = event.target.dataset.confirm;
    if (message && !confirm(message)) event.preventDefault();
});

const saved = document.getElementById('draft-saved');
if (saved) {
    try {
        const data = JSON.parse(saved.textContent);
        localStorage.removeItem('losandes.factura.'+data.user+'.'+data.id);
    } catch {}
}

if (document.querySelector('.sidebar')) {
    setInterval(async () => {
        try {
            const response = await fetch('/csrf-refresh', { headers: { Accept: 'application/json' } });
            if (!response.ok) return;
            const data = await response.json();
            document.querySelector('meta[name="csrf-token"]').content = data.token;
            document.querySelectorAll('input[name="_token"]').forEach(input => input.value = data.token);
        } catch {}
    }, 300000);
}

Alpine.start();
