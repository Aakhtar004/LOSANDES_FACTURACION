@php
$factura = $factura ?? null;
$data = [
    'id' => $factura?->id_factura,
    'user' => auth()->id(),
    'client_name' => old('id_cliente') ? optional($clientes->firstWhere('id_cliente', old('id_cliente')))->nombre_cliente : $factura?->cliente?->nombre_cliente,
    'id_cliente' => old('id_cliente', $factura?->id_cliente ?? ''),
    'fecha_emision' => old('fecha_emision', $factura?->fecha_emision ?? now()->format('Y-m-d')),
    'nro_ingreso' => old('nro_ingreso', $factura?->nro_ingreso ?? ''),
    'mic_referencia' => old('mic_referencia', $factura?->mic_referencia ?? ''),
    'cant_bulto' => old('cant_bulto', $factura?->cant_bulto ?? 0),
    'nota' => old('nota', $factura?->nota ?? ''),
    'estado_factura' => old('estado_factura', $factura && $factura->estado_manual !== false ? $factura->estado_factura : ''),
    'almacenaje_modo_compartido' => (bool) old('almacenaje_modo_compartido', $factura?->almacenaje_modo_compartido ?? false),
];
foreach (config('facturacion.ingreso') as $key => $label) {
    $data['costo_ing_'.$key] = (float) old('costo_ing_'.$key, $factura?->{'costo_ing_'.$key} ?? 0);
}
$salidas = $factura?->salidas->toArray() ?? [];
if ($factura && ! $salidas) {
    $legacy = [];
    foreach (config('facturacion.salida') as $key => $label) {
        $legacy['costo_sal_'.$key] = (float) ($factura->{'costo_sal_'.$key} ?? 0);
    }
    if (array_sum($legacy) > 0) $salidas = [array_merge(['nro_salida' => '1'], $legacy)];
}
$data['salidas'] = old('salidas', $salidas);
$data['pagos'] = old('pagos', $factura?->pagos->map(fn ($p) => [
    'id_pago' => $p->id_pago,
    'monto' => (float) $p->monto, 'fecha' => $p->fecha->format('Y-m-d'), 'moneda' => $p->moneda,
    'tipo_cambio' => (float) $p->tipo_cambio, 'notas' => $p->notas,
])->all() ?? []);
$data['almacenajes'] = old('almacenajes', $factura?->almacenajes->map(fn ($a) => [
    'id_almacenaje' => $a->id_almacenaje,
    'fecha_inicio' => $a->fecha_inicio->format('Y-m-d'), 'fecha_fin' => $a->fecha_fin->format('Y-m-d'),
    'monto_original' => (float) $a->monto_original, 'moneda' => $a->moneda, 'tipo_cambio' => (float) $a->tipo_cambio,
])->all() ?? []);
$data['version'] = $factura?->updated_at?->toISOString();
$clientesList = $clientes->map(fn ($c) => [
    'id_cliente' => $c->id_cliente,
    'nombre_cliente' => $c->nombre_cliente,
    'ruc_cliente' => $c->ruc_cliente,
    'estado' => (bool) $c->estado,
])->values()->all();
@endphp

