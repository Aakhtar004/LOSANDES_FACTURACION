/**
 * Modal Component - Alpine.js
 * Componente de modal con gestión de foco y accesibilidad
 */

document.addEventListener('alpine:init', () => {
    Alpine.data('modal', (name, initialShow = false) => ({
        show: initialShow,
        name: name,
        
        /**
         * Obtiene todos los elementos enfocables del modal
         */
        focusables() {
            const selector = 'a, button, input:not([type=\'hidden\']), textarea, select, details, [tabindex]:not([tabindex=\'-1\'])';
            return [...this.$el.querySelectorAll(selector)]
                .filter(el => !el.hasAttribute('disabled'));
        },
        
        /**
         * Primer elemento enfocable
         */
        firstFocusable() {
            return this.focusables()[0];
        },
        
        /**
         * Último elemento enfocable
         */
        lastFocusable() {
            return this.focusables().slice(-1)[0];
        },
        
        /**
         * Siguiente elemento enfocable
         */
        nextFocusable() {
            return this.focusables()[this.nextFocusableIndex()] || this.firstFocusable();
        },
        
        /**
         * Elemento enfocable previo
         */
        prevFocusable() {
            return this.focusables()[this.prevFocusableIndex()] || this.lastFocusable();
        },
        
        /**
         * Índice del siguiente elemento enfocable
         */
        nextFocusableIndex() {
            return (this.focusables().indexOf(document.activeElement) + 1) % (this.focusables().length + 1);
        },
        
        /**
         * Índice del elemento enfocable previo
         */
        prevFocusableIndex() {
            return Math.max(0, this.focusables().indexOf(document.activeElement)) - 1;
        },
        
        /**
         * Inicialización del componente
         */
        init() {
            this.$watch('show', value => {
                if (value) {
                    document.body.classList.add('overflow-y-hidden');
                    if (this.$el.hasAttribute('data-focusable')) {
                        setTimeout(() => {
                            const firstEl = this.firstFocusable();
                            if (firstEl) firstEl.focus();
                        }, 100);
                    }
                } else {
                    document.body.classList.remove('overflow-y-hidden');
                }
            });
        },
        
        /**
         * Cierra el modal
         */
        close() {
            this.show = false;
        },
        
        /**
         * Abre el modal
         */
        open() {
            this.show = true;
        },
        
        /**
         * Maneja el evento de abrir modal
         */
        handleOpenModal(event) {
            if (event.detail === this.name) {
                this.open();
            }
        },
        
        /**
         * Maneja el evento de cerrar modal
         */
        handleCloseModal(event) {
            if (event.detail === this.name) {
                this.close();
            }
        },
        
        /**
         * Maneja la tecla Tab
         */
        handleTab(event) {
            if (!event.shiftKey) {
                const next = this.nextFocusable();
                if (next) next.focus();
            }
        },
        
        /**
         * Maneja Shift+Tab
         */
        handleShiftTab(event) {
            const prev = this.prevFocusable();
            if (prev) prev.focus();
        }
    }));
});
