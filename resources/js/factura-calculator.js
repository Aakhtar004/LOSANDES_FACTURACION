/**
 * Calculadora de Facturas - Alpine.js Component
 * Incluye gestión de almacenaje mensual
 */

document.addEventListener('alpine:init', () => {
    console.log('🔧 Alpine.js inicializado - Registrando facturaCalculator');
    
    Alpine.data('facturaCalculator', (initialData = {}, almacenajesExistentes = [], fechaInicio = '', fechaFin = '', moneda = 'PEN', tipoCambio = 1.0000, salidasExistentes = [], pagosExistentes = [], estadoActual = '') => {
        console.log('📊 facturaCalculator - Datos iniciales recibidos:', initialData);
        console.log('📦 Almacenajes existentes:', almacenajesExistentes);
        console.log('💱 Moneda:', moneda, 'Tipo Cambio:', tipoCambio);
        
        return {
            // Costos de Ingreso
            costo_ing_balanza: parseFloat(initialData.costo_ing_balanza) || 0,
            costo_ing_zofra: parseFloat(initialData.costo_ing_zofra) || 0,
            costo_ing_formato: parseFloat(initialData.costo_ing_formato) || 0,
            costo_ing_descarga: parseFloat(initialData.costo_ing_descarga) || 0,
            costo_ing_hora_extra: parseFloat(initialData.costo_ing_hora_extra) || 0,
            costo_ing_tramite: parseFloat(initialData.costo_ing_tramite) || 0,
            costo_ing_tarja: parseFloat(initialData.costo_ing_tarja) || 0,
            
            // Costos de Salida
            costo_sal_balanza: parseFloat(initialData.costo_sal_balanza) || 0,
            costo_sal_zofra: parseFloat(initialData.costo_sal_zofra) || 0,
            costo_sal_formato: parseFloat(initialData.costo_sal_formato) || 0,
            costo_sal_carga: parseFloat(initialData.costo_sal_carga) || 0,
            costo_sal_hora_extra: parseFloat(initialData.costo_sal_hora_extra) || 0,
            costo_sal_tramite: parseFloat(initialData.costo_sal_tramite) || 0,
            
            // Almacenaje por períodos de 30 días
            almacenaje: {
                fechaInicio: fechaInicio || '',
                fechaFin:    fechaFin    || '',
                moneda:      moneda      || 'PEN',
                tipoCambio:  parseFloat(tipoCambio) || 1.0000,
                modoCompartido: Boolean(Number(initialData.almacenaje_modo_compartido ?? 0)),
                periodos:      [],
                totalOriginal: 0,
                totalBase:     0
            },

            // Salidas múltiples
            salidas:      [],
            salidaActiva: 0,

            // Pagos adelantados
            pagos:       [],
            pagoActivo:  0,
            estadoFactura: estadoActual || '',   // valor del select (vacío = auto)
            
            // Inicialización
            init() {
                console.log('✅ facturaCalculator inicializado con valores:', this.$data);
                console.log('💰 Total inicial calculado:', this.total);
                
                // Cargar almacenajes existentes si hay
                if (almacenajesExistentes && almacenajesExistentes.length > 0) {
                    console.log('✅ Cargando almacenajes existentes...');
                    this.almacenaje.periodos = almacenajesExistentes.map((alm, index) => {
                        const inicio = new Date(alm.fecha_inicio + 'T00:00:00');
                        const fin = new Date(alm.fecha_fin + 'T00:00:00');
                        const dias = Math.ceil((fin - inicio) / (1000 * 60 * 60 * 24)) + 1;
                        const parcial = dias < 30;
                        
                        return {
                            label: `Período ${index + 1}`,
                            inicio: alm.fecha_inicio,
                            fin: alm.fecha_fin,
                            dias: dias,
                            parcial: parcial,
                            incluir: alm.incluir !== undefined ? Boolean(alm.incluir) : true,
                            monto: parseFloat(alm.monto_original) || 0
                        };
                    });
                    this.calcularTotalAlmacenaje();
                    console.log('✅ Almacenajes cargados:', this.almacenaje.periodos);
                } else {
                    console.log('ℹ️ No hay almacenajes existentes para cargar');
                }
                
                // Cargar salidas existentes (nueva tabla o legacy)
                if (salidasExistentes && salidasExistentes.length > 0) {
                    console.log('✅ Cargando salidas existentes...');
                    this.salidas = salidasExistentes.map(s => ({
                        nro_salida:           s.nro_salida           || '',
                        costo_sal_balanza:    parseFloat(s.costo_sal_balanza)    || 0,
                        costo_sal_zofra:      parseFloat(s.costo_sal_zofra)      || 0,
                        costo_sal_formato:    parseFloat(s.costo_sal_formato)    || 0,
                        costo_sal_carga:      parseFloat(s.costo_sal_carga)      || 0,
                        costo_sal_hora_extra: parseFloat(s.costo_sal_hora_extra) || 0,
                        costo_sal_tramite:    parseFloat(s.costo_sal_tramite)    || 0,
                    }));
                    this.salidaActiva = 0;
                    console.log('✅ Salidas cargadas:', this.salidas);
                } else {
                    console.log('ℹ️ No hay salidas existentes para cargar');
                }

                // Cargar pagos existentes
                if (pagosExistentes && pagosExistentes.length > 0) {
                    this.pagos = pagosExistentes.map(p => ({
                        monto:       parseFloat(p.monto)       || 0,
                        fecha:       p.fecha                  || '',
                        moneda:      p.moneda                 || 'PEN',
                        tipo_cambio: parseFloat(p.tipo_cambio) || 1.0000,
                        notas:       p.notas                  || '',
                    }));
                    this.pagoActivo = 0;
                }

                // Watch para detectar cambios en los costos
                this.$watch('costo_ing_balanza', value => console.log('💵 costo_ing_balanza cambió a:', value));
                this.$watch('almacenaje.totalBase', value => console.log('💰 Total almacenaje base cambió a:', value));
                this.$watch('total', value => console.log('💰 Total recalculado:', value));
            },
            
            /**
             * Formatea la fecha en formato DD/MM/YYYY
             */
            formatearFecha(fecha) {
                const [year, month, day] = fecha.split('-');
                return `${day}/${month}/${year}`;
            },
            
            /**
             * Genera/actualiza los períodos de 30 días de almacenaje.
             * SMART MERGE: conserva los montos ya ingresados en períodos existentes.
             * Solo agrega períodos nuevos y elimina los que ya no encajan en el rango.
             * NO hace un reemplazo total del array para no perder datos ingresados.
             */
            generarPeriodos() {
                if (!this.almacenaje.fechaInicio || !this.almacenaje.fechaFin) {
                    this.almacenaje.periodos = [];
                    return;
                }

                const periodosPrevios = [...this.almacenaje.periodos];

                // PROTECCIÓN: no permitir que fechaFin elimine períodos que ya tienen monto
                const minSegura = this.minFechaFinSegura;
                if (minSegura && this.almacenaje.fechaFin < minSegura) {
                    alert(
                        `⚠️ No puedes reducir la fecha de fin hasta esa fecha.\n\n` +
                        `Hay períodos con montos registrados cuya cobertura llega hasta: ${minSegura}\n\n` +
                        `Si necesitas eliminar esos períodos, usa el botón 🗑 de cada uno primero.`
                    );
                    // Revertir la fecha al mínimo permitido
                    this.almacenaje.fechaFin = minSegura;
                    return;
                }

                const inicio = new Date(this.almacenaje.fechaInicio + 'T00:00:00');
                const fin    = new Date(this.almacenaje.fechaFin   + 'T00:00:00');

                if (inicio > fin) {
                    alert('La fecha de inicio debe ser anterior o igual a la fecha de fin');
                    return;
                }

                // Construir el set de períodos que DEBERÍAN existir según las fechas actuales
                const periodosNuevos = [];
                let fechaActual = new Date(inicio);

                while (fechaActual <= fin) {
                    const fIni = new Date(fechaActual);
                    const fFin = new Date(fechaActual);
                    fFin.setDate(fFin.getDate() + 29);

                    if (fFin > fin) {
                        fFin.setTime(fin.getTime());
                    }

                    const inicioStr = fIni.toISOString().split('T')[0];
                    const finStr    = fFin.toISOString().split('T')[0];

                    // Buscar período existente por fecha de INICIO (el fin puede cambiar si se ajusta fechaFin)
                    const existente = periodosPrevios.find(
                        p => p.inicio === inicioStr
                    );
                    const respaldo = periodosPrevios[periodosNuevos.length];

                    periodosNuevos.push({
                        label:   `Período ${periodosNuevos.length + 1}`,
                        inicio:  inicioStr,
                        fin:     finStr,
                        dias:    Math.ceil((fFin - fIni) / (1000 * 60 * 60 * 24)) + 1,
                        parcial: fFin < new Date(fin.getTime()),
                        incluir: existente ? existente.incluir : (respaldo ? respaldo.incluir : true),
                        monto:   existente ? existente.monto   : (respaldo ? respaldo.monto : 0)
                    });

                    if (fFin.getTime() >= fin.getTime()) {
                        break;
                    }

                    if (this.almacenaje.modoCompartido) {
                        fechaActual = new Date(fFin);
                    } else {
                        fechaActual = new Date(fFin);
                        fechaActual.setDate(fechaActual.getDate() + 1);
                    }
                }

                this.almacenaje.periodos = periodosNuevos;
                this.calcularTotalAlmacenaje();
            },

            /**
             * Elimina un período de almacenaje con confirmación.
             * Si el período tiene un monto > 0 pide confirmación explícita.
             */
            deletePeriodo(index) {
                const periodo = this.almacenaje.periodos[index];
                if (!periodo) return;

                let mensaje = `¿Eliminar el ${periodo.label} (${periodo.inicio} → ${periodo.fin})?`;
                if (parseFloat(periodo.monto) > 0) {
                    mensaje = `⚠️ El ${periodo.label} tiene un monto de ${periodo.monto} registrado.\n\n¿Estás seguro de que deseas eliminarlo? Esta acción no se puede deshacer.`;
                }

                if (!confirm(mensaje)) return;

                this.almacenaje.periodos.splice(index, 1);

                // Re-etiquetar los períodos restantes
                this.almacenaje.periodos.forEach((p, i) => {
                    p.label = `Período ${i + 1}`;
                });

                this.calcularTotalAlmacenaje();
            },

            /**
             * Fecha mínima permitida para fechaFin:
             * el fin más tardío de todos los períodos que tienen monto > 0.
             * Si ningún período tiene monto, no hay restricción (devuelve '').
             */
            get minFechaFinSegura() {
                const conMonto = this.almacenaje.periodos.filter(
                    p => p.incluir && parseFloat(p.monto) > 0
                );
                if (conMonto.length === 0) return '';
                return conMonto.reduce((max, p) => p.fin > max ? p.fin : max, '');
            },


            calcularTotalAlmacenaje() {
                // Calcular total original (en la moneda seleccionada)
                this.almacenaje.totalOriginal = this.almacenaje.periodos.reduce((sum, periodo) => {
                    if (periodo.incluir) {
                        return sum + parseFloat(periodo.monto || 0);
                    }
                    return sum;
                }, 0);
                
                // Calcular total base (siempre en PEN)
                if (this.almacenaje.moneda === 'USD') {
                    this.almacenaje.totalBase = this.almacenaje.totalOriginal * parseFloat(this.almacenaje.tipoCambio || 1);
                } else {
                    this.almacenaje.totalBase = this.almacenaje.totalOriginal;
                }
                
                console.log('💰 Total Original:', this.almacenaje.totalOriginal, this.almacenaje.moneda);
                console.log('💰 Total Base (PEN):', this.almacenaje.totalBase);
            },
            
            /**
             * Calcula el total sumando todos los costos (siempre en PEN)
             */
            get total() {
                const ingreso =
                    parseFloat(this.costo_ing_balanza    || 0) +
                    parseFloat(this.costo_ing_zofra      || 0) +
                    parseFloat(this.costo_ing_formato    || 0) +
                    parseFloat(this.costo_ing_descarga   || 0) +
                    parseFloat(this.costo_ing_hora_extra || 0) +
                    parseFloat(this.costo_ing_tramite    || 0) +
                    parseFloat(this.costo_ing_tarja      || 0) +
                    parseFloat(this.almacenaje.totalBase || 0);

                return ingreso + this.totalSalidas;
            },

            /**
             * Suma de todas las salidas — GETTER REACTIVO.
             * Alpine rastrea this.salidas[i].costo_sal_* automáticamente.
             */
            get totalSalidas() {
                return this.salidas.reduce((sum, s) => {
                    return sum
                         + (parseFloat(s.costo_sal_balanza)    || 0)
                         + (parseFloat(s.costo_sal_zofra)      || 0)
                         + (parseFloat(s.costo_sal_formato)    || 0)
                         + (parseFloat(s.costo_sal_carga)      || 0)
                         + (parseFloat(s.costo_sal_hora_extra) || 0)
                         + (parseFloat(s.costo_sal_tramite)    || 0);
                }, 0);
            },

            
            /**
             * Añade una nueva salida vacía.
             */
            agregarSalida() {
                this.salidas.push({
                    nro_salida:           '',
                    costo_sal_balanza:    0,
                    costo_sal_zofra:      0,
                    costo_sal_formato:    0,
                    costo_sal_carga:      0,
                    costo_sal_hora_extra: 0,
                    costo_sal_tramite:    0,
                });
                this.salidaActiva = this.salidas.length - 1;
            },

            /**
             * Elimina una salida con confirmación si tiene montos.
             */
            eliminarSalida(index) {
                const s = this.salidas[index];
                if (!s) return;
                const sub = this.subtotalSalida(index);
                let msg = `¿Eliminar Salida ${index + 1}?`;
                if (sub > 0) {
                    msg = `⚠️ La Salida ${index + 1} tiene un subtotal de S/ ${sub.toFixed(2)}.\n¿Estás seguro de que deseas eliminarla?`;
                }
                if (!confirm(msg)) return;
                this.salidas.splice(index, 1);
                if (this.salidaActiva >= this.salidas.length) {
                    this.salidaActiva = Math.max(0, this.salidas.length - 1);
                }
                this.recalcularTotalSalidas();
            },

            /**
             * Calcula el subtotal de una salida individual (usado en eliminarSalida).
             */
            subtotalSalida(index) {
                const s = this.salidas[index];
                if (!s) return 0;
                return (parseFloat(s.costo_sal_balanza)    || 0)
                     + (parseFloat(s.costo_sal_zofra)      || 0)
                     + (parseFloat(s.costo_sal_formato)    || 0)
                     + (parseFloat(s.costo_sal_carga)      || 0)
                     + (parseFloat(s.costo_sal_hora_extra) || 0)
                     + (parseFloat(s.costo_sal_tramite)    || 0);
            },

            /**
             * Subtotal de costos de ingreso (getter reactivo).
             */
            get subtotalIngreso() {
                return (parseFloat(this.costo_ing_balanza)    || 0)
                     + (parseFloat(this.costo_ing_zofra)      || 0)
                     + (parseFloat(this.costo_ing_formato)    || 0)
                     + (parseFloat(this.costo_ing_descarga)   || 0)
                     + (parseFloat(this.costo_ing_hora_extra) || 0)
                     + (parseFloat(this.costo_ing_tramite)    || 0)
                     + (parseFloat(this.costo_ing_tarja)      || 0)
                     + (parseFloat(this.almacenaje.totalBase) || 0);
            },

            /**
             * Total de todos los pagos convertidos a PEN — GETTER REACTIVO.
             */
            get totalPagosPen() {
                return this.pagos.reduce((sum, p) => {
                    const monto = parseFloat(p.monto) || 0;
                    const tc    = parseFloat(p.tipo_cambio) || 1;
                    return sum + (p.moneda === 'USD' ? monto * tc : monto);
                }, 0);
            },

            /**
             * Saldo pendiente = Total factura − Total pagado en PEN.
             */
            get saldoPendiente() {
                return this.total - this.totalPagosPen;
            },

            /**
             * Estado sugerido en tiempo real (misma lógica que el backend).
             * Sin salidas + sin pagos → PENDIENTE
             * Sin salidas + con pagos → PAGADO
             * Con salidas + saldo > 0 → ADEUDADO
             * Con salidas + saldo ≤ 0 → CANCELADO
             */
            get estadoSugerido() {
                const tieneSalidas = this.salidas.length > 0;
                if (tieneSalidas) {
                    return this.saldoPendiente <= 0 ? 'CANCELADO' : 'ADEUDADO';
                }
                return this.totalPagosPen > 0 ? 'PAGADO' : 'PENDIENTE';
            },

            /**
             * Añade un nuevo pago vacío.
             */
            agregarPago() {
                this.pagos.push({
                    monto:       0,
                    fecha:       new Date().toISOString().slice(0, 10),
                    moneda:      'PEN',
                    tipo_cambio: 1.0000,
                    notas:       '',
                });
                this.pagoActivo = this.pagos.length - 1;
            },

            /**
             * Elimina un pago con confirmación.
             */
            eliminarPago(index) {
                const p = this.pagos[index];
                if (!p) return;
                const monto = parseFloat(p.monto) || 0;
                const msg = monto > 0
                    ? `⚠️ El Pago ${index + 1} registra ${p.moneda} ${monto.toFixed(2)}.\n¿Estás seguro de que deseas eliminarlo?`
                    : `¿Eliminar Pago ${index + 1}?`;
                if (!confirm(msg)) return;
                this.pagos.splice(index, 1);
                if (this.pagoActivo >= this.pagos.length) {
                    this.pagoActivo = Math.max(0, this.pagos.length - 1);
                }
            },
        };
    });
});