<form id="factura-form" method="POST" action="{{ $factura ? route('facturas.update', $factura) : route('facturas.store') }}"
      x-data="facturaEditor(@js($data), @js(config('facturacion')), {{ $errors->any() ? 'true' : 'false' }}, @js($clientesList))"
      :class="{'context-visible': contextVisible}"
      @submit="submit($event)">
    @csrf
    @if($factura) @method('PUT') @endif
    <input type="hidden" name="_version" :value="data.version || ''">

    <div class="page-head" x-ref="pageHead">
        <div>
            <h1>{{ $factura ? 'Editar factura #'.$factura->id_factura : 'Nueva factura' }}</h1>
            <p class="subtitle">Registro operativo optimizado · Mantiene salidas múltiples, pagos y almacenaje por períodos</p>
        </div>
        <div class="actions">
            <span class="badge" :class="saveStateClass"><span aria-hidden="true">●</span> <span x-text="saveStateLabel"></span></span>
            <a class="btn" href="{{ route('facturas.index') }}">Cancelar</a>
            <button class="btn primary" :disabled="busy"><x-icon name="check"/><span x-text="busy ? 'Guardando...' : @js($factura ? 'Actualizar factura' : 'Guardar factura')"></span></button>
        </div>
    </div>

    <div class="context-dock invoice-context" x-cloak x-show="contextVisible" x-transition.opacity>
        <div class="context-inner">
            <div class="context-id">
                <div class="context-icon"><x-icon name="edit"/></div>
                <div style="min-width:0">
                    <strong>{{ $factura ? 'Editando factura #'.$factura->id_factura : 'Nueva factura' }}</strong>
                    <div class="context-meta"><span x-text="selectedClientName"></span> · <span x-text="data.nro_ingreso || 'Sin N° ingreso'"></span></div>
                </div>
            </div>
            <div class="context-metrics">
                <span class="context-metric">Total <strong x-text="money(total)"></strong></span>
                <span class="context-metric">Saldo <strong x-text="money(Math.max(0, saldo))"></strong></span>
                <span class="badge" :class="saveStateClass" x-text="saveStateShort"></span>
            </div>
            <div class="context-actions">
                <a class="btn" href="{{ route('facturas.index') }}"><x-icon name="back"/> Cancelar</a>
                <button class="btn primary" :disabled="busy"><x-icon name="check"/><span x-text="busy ? 'Guardando...' : @js($factura ? 'Actualizar' : 'Guardar')"></span></button>
            </div>
        </div>
    </div>

    <div class="flash" x-cloak x-show="draftAvailable">
        <span>Hay un borrador local de esta factura.</span>
        <button type="button" class="btn sm" @click="restoreDraft">Recuperar</button>
        <button type="button" class="btn sm" @click="discardDraft">Descartar</button>
    </div>
    <div class="validation" role="alert" x-cloak x-show="message" x-text="message"></div>

    <div class="invoice-layout">
        <div class="editor-main">
            <nav class="section-jumps no-print" aria-label="Secciones del formulario">
                <a href="#sec-general">01 · Datos</a><a href="#sec-costos">02 · Costos</a><a href="#sec-pagos">03 · Pagos</a><a href="#sec-almacenaje">04 · Almacenaje</a><a href="#sec-notas">05 · Notas</a>
            </nav>

            <section id="sec-general" class="card">
                <div class="card-h"><div><h2><span class="section-index">01</span>Datos generales</h2><p>Información básica del ingreso y del cliente</p></div><span class="badge blue">Requeridos: cliente y fecha</span></div>
                <div class="card-b"><div class="grid3">
                    <div class="field">
                        <label for="id_cliente_search">Cliente <span style="color:var(--bad)">*</span></label>
                        <div class="audit-combo" @click.outside="closeClienteMenu()">
                            <input type="hidden" name="id_cliente" :value="data.id_cliente">
                            <div class="combo-input-wrap">
                                <input id="id_cliente_search"
                                       type="text"
                                       class="control"
                                       autocomplete="off"
                                       role="combobox"
                                       aria-autocomplete="list"
                                       aria-controls="form-cliente-listbox"
                                       :aria-expanded="clienteOpen ? 'true' : 'false'"
                                       :aria-activedescendant="clienteActiveDescendant"
                                       x-ref="clienteInput"
                                       x-model="clienteQuery"
                                       placeholder="Escribir nombre o RUC del cliente..."
                                       @focus="openClienteMenu()"
                                       @input="onClienteInput()"
                                       @keydown.arrow-down.prevent="moveClienteActive(1)"
                                       @keydown.arrow-up.prevent="moveClienteActive(-1)"
                                       @keydown.enter.prevent="onClienteEnter($event)"
                                       @keydown.escape.prevent="closeClienteMenu()">
                                <button type="button" class="combo-clear" x-show="clienteQuery" @click="clearCliente()" aria-label="Limpiar cliente">×</button>
                            </div>
                            <div class="audit-menu" x-cloak x-show="clienteOpen" x-transition.opacity.duration.150ms>
                                <div id="form-cliente-listbox" class="audit-options" role="listbox" aria-label="Lista de clientes">
                                    <template x-for="(cliente, idx) in filteredClientes" :key="cliente.id_cliente">
                                        <button type="button"
                                                role="option"
                                                :id="'form-cliente-opt-' + cliente.id_cliente"
                                                class="audit-option"
                                                :class="{ active: idx === clienteActiveIndex || String(cliente.id_cliente) === String(data.id_cliente) }"
                                                :aria-selected="String(cliente.id_cliente) === String(data.id_cliente) ? 'true' : 'false'"
                                                @mouseenter="clienteActiveIndex = idx"
                                                @click="selectCliente(cliente)">
                                            <span>
                                                <strong x-text="cliente.nombre_cliente + (cliente.estado ? '' : ' (inactivo)')"></strong>
                                                <small x-show="cliente.ruc_cliente" x-text="'RUC: ' + cliente.ruc_cliente"></small>
                                            </span>
                                            <template x-if="String(cliente.id_cliente) === String(data.id_cliente)">
                                                <x-icon name="check"/>
                                            </template>
                                        </button>
                                    </template>
                                    <div class="audit-empty" x-show="filteredClientes.length === 0">No se encontraron clientes.</div>
                                </div>
                                <div class="audit-hint">↑↓ para navegar · Enter para seleccionar · Esc para cerrar</div>
                            </div>
                        </div>
                        @error('id_cliente')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <x-field name="fecha_emision" label="Fecha de emisión *" type="date" x-model="data.fecha_emision" required/>
                    <x-field name="nro_ingreso" label="Nro. ingreso" x-model="data.nro_ingreso" maxlength="255" placeholder="Ej. 0501/26"/>
                    <x-field name="mic_referencia" label="MIC / DTA" x-model="data.mic_referencia" maxlength="255" placeholder="Referencia documental"/>
                    <x-field name="cant_bulto" label="Cantidad de bultos" type="number" x-model.number="data.cant_bulto" min="0" step="1"/>
                    <div class="field">
                        <label for="estado_factura">Estado de factura</label>
                        <select name="estado_factura" id="estado_factura" class="control" x-model="data.estado_factura">
                            <option value="">Automático (recomendado)</option>
                            @foreach(['PENDIENTE','PAGADO','ADEUDADO','CANCELADO'] as $state)<option>{{ $state }}</option>@endforeach
                        </select>
                        <p class="minihelp">Sugerido: <strong x-text="suggested"></strong> · <button type="button" class="link" @click="data.estado_factura=suggested">Usar este</button></p>
                    </div>
                </div></div>
            </section>

            <section id="sec-costos" class="card">
                <div class="card-h"><div><h2><span class="section-index">02</span>Costos de operación</h2><p>Importes por servicio: el subtotal se actualiza mientras escribes</p></div><span class="badge">PEN · dos decimales</span></div>
                <div class="card-b"><div class="costcards">
                    <div class="price-panel">
                        <div class="panel-h"><b>Costos de ingreso</b><span class="badge blue">{{ count(config('facturacion.ingreso')) }} conceptos</span></div>
                        <div class="panel-content">
                            @foreach(config('facturacion.ingreso') as $key => $label)
                                <div class="costrow">
                                    <label for="costo_ing_{{ $key }}">{{ $label }} @if(in_array($key, ['rampa','montacarga']))<span class="badge blue new-badge">NUEVO</span>@endif</label>
                                    <x-amount-control id="costo_ing_{{ $key }}" name="costo_ing_{{ $key }}" data-testid="invoice-cost-{{ $key }}" type="number" min="0" step="0.01" max="99999999.99" inputmode="decimal" x-model.number="data.costo_ing_{{ $key }}"/>
                                </div>
                                @error('costo_ing_'.$key)<p class="field-error">{{ $message }}</p>@enderror
                            @endforeach
                        </div>
                        <div class="panel-total"><span>Subtotal costos de ingreso</span><strong data-testid="invoice-total" x-text="money(total)"></strong></div>
                    </div>

                    <div>
                        <div class="row section-head"><strong>Salidas registradas</strong><button type="button" class="btn primary sm" @click="addSalida"><x-icon name="plus"/> Agregar salida</button></div>
                        <div class="tabs" x-show="data.salidas.length">
                            <template x-for="(s,i) in data.salidas" :key="i"><button type="button" class="tab" :class="{active:salidaActiva===i}" @click="salidaActiva=i" x-text="'Salida '+(s.nro_salida||i+1)"></button></template>
                        </div>
                        <template x-for="(s,i) in data.salidas" :key="i">
                            <div class="price-panel" x-show="salidaActiva===i">
                                <div class="panel-h"><b>Costos de salida <span x-text="s.nro_salida ? '· '+s.nro_salida : ''"></span></b><span class="badge good">{{ count(config('facturacion.salida')) }} conceptos</span></div>
                                <div class="panel-content">
                                    <input x-show="s.id_salida" type="hidden" :name="'salidas['+i+'][id_salida]'" x-model="s.id_salida">
                                    <div class="field"><label :for="'salida-'+i">Número de salida</label><input class="control" :id="'salida-'+i" :name="'salidas['+i+'][nro_salida]'" x-model="s.nro_salida" maxlength="50" placeholder="Ej. 2688/26"></div>
                                    @foreach(config('facturacion.salida') as $key => $label)
                                        <div class="costrow">
                                            <label>{{ $label }} @if(in_array($key, ['rampa','montacarga']))<span class="badge blue new-badge">NUEVO</span>@endif</label>
                                            <x-amount-control data-testid="invoice-salida-{{ $key }}" type="number" min="0" step="0.01" max="99999999.99" inputmode="decimal" x-bind:name="'salidas['+i+'][costo_sal_{{ $key }}]'" x-model.number="s.costo_sal_{{ $key }}"/>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="panel-total"><span>Subtotal salida <span x-text="i+1"></span></span><strong x-text="money(salidaTotal(s))"></strong></div>
                            </div>
                        </template>
                        <div class="row salida-actions" x-show="data.salidas.length">
                            <button type="button" class="btn red sm" @click="removeSalida(salidaActiva)"><x-icon name="trash"/> Eliminar salida</button>
                            <span class="badge good" x-text="data.salidas.length+' salida(s)'"></span>
                        </div>
                        <div class="subtle-box empty" x-show="!data.salidas.length"><x-icon name="file"/><b>Sin salidas registradas</b><span>Agrega una salida solo cuando corresponda.</span></div>
                        <div class="subtle-box row salida-total"><strong>Total costos de salida</strong><strong x-text="money(salidas)"></strong></div>
                    </div>
                </div></div>
            </section>

            <section id="sec-pagos" class="card">
                <div class="card-h"><div><h2><span class="section-index">03</span>Pagos adelantados</h2><p>Registra pagos en PEN o USD con su tipo de cambio</p></div><button type="button" class="btn primary sm" @click="addPago"><x-icon name="plus"/> Agregar pago</button></div>
                <div class="card-b">
                    <div class="tabs" x-show="data.pagos.length"><template x-for="(p,i) in data.pagos" :key="i"><button type="button" class="tab" :class="{active:pagoActivo===i}" @click="pagoActivo=i" x-text="'Pago '+(i+1)+' · '+money(pagoPen(p))"></button></template></div>
                    <template x-for="(p,i) in data.pagos" :key="i">
                        <div x-show="pagoActivo===i">
                            <div class="grid3">
                                <input x-show="p.id_pago" type="hidden" :name="'pagos['+i+'][id_pago]'" x-model="p.id_pago">
                                <div class="field money-field"><label>Monto *</label><x-amount-control currency-expression="p.moneda === 'USD' ? 'US$' : 'S/'" type="number" min="0.01" max="99999999.99" step="0.01" x-bind:name="'pagos['+i+'][monto]'" x-model.number="p.monto" required/></div>
                                <div class="field"><label>Fecha *</label><input class="control" type="date" :name="'pagos['+i+'][fecha]'" x-model="p.fecha" required></div>
                                <div class="field"><label>Moneda</label><select class="control" :name="'pagos['+i+'][moneda]'" x-model="p.moneda"><option value="PEN">Soles (PEN)</option><option value="USD">Dólares (USD)</option></select></div>
                                <div class="field" x-show="p.moneda==='USD'"><label :for="'pago-tc-'+i">Tipo de cambio</label><input class="control input-amount" :id="'pago-tc-'+i" type="number" min="0.0001" max="99999.9999" step="0.0001" x-model.number="p.tipo_cambio" :required="p.moneda==='USD'"></div>
                                <input type="hidden" :name="'pagos['+i+'][tipo_cambio]'" :value="p.moneda==='PEN' ? 1 : p.tipo_cambio">
                                <div class="field payment-notes"><label>Referencia / notas</label><input class="control" :name="'pagos['+i+'][notas]'" maxlength="255" x-model="p.notas" placeholder="Banco, transferencia, comprobante..."></div>
                            </div>
                            <div class="row pago-actions"><span>Equivalente de este pago: <strong x-text="money(pagoPen(p))"></strong></span><button type="button" class="btn red sm" @click="removePago(i)"><x-icon name="trash"/> Eliminar pago</button></div>
                        </div>
                    </template>
                    <div class="empty" x-show="!data.pagos.length"><x-icon name="dollar"/><b>Sin pagos registrados</b>Puedes dejarlo vacío y registrar pagos posteriormente.</div>
                    <div class="grid2 totals-grid"><div class="subtle-box row"><span>Total pagado</span><strong x-text="money(pagado)"></strong></div><div class="subtle-box row"><span>Saldo pendiente</span><strong x-text="money(Math.max(0,saldo))"></strong></div></div>
                </div>
            </section>

            <section id="sec-almacenaje" class="card">
                <div class="card-h"><div><h2><span class="section-index">04</span>Almacenaje por períodos de 30 días</h2><p>Separa los períodos, conserva los importes y controla el rango</p></div><span class="badge warn">Configuración opcional</span></div>
                <div class="card-b">
                    <div class="grid4">
                        <div class="field"><label for="alm-inicio">Fecha inicio</label><input type="date" class="control" id="alm-inicio" x-model="inicio"></div>
                        <div class="field"><label for="alm-fin">Fecha fin</label><input type="date" class="control" id="alm-fin" x-model="fin"></div>
                        <div class="field"><label for="alm-moneda">Moneda</label><select class="control" id="alm-moneda" x-model="moneda" @change="syncAlmacenaje"><option value="PEN">Soles (PEN)</option><option value="USD">Dólares (USD)</option></select></div>
                        <div class="field"><label for="alm-tc">Tipo de cambio</label><input class="control input-amount" id="alm-tc" type="number" min="0.0001" max="99999.9999" step="0.0001" x-model.number="tc" :disabled="moneda==='PEN'" :placeholder="moneda==='PEN'?'No aplica en PEN':'3.7500'" @input="syncAlmacenaje"></div>
                    </div>
                    <div class="row storage-controls"><label class="row"><input type="checkbox" class="check" x-model="data.almacenaje_modo_compartido"> Usar inicio compartido entre períodos</label><input type="hidden" name="almacenaje_modo_compartido" :value="data.almacenaje_modo_compartido?1:0"><button type="button" class="btn sm" @click="generatePeriods"><x-icon name="calendar"/> Generar / actualizar períodos</button></div>
                    <p class="minihelp storage-help" x-text="data.almacenaje_modo_compartido?'Modo compartido: el siguiente período empieza el mismo día que termina el anterior.':'Modo tradicional: el siguiente período comienza un día después del cierre anterior.'"></p>
                    <div class="periodgrid">
                        <template x-for="(a,i) in data.almacenajes" :key="i">
                            <input x-show="a.id_almacenaje" type="hidden" :name="'almacenajes['+i+'][id_almacenaje]'" x-model="a.id_almacenaje">
                            <div class="period">
                                <header><b x-text="'Período '+(i+1)"></b><div class="actions"><label class="row partial-check"><input type="checkbox" class="check" x-model="a.incluir"> Incluir</label><button type="button" class="btn red sm" @click="removePeriodo(i)" :aria-label="'Quitar período '+(i+1)"><x-icon name="trash"/></button></div></header>
                                <small><span x-text="formatDate(a.fecha_inicio)"></span> → <span x-text="formatDate(a.fecha_fin)"></span> · <span x-text="periodDays(a)"></span> días</small>
                                <div class="field money-field"><label x-text="'Monto del período ('+a.moneda+')'"></label><x-amount-control currency-expression="a.moneda === 'USD' ? 'US$' : 'S/'" type="number" min="0" max="99999999.99" step="0.01" x-model.number="a.monto_original" ::disabled="!a.incluir"/></div>
                                <input type="hidden" :name="'almacenajes['+i+'][fecha_inicio]'" :value="a.fecha_inicio"><input type="hidden" :name="'almacenajes['+i+'][fecha_fin]'" :value="a.fecha_fin"><input type="hidden" :name="'almacenajes['+i+'][moneda]'" :value="a.moneda"><input type="hidden" :name="'almacenajes['+i+'][tipo_cambio]'" :value="a.moneda==='PEN'?1:a.tipo_cambio"><input type="hidden" :name="'almacenajes['+i+'][monto_original]'" :value="a.incluir?a.monto_original:0">
                            </div>
                        </template>
                    </div>
                    <div class="subtle-box empty" x-show="!data.almacenajes.length"><b>Sin períodos registrados</b>Selecciona las fechas y presiona «Generar / actualizar períodos».</div>
                    <div class="grid2 totals-grid"><div class="subtle-box"><small class="muted">Total original (<span x-text="moneda"></span>)</small><div class="storage-number" x-text="storageOriginal"></div></div><div class="subtle-box"><small class="muted">Total base (PEN)</small><div class="storage-number" x-text="money(almacenaje)"></div></div></div>
                </div>
            </section>

            <section id="sec-notas" class="card">
                <div class="card-h"><div><h2><span class="section-index">05</span>Notas y observaciones</h2><p>Información complementaria que acompaña la factura</p></div><span class="badge">Máx. 1000 caracteres</span></div>
                <div class="card-b"><div class="field"><label for="nota">Observaciones / notas adicionales</label><textarea class="control" name="nota" id="nota" maxlength="1000" x-model="data.nota" placeholder="Observaciones sobre mercancía, proceso de ingreso o servicios..."></textarea>@error('nota')<p class="field-error">{{ $message }}</p>@enderror</div><div class="field"><label for="motivo">Motivo del cambio (opcional)</label><input class="control" name="motivo" id="motivo" maxlength="500" placeholder="Explica el ajuste para facilitar la trazabilidad." value="{{ old('motivo') }}">@error('motivo')<p class="field-error">{{ $message }}</p>@enderror</div></div>
            </section>
            <div class="actions form-final-actions"><a class="btn" href="{{ route('facturas.index') }}">Cancelar</a><button class="btn primary" :disabled="busy"><x-icon name="check"/> <span x-text="busy?'Guardando...':@js($factura ? 'Guardar cambios' : 'Crear factura')"></span></button></div>
        </div>

        <aside class="sticky-summary">
            <div class="card">
                <div class="card-h"><div><h2>Resumen en tiempo real</h2><p>Los importes se recalculan al modificar campos</p></div><x-icon name="dollar"/></div>
                <div class="card-b"><div class="summary-flex">
                    <div>
                        <div class="summary-line"><span>Ingreso operativo</span><strong x-text="money(ingreso)"></strong></div>
                        <div class="summary-line"><span>Salidas (<span x-text="data.salidas.length"></span>)</span><strong x-text="money(salidas)"></strong></div>
                        <div class="summary-line"><span>Almacenaje en PEN</span><strong x-text="money(almacenaje)"></strong></div>
                        <div class="summary-line paid-line"><span>Abonos recibidos</span><strong x-text="money(pagado)"></strong></div>
                    </div>
                    <div>
                        <div class="summary-total"><small>TOTAL FACTURA</small><strong data-testid="invoice-total-summary" x-text="money(total)"></strong></div>
                        <div class="summary-line"><span>Saldo por cobrar</span><strong x-text="money(Math.max(0,saldo))"></strong></div>
                        <div class="summary-line"><span>Estado sugerido</span><span class="badge warn" data-testid="invoice-status" x-text="suggested"></span></div>
                        <div class="separator"></div>
                        <button class="btn primary" style="width:100%" :disabled="busy"><x-icon name="check"/> <span x-text="busy?'Guardando...':@js($factura ? 'Actualizar factura' : 'Guardar factura')"></span></button>
                        <p class="minihelp" role="status" x-text="draftMessage || 'Tus cambios pendientes se recuperan como borrador local.'"></p>
                    </div>
                </div></div>
            </div>
            <div class="note summary-note"><b>Información del sistema</b><br>El guardado utiliza una transacción de base de datos. El PDF muestra el almacenaje en USD por separado y el saldo interno incluye su equivalente en PEN.</div>
        </aside>
    </div>
</form>
