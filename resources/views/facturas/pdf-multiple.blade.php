<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Facturas Múltiples</title>
    <style>
        @page {
            margin: 2mm 3mm;
            size: A4 portrait;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 8px;
            line-height: 1.3;
        }
        
        .page {
            width: 100%;
            page-break-after: always;
        }
        
        .page:last-child {
            page-break-after: avoid;
        }
        
        /* Layout principal con inline-block */
        .layout-container {
            width: 100%;
            font-size: 0;
        }
        
        .layout-cell {
            width: 101mm;
            height: 144mm;
            display: inline-block;
            vertical-align: top;
            padding: 0.5mm;
            box-sizing: border-box;
            font-size: 8px;
        }
        
        .layout-cell:nth-child(2n+1) {
            margin-right: 2mm;
        }
        
        .layout-cell:nth-child(1),
        .layout-cell:nth-child(2) {
            margin-bottom: 3mm;
        }
        
        .factura-wrapper {
            width: 100%;
            height: 100%;
            border: 0.5px solid #333;
            padding: 1.5mm 1mm;
            box-sizing: border-box;
        }
        
        /* Header */
        .factura-header {
            border-bottom: 1px solid #333;
        }
        
        .header-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        
        .logo-cell {
            width: 22px;
            padding: 1.5px;
            text-align: center;
            border-right: 0.5px solid #ddd;
        }
        
        .logo {
            max-width: 20px;
            height: auto;
        }
        
        .company-cell {
            padding: 1.5px 1.5mm;
            vertical-align: top;
            word-wrap: break-word;
        }
        
        .company-name {
            font-size: 9px;
            font-weight: bold;
            color: #1e40af;
            margin-bottom: 1px;
        }
        
        .company-subtitle {
            font-size: 6.5px;
            color: #666;
        }
        
        .fecha-cell {
            width: 48px;
            padding: 1.5px;
            border-left: 0.5px solid #ddd;
            text-align: center;
            vertical-align: middle;
        }
        
        .fecha-label {
            font-size: 6px;
            color: #666;
            margin-bottom: 1px;
        }
        
        .fecha-value {
            font-size: 7.5px;
            font-weight: bold;
            color: #1e40af;
        }
        
        /* Info Section */
        .info-section {
            border-bottom: 1px solid #333;
            padding: 1mm 0;
        }
        
        .info-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        
        .info-column {
            width: 50%;
            padding: 1.5mm 1.2mm;
            vertical-align: top;
            word-wrap: break-word;
        }
        
        .info-column:first-child {
            border-right: 0.5px solid #ddd;
        }
        
        .info-label {
            font-size: 6px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 1px;
        }
        
        .info-value {
            font-size: 7.5px;
            font-weight: bold;
            color: #333;
        }
        
        /* Costos Section */
        .costos-section {
            border-bottom: 1px solid #333;
            padding: 1mm 0;
        }
        
        .costos-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        
        .costos-column {
            width: 50%;
            padding: 1.5mm 1.2mm;
            vertical-align: top;
        }
        
        .costos-column.ingreso {
            border-right: 0.5px solid #ddd;
            background-color: #eff6ff;
        }
        
        .costos-column.salida {
            background-color: #f0fdf4;
        }
        
        .costos-header {
            font-size: 7px;
            font-weight: bold;
            margin-bottom: 1mm;
            padding-bottom: 0.8mm;
            border-bottom: 0.5px solid #ddd;
        }
        
        .costos-header.ingreso {
            color: #2563eb;
        }
        
        .costos-header.salida {
            color: #059669;
        }
        
        .costo-item {
            display: table;
            width: 100%;
            font-size: 6.5px;
            margin-bottom: 0.6mm;
        }
        
        .costo-label {
            display: table-cell;
            width: 55%;
            color: #666;
        }
        
        .costo-value {
            display: table-cell;
            width: 45%;
            text-align: right;
            font-weight: bold;
        }
        
        /* Almacenaje Section */
        .almacenaje-section {
            background-color: #fef3c7;
            border-left: 2px solid #f59e0b;
            padding: 1.5mm 1.2mm;
            margin: 1mm 0;
        }
        
        .almacenaje-header {
            font-size: 7px;
            font-weight: bold;
            color: #92400e;
            margin-bottom: 1mm;
        }
        
        .almacenaje-items {
            margin-bottom: 1mm;
            font-size: 6.5px;
        }
        
        .almacenaje-periodo {
            margin: 2px 0;
            color: #78350f;
        }
        
        .almacenaje-periodo .fecha {
            font-weight: 600;
        }
        
        .almacenaje-periodo .monto {
            float: right;
        }
        
        .almacenaje-total {
            font-size: 7px;
            font-weight: bold;
            color: #92400e;
            padding-top: 0.8mm;
            border-top: 0.5px solid #f59e0b;
        }
        
        .almacenaje-conversion {
            font-size: 6px;
            color: #78350f;
            margin-top: 0.8mm;
            font-style: italic;
        }
        
        /* Total Section */
        .total-section {
            padding: 1.5mm 1.2mm;
        }
        
        .subtotales {
            margin-bottom: 1.2mm;
        }
        
        .subtotal-item {
            font-size: 6.5px;
            margin-bottom: 0.8mm;
            display: table;
            width: 100%;
        }
        
        .subtotal-label {
            display: table-cell;
            color: #666;
        }
        
        .subtotal-value {
            display: table-cell;
            text-align: right;
            font-weight: bold;
        }
        
        .total-box {
            background-color: #2563eb;
            color: white;
            padding: 1.5mm;
            text-align: center;
        }
        
        .total-label {
            font-size: 6px;
            margin-bottom: 0.8mm;
        }
        
        .total-amount {
            font-size: 10px;
            font-weight: bold;
        }
        
        /* Footer */
        .factura-footer {
            font-size: 5.5px;
            color: #999;
            text-align: center;
            padding: 1.2mm;
            border-top: 0.5px solid #ddd;
            margin-top: 1.2mm;
        }
    </style>
