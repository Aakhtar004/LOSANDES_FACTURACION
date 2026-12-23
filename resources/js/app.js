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

Alpine.data('invoiceFilter', (config = {}) => ({
    sortBy: config.sortBy || 'todos',
    searchTerm: config.searchTerm || '',
    fechaDesde: config.fechaDesde || '',
    fechaHasta: config.fechaHasta || '',
    clientes: config.clientes || [],
    clienteId: config.clienteId || '',
    clienteQuery: config.clienteQuery || '',
    debouncedQuery: config.clienteQuery || '',
    clienteOpen: false,
    activeIndex: -1,
    _timer: null,
    destroy() {
        clearTimeout(this._timer);
    },
    get isTextMode() {
        return ['todos', 'nro_ingreso', 'mic_referencia'].includes(this.sortBy);
    },
    get isClienteMode() {
        return this.sortBy === 'cliente';
    },
    get isDateMode() {
        return ['fecha_emision', 'created_at'].includes(this.sortBy);
    },
    get isEstadoMode() {
        return this.sortBy === 'estado_factura';
    },
    get textPlaceholder() {
        return {
            todos: 'Factura, cliente, ingreso o MIC...',
            nro_ingreso: 'Ej. ING-2026-001',
            mic_referencia: 'Ej. MIC-12345',
        }[this.sortBy] || 'Buscar...';
    },
    get textLabel() {
        return {
            todos: 'Buscar',
            nro_ingreso: 'Nro. de ingreso',
            mic_referencia: 'MIC / DTA',
        }[this.sortBy] || 'Buscar';
    },
    get filteredClientes() {
        const q = (this.debouncedQuery || '').toLocaleLowerCase('es-PE').trim();
        if (!q) return this.clientes;
        return this.clientes.filter(c =>
            (c.nombre_cliente || '').toLocaleLowerCase('es-PE').includes(q)
            || (c.ruc_cliente || '').toLocaleLowerCase('es-PE').includes(q)
        );
    },
    get activeDescendant() {
        if (!this.clienteOpen || this.activeIndex < 0) return null;
        const item = this.filteredClientes[this.activeIndex];
        return item ? 'cliente-opt-' + item.id_cliente : null;
    },
    onSortByChange() {
        clearTimeout(this._timer);
        this.searchTerm = '';
        this.fechaDesde = '';
        this.fechaHasta = '';
        this.clienteId = '';
        this.clienteQuery = '';
        this.debouncedQuery = '';
        this.clienteOpen = false;
        this.activeIndex = -1;
    },
    onClienteInput() {
        this.clienteId = '';
        this.clienteOpen = true;
        this.activeIndex = 0;
        clearTimeout(this._timer);
        this._timer = setTimeout(() => {
            this.debouncedQuery = this.clienteQuery;
            this.activeIndex = this.filteredClientes.length ? 0 : -1;
        }, 250);
    },
    openClienteMenu() {
        clearTimeout(this._timer);
        this.debouncedQuery = this.clienteQuery;
        this.clienteOpen = true;
        this.activeIndex = this.filteredClientes.length ? 0 : -1;
    },
    closeClienteMenu() {
        this.clienteOpen = false;
        this.activeIndex = -1;
    },
    selectCliente(cliente) {
        clearTimeout(this._timer);
        this.clienteId = String(cliente.id_cliente);
        this.clienteQuery = cliente.nombre_cliente;
        this.debouncedQuery = cliente.nombre_cliente;
        this.closeClienteMenu();
    },
    clearCliente() {
        clearTimeout(this._timer);
        this.clienteId = '';
        this.clienteQuery = '';
        this.debouncedQuery = '';
        this.clienteOpen = true;
        this.activeIndex = this.filteredClientes.length ? 0 : -1;
        this.$nextTick(() => this.$refs.clienteInput?.focus());
    },
    moveActive(delta) {
        if (!this.clienteOpen) {
            this.openClienteMenu();
            return;
        }
        const total = this.filteredClientes.length;
        if (!total) {
            this.activeIndex = -1;
            return;
        }
        this.activeIndex = this.activeIndex < 0
            ? (delta > 0 ? 0 : total - 1)
            : Math.max(0, Math.min(total - 1, this.activeIndex + delta));
        const item = this.filteredClientes[this.activeIndex];
        if (item) {
            this.$nextTick(() => {
                document.getElementById('cliente-opt-' + item.id_cliente)?.scrollIntoView({ block: 'nearest' });
            });
        }
    },
    onClienteEnter(event) {
        if (this.clienteOpen && this.activeIndex >= 0 && this.filteredClientes[this.activeIndex]) {
            event.preventDefault();
            this.selectCliente(this.filteredClientes[this.activeIndex]);
        }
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