</head>
<body>
@foreach($pages as $pageIndex => $pageFacturas)
<div class="page">
<div class="layout-container">
@foreach($pageFacturas as $facturaData)
<div class="layout-cell">
<div class="factura-wrapper">
                        <!-- Header -->
                        <div class="factura-header">
                            <table class="header-table">
                                <tr>
                                    <td class="logo-cell">
                                        <img src="{{ public_path('images/logo-andes.png') }}" alt="Logo" class="logo">
                                    </td>
                                    <td class="company-cell">
                                        <div class="company-name">LOS ANDES DE AMERICA E.I.R.L.</div>
                                        <div class="company-subtitle">DEPÓSITO FRANCO PÚBLICO</div>
                                    </td>
                                    <td class="fecha-cell">
                                        <div class="fecha-label">FECHA</div>
                                        <div class="fecha-value">{{ \Carbon\Carbon::parse($facturaData['factura']->fecha_emision)->format('d/m/Y') }}</div>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        <!-- Info Section -->
                        <div class="info-section">
                            <table class="info-table">
                                <tr>
                                    <td class="info-column">
                                        <div class="info-label">Cliente</div>
                                        <div class="info-value">{{ $facturaData['factura']->cliente->nombre_cliente ?? 'N/A' }}</div>
                                        <div style="font-size: 6px; color: #666; margin-top: 1.5px;">
                                            RUC: {{ $facturaData['factura']->cliente->ruc_cliente ?? 'N/A' }}
                                        </div>
                                    </td>
                                    <td class="info-column">
                                        <div class="info-label">Referencia</div>
                                        <div class="info-value">
                                            Nro. Ingreso: {{ $facturaData['factura']->nro_ingreso }}<br>
                                            Factura: #{{ $facturaData['factura']->id_factura }}<br>
                                            MIC: #{{ $facturaData['factura']->mic_referencia }}<br>
                                            Bultos: #{{ $facturaData['factura']->cant_bulto }}
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        <!-- Costos Section -->
                        <div class="costos-section">
                            <table class="costos-table">
                                <tr>
                                    <td class="costos-column ingreso">
                                        <div class="costos-header ingreso">COSTOS DE INGRESO</div>
                                        <div class="costo-item">
                                            <span class="costo-label">Balanza:</span>
                                            <span class="costo-value">{{ number_format($facturaData['factura']->costo_ing_balanza, 2) }}</span>
                                        </div>
                                        <div class="costo-item">
                                            <span class="costo-label">Zofra:</span>
                                            <span class="costo-value">{{ number_format($facturaData['factura']->costo_ing_zofra, 2) }}</span>
                                        </div>
                                        <div class="costo-item">
                                            <span class="costo-label">Formato:</span>
                                            <span class="costo-value">{{ number_format($facturaData['factura']->costo_ing_formato, 2) }}</span>
                                        </div>
                                        <div class="costo-item">
                                            <span class="costo-label">Descarga:</span>
                                            <span class="costo-value">{{ number_format($facturaData['factura']->costo_ing_descarga, 2) }}</span>
                                        </div>
                                        <div class="costo-item">
                                            <span class="costo-label">Hora Extra:</span>
                                            <span class="costo-value">{{ number_format($facturaData['factura']->costo_ing_hora_extra, 2) }}</span>
                                        </div>
                                        <div class="costo-item">
                                            <span class="costo-label">Trámite:</span>
                                            <span class="costo-value">{{ number_format($facturaData['factura']->costo_ing_tramite, 2) }}</span>
                                        </div>
                                        <div class="costo-item">
                                            <span class="costo-label">Tarja:</span>
                                            <span class="costo-value">{{ number_format($facturaData['factura']->costo_ing_tarja, 2) }}</span>
                                        </div>
                                    </td>
                                    <td class="costos-column salida">
                                        <div class="costos-header salida">COSTOS DE SALIDA</div>
                                        @php $f = $facturaData['factura']; @endphp
                                        @if($f->salidas && $f->salidas->count() > 0)
                                            @php
                                                $totBal = $f->salidas->sum('costo_sal_balanza');
                                                $totZof = $f->salidas->sum('costo_sal_zofra');
                                                $totFmt = $f->salidas->sum('costo_sal_formato');
                                                $totCar = $f->salidas->sum('costo_sal_carga');
                                                $totHex = $f->salidas->sum('costo_sal_hora_extra');
                                                $totTrm = $f->salidas->sum('costo_sal_tramite');
                                            @endphp
                                            <div class="costo-item"><span class="costo-label">Balanza S.:</span><span class="costo-value">{{ number_format($totBal, 2) }}</span></div>
                                            <div class="costo-item"><span class="costo-label">Zofra S.:</span><span class="costo-value">{{ number_format($totZof, 2) }}</span></div>
                                            <div class="costo-item"><span class="costo-label">Formato S.:</span><span class="costo-value">{{ number_format($totFmt, 2) }}</span></div>
                                            <div class="costo-item"><span class="costo-label">Carga:</span><span class="costo-value">{{ number_format($totCar, 2) }}</span></div>
                                            <div class="costo-item"><span class="costo-label">Hora Ex. S.:</span><span class="costo-value">{{ number_format($totHex, 2) }}</span></div>
                                            <div class="costo-item"><span class="costo-label">Trámite S.:</span><span class="costo-value">{{ number_format($totTrm, 2) }}</span></div>
                                        @else
                                            <div class="costo-item"><span class="costo-label">Balanza S.:</span><span class="costo-value">{{ number_format($f->costo_sal_balanza, 2) }}</span></div>
                                            <div class="costo-item"><span class="costo-label">Zofra S.:</span><span class="costo-value">{{ number_format($f->costo_sal_zofra, 2) }}</span></div>
                                            <div class="costo-item"><span class="costo-label">Formato S.:</span><span class="costo-value">{{ number_format($f->costo_sal_formato, 2) }}</span></div>
                                            <div class="costo-item"><span class="costo-label">Carga:</span><span class="costo-value">{{ number_format($f->costo_sal_carga, 2) }}</span></div>
                                            <div class="costo-item"><span class="costo-label">Hora Ex. S.:</span><span class="costo-value">{{ number_format($f->costo_sal_hora_extra, 2) }}</span></div>
                                            <div class="costo-item"><span class="costo-label">Trámite S.:</span><span class="costo-value">{{ number_format($f->costo_sal_tramite, 2) }}</span></div>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        <!-- Almacenaje Section -->
                        @if($facturaData['factura']->almacenajes && $facturaData['factura']->almacenajes->count() > 0)
                        <div class="almacenaje-section">
                            <div class="almacenaje-header">ALMACENAJE ({{ $facturaData['factura']->almacenajes->first()->moneda }})</div>
                            <div class="almacenaje-items">
                                @foreach($facturaData['factura']->almacenajes as $almacenaje)
                                <div class="almacenaje-periodo">
                                    <span class="fecha">{{ \Carbon\Carbon::parse($almacenaje->fecha_inicio)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($almacenaje->fecha_fin)->format('d/m/Y') }}</span>
                                    <span class="monto">{{ $facturaData['factura']->almacenajes->first()->moneda === 'USD' ? '$' : 'S/' }} {{ number_format($almacenaje->monto_original, 2) }}</span>
                                </div>
                                @endforeach
                            </div>
                            <div class="almacenaje-total">
                                Total: {{ $facturaData['factura']->almacenajes->first()->moneda === 'USD' ? '$' : 'S/' }} {{ number_format($facturaData['factura']->almacenajes->sum('monto_original'), 2) }}
                            </div>
                            @if($facturaData['factura']->almacenajes->first()->moneda === 'USD' && $facturaData['factura']->almacenajes->first()->tipo_cambio)
                            <div class="almacenaje-conversion">
                                TC: {{ number_format($facturaData['factura']->almacenajes->first()->tipo_cambio, 4) }} = S/ {{ number_format($facturaData['factura']->almacenajes->sum('monto_base'), 2) }}
                            </div>
                            @endif
                        </div>
                        @endif
                        
                        <!-- Total Section -->
                        <div class="total-section">
                            <div class="subtotales">
                                <div class="subtotal-item">
                                    <span class="subtotal-label">Subtotal Ingreso:</span>
                                    <span class="subtotal-value">{{ number_format($facturaData['subtotalIngreso'], 2) }}</span>
                                </div>
                                <div class="subtotal-item">
                                    <span class="subtotal-label">Subtotal Salida:</span>
                                    <span class="subtotal-value">{{ number_format($facturaData['subtotalSalida'], 2) }}</span>
                                </div>
                            </div>
                            <div class="total-box">
                                <div class="total-label">IMPORTE TOTAL A PAGAR</div>
                                <div class="total-amount">S/ {{ number_format($facturaData['totalReal'], 2) }}</div>
                                @if(!$facturaData['incluirAlmacenajeEnTotal'] && $facturaData['factura']->almacenajes && $facturaData['factura']->almacenajes->count() > 0)
                                <div style="background-color: #fef3c7; color: #92400e; padding: 1mm; margin-top: 1mm; font-size: 7px; font-weight: bold;">
                                    Almacenaje (USD): $ {{ number_format($facturaData['factura']->almacenajes->sum('monto_original'), 2) }}
                                </div>
                                @endif
                            </div>
                        </div>
                        
                        <!-- Footer -->
                        <div class="factura-footer">
                            LOS ANDES DE AMERICA E.I.R.L. - ZOFRA TACNA
                        </div>
                    </div>
                </div>
                @endforeach
</div>
</div>
@endforeach
</body>
</html>
