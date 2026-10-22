<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Factura #{{ $factura->nro_ingreso }}</title>
    <style>
        @page {
            margin: 20mm 25mm;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 10px;
            color: #1f2937;
            line-height: 1.5;
            padding: 0 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        /* Header */
        .header-table {
            width: 100%;
            border-bottom: 2px solid #2563eb;
            margin-bottom: 20px;
            padding-bottom: 12px;
        }

        .logo-cell {
            width: 60px;
            vertical-align: middle;
        }

        .logo-cell img {
            width: 60px;
            height: auto;
            display: block;
        }

        .company-cell {
            vertical-align: middle;
            padding-left: 10px;
        }

        .company-name {
            font-size: 16px;
            font-weight: bold;
            color: #1f2937;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .company-subtitle {
            font-size: 8px;
            color: #2563eb;
            font-weight: bold;
            text-transform: uppercase;
        }

        .fecha-cell {
            width: 180px;
            vertical-align: top;
        }

        .fecha-box {
            background-color: #dbeafe;
            border: 1px solid #93c5fd;
            padding: 8px;
            text-align: center;
        }

        .fecha-label {
            font-size: 8px;
            color: #2563eb;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .fecha-valor {
            font-size: 13px;
            font-weight: bold;
            color: #1f2937;
        }

        /* Info Section */
        .info-table {
            width: 100%;
            margin: 20px 0;
        }

        .info-cell {
            width: 50%;
            vertical-align: top;
            padding: 8px;
        }

        .section-title {
            font-size: 8px;
            color: #6b7280;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .cliente-nombre {
            font-size: 13px;
            font-weight: bold;
            color: #1f2937;
            margin-bottom: 5px;
        }

        .cliente-ruc {
            font-size: 10px;
            color: #4b5563;
        }

        .referencia-box {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 8px;
        }

        .ref-table {
            width: 100%;
        }

        .ref-table td {
            padding: 4px 0;
            font-size: 10px;
        }

        .ref-label {
            color: #6b7280;
            font-weight: bold;
            width: 55%;
        }

        .ref-value {
            color: #1f2937;
            font-weight: bold;
            text-align: right;
        }

        /* Costos */
        .costos-table {
            width: 100%;
            margin: 20px 0;
        }

        .costos-cell {
            width: 50%;
            vertical-align: top;
            padding: 8px;
        }

        .costos-header {
            background-color: #dbeafe;
            border-left: 4px solid #2563eb;
            padding: 7px 10px;
            margin-bottom: 6px;
        }

        .costos-header-green {
            background-color: #d1fae5;
            border-left: 4px solid #059669;
        }

        .costos-title {
            font-size: 9px;
            font-weight: bold;
            color: #1e40af;
            text-transform: uppercase;
        }

        .costos-title-green {
            color: #047857;
        }

        .items-table {
            width: 100%;
            border: 1px solid #e5e7eb;
            border-collapse: collapse;
        }

        .items-table tr:nth-child(even) {
            background-color: #f9fafb;
        }

        .items-table td {
            padding: 5px 8px;
            font-size: 10px;
            border-bottom: 1px solid #f3f4f6;
        }

        .cost-label {
            color: #4b5563;
        }

        .cost-value {
            text-align: right;
            font-family: 'Courier New', monospace;
            color: #1f2937;
            font-weight: bold;
        }

        /* Total */
        .total-section {
            margin-top: 25px;
            border-top: 2px solid #e5e7eb;
            padding-top: 18px;
        }

        .total-table {
            width: 50%;
            margin-left: auto;
        }

        .subtotal-row td {
            padding: 5px 0;
            font-size: 11px;
        }

        .subtotal-label {
            text-align: right;
            color: #6b7280;
            padding-right: 10px;
        }

        .subtotal-value {
            text-align: right;
            font-family: 'Courier New', monospace;
            font-weight: bold;
            color: #1f2937;
            width: 120px;
        }

        .total-box {
            background-color: #2563eb;
            color: #ffffff;
            padding: 15px;
            margin-top: 12px;
        }

        .total-box-table {
            width: 100%;
        }

        .total-box-table td {
            vertical-align: middle;
        }

        .total-header-small {
            font-size: 7px;
            font-weight: bold;
            text-transform: uppercase;
            opacity: 0.9;
            margin-bottom: 4px;
        }

        .total-label {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .total-amount {
            font-size: 24px;
            font-weight: bold;
            font-family: 'Courier New', monospace;
            text-align: right;
        }
        
        /* Almacenaje Section */
        .almacenaje-section {
            margin: 15px 0;
            padding: 12px;
            background-color: #fef3c7;
            border-left: 4px solid #f59e0b;
            border-radius: 4px;
        }
        
        .almacenaje-header {
            font-size: 10px;
            font-weight: bold;
            color: #92400e;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        
        .almacenaje-items {
            font-size: 9px;
            line-height: 1.6;
        }
        
        .almacenaje-periodo {
            margin: 3px 0;
            color: #78350f;
        }
        
        .almacenaje-periodo .fecha {
            font-weight: 600;
        }
        
        .almacenaje-periodo .monto {
            float: right;
        }
        
        .almacenaje-total {
            margin-top: 8px;
            padding-top: 8px;
            border-top: 2px solid #fbbf24;
            font-weight: bold;
            font-size: 10px;
            color: #92400e;
        }
        
        .almacenaje-conversion {
            font-size: 8px;
            color: #78350f;
            margin-top: 4px;
        }

        /* Footer */
        .footer {
            position: absolute;
            bottom: 0;
            left: 15px;
            right: 15px;
            border-top: 1px solid #d1d5db;
            padding-top: 15px;
            padding-bottom: 10px;
        }

        .footer-contacts {
            font-size: 8px;
            color: #4b5563;
            margin-bottom: 10px;
            line-height: 2;
            text-align: center;
        }

        .footer-segments {
            font-size: 7px;
            color: #9ca3af;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            letter-spacing: 0.5px;
        }
    </style>
</head>
<body>
    <!-- HEADER -->
    <table class="header-table" cellpadding="0" cellspacing="0">
        <tr>
            <td class="logo-cell">
                <img src="{{ public_path('images/logo-andes.png') }}" alt="Logo">
            </td>
            <td class="company-cell">
                <div class="company-name">LOS ANDES DE AMERICA E.I.R.L.</div>
                <div class="company-subtitle">Depósito Franco Público</div>
            </td>
            <td class="fecha-cell">
                <div class="fecha-box">
                    <div class="fecha-label">Fecha de Informe</div>
                    <div class="fecha-valor">{{ date('d/m/Y', strtotime($factura->fecha_emision)) }}</div>
                </div>
            </td>
        </tr>
    </table>

    <!-- CLIENTE Y REFERENCIA -->
    <table class="info-table" cellpadding="0" cellspacing="0">
        <tr>
            <td class="info-cell">
                <div class="section-title">📋 DATOS DEL CLIENTE</div>
                <div class="cliente-nombre">{{ $factura->cliente->nombre_cliente }}</div>
                <div class="cliente-ruc"><strong>RUC:</strong> {{ $factura->cliente->ruc_cliente }}</div>
            </td>
            <td class="info-cell">
                <div class="referencia-box">
                    <div class="section-title">📄 REFERENCIA</div>
                    <table class="ref-table" cellpadding="0" cellspacing="0">
                        <tr>
                            <td class="ref-label">ID FACTURA:</td>
                            <td class="ref-value">#{{ $factura->id_factura }}</td>
                        </tr>
                        <tr>
                            <td class="ref-label">NRO. INGRESO:</td>
                            <td class="ref-value">{{ $factura->nro_ingreso }}</td>
                        </tr>
                        <tr>
                            <td class="ref-label">MIC REF.:</td>
                            <td class="ref-value">{{ $factura->mic_referencia ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td class="ref-label">Bultos:</td>
                            <td class="ref-value">{{ $factura->cant_bulto }}</td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <!-- COSTOS -->
    <table class="costos-table" cellpadding="0" cellspacing="0">
        <tr>
            <td class="costos-cell">
                <div class="costos-header">
                    <div class="costos-title">COSTOS DE INGRESO</div>
                </div>
                <table class="items-table" cellpadding="0" cellspacing="0">
                    <tr>
                        <td class="cost-label">Balanza:</td>
                        <td class="cost-value">{{ number_format($factura->costo_ing_balanza, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="cost-label">Zofra:</td>
                        <td class="cost-value">{{ number_format($factura->costo_ing_zofra, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="cost-label">Formato:</td>
                        <td class="cost-value">{{ number_format($factura->costo_ing_formato, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="cost-label">Descarga:</td>
                        <td class="cost-value">{{ number_format($factura->costo_ing_descarga, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="cost-label">Hora Extra:</td>
                        <td class="cost-value">{{ number_format($factura->costo_ing_hora_extra, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="cost-label">Trámite:</td>
                        <td class="cost-value">{{ number_format($factura->costo_ing_tramite, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="cost-label">Tarja:</td>
                        <td class="cost-value">{{ number_format($factura->costo_ing_tarja, 2) }}</td>
                    </tr>
                </table>
            </td>
            <td class="costos-cell">
                <div class="costos-header costos-header-green">
                    <div class="costos-title costos-title-green">COSTOS DE SALIDA</div>
                </div>
                <table class="items-table" cellpadding="0" cellspacing="0">
                    @if($factura->salidas && $factura->salidas->count() > 0)
                        @php
                            $totBal  = $factura->salidas->sum('costo_sal_balanza');
                            $totZof  = $factura->salidas->sum('costo_sal_zofra');
                            $totFmt  = $factura->salidas->sum('costo_sal_formato');
                            $totCar  = $factura->salidas->sum('costo_sal_carga');
                            $totHex  = $factura->salidas->sum('costo_sal_hora_extra');
                            $totTrm  = $factura->salidas->sum('costo_sal_tramite');
                        @endphp
                        <tr><td class="cost-label">Balanza:</td><td class="cost-value">{{ number_format($totBal, 2) }}</td></tr>
                        <tr><td class="cost-label">Zofra:</td><td class="cost-value">{{ number_format($totZof, 2) }}</td></tr>
                        <tr><td class="cost-label">Formato:</td><td class="cost-value">{{ number_format($totFmt, 2) }}</td></tr>
                        <tr><td class="cost-label"><strong>Carga:</strong></td><td class="cost-value"><strong>{{ number_format($totCar, 2) }}</strong></td></tr>
                        <tr><td class="cost-label">Hora Extra:</td><td class="cost-value">{{ number_format($totHex, 2) }}</td></tr>
                        <tr><td class="cost-label">Trámite:</td><td class="cost-value">{{ number_format($totTrm, 2) }}</td></tr>
                    @else
                        {{-- Legacy: campos planos de tb_facturas --}}
                        <tr><td class="cost-label">Balanza:</td><td class="cost-value">{{ number_format($factura->costo_sal_balanza, 2) }}</td></tr>
                        <tr><td class="cost-label">Zofra:</td><td class="cost-value">{{ number_format($factura->costo_sal_zofra, 2) }}</td></tr>
                        <tr><td class="cost-label">Formato:</td><td class="cost-value">{{ number_format($factura->costo_sal_formato, 2) }}</td></tr>
                        <tr><td class="cost-label"><strong>Carga:</strong></td><td class="cost-value"><strong>{{ number_format($factura->costo_sal_carga, 2) }}</strong></td></tr>
                        <tr><td class="cost-label">Hora Extra:</td><td class="cost-value">{{ number_format($factura->costo_sal_hora_extra, 2) }}</td></tr>
                        <tr><td class="cost-label">Trámite:</td><td class="cost-value">{{ number_format($factura->costo_sal_tramite, 2) }}</td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <!-- ALMACENAJE -->
    @if($factura->almacenajes && $factura->almacenajes->count() > 0)
    <div class="almacenaje-section">
        <div class="almacenaje-header">ALMACENAJE ({{ $factura->almacenajes->first()->moneda }})</div>
        <div class="almacenaje-items">
            @foreach($factura->almacenajes as $almacenaje)
            <div class="almacenaje-periodo">
                <span class="fecha">{{ \Carbon\Carbon::parse($almacenaje->fecha_inicio)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($almacenaje->fecha_fin)->format('d/m/Y') }}</span>
                <span class="monto">{{ $factura->almacenajes->first()->moneda === 'USD' ? '$' : 'S/' }} {{ number_format($almacenaje->monto_original, 2) }}</span>
            </div>
            @endforeach
        </div>
        <div class="almacenaje-total">
            Total Almacenaje: {{ $factura->almacenajes->first()->moneda === 'USD' ? '$' : 'S/' }} {{ number_format($factura->almacenajes->sum('monto_original'), 2) }}
        </div>
        @if($factura->almacenajes->first()->moneda === 'USD' && $factura->almacenajes->first()->tipo_cambio)
        <div class="almacenaje-conversion">
            TC: {{ number_format($factura->almacenajes->first()->tipo_cambio, 4) }} = S/ {{ number_format($factura->almacenajes->sum('monto_base'), 2) }}
        </div>
        @endif
    </div>
    @endif

    <!-- TOTAL -->
    <div class="total-section">
        <table class="total-table" cellpadding="0" cellspacing="0">
            <tr class="subtotal-row">
                <td class="subtotal-label">Subtotal Ingreso:</td>
                <td class="subtotal-value">S/ {{ number_format($subtotalIngreso, 2) }}</td>
            </tr>
            <tr class="subtotal-row">
                <td class="subtotal-label">Subtotal Salida:</td>
                <td class="subtotal-value">S/ {{ number_format($subtotalSalida, 2) }}</td>
            </tr>
            <tr class="subtotal-row">
                <td class="subtotal-label">Suma Subtotal:</td>
                <td class="subtotal-value">S/ {{ number_format($subtotalIngreso + $subtotalSalida, 2) }}</td>
            </tr>
        </table>
        <div class="total-box">
            <table class="total-box-table" cellpadding="0" cellspacing="0">
                <tr>
                    <td>
                        <div class="total-header-small">TOTAL GENERAL</div>
                        <div class="total-label">S/ A PAGAR</div>
                    </td>
                    <td class="total-amount">{{ number_format($totalReal, 2) }}</td>
                </tr>
                @if(!$incluirAlmacenajeEnTotal && $factura->almacenajes && $factura->almacenajes->count() > 0)
                <tr style="background-color: #fef3c7;">
                    <td style="padding: 6px; font-size: 10px; font-weight: 600; color: #92400e;">
                        Almacenaje (USD)
                    </td>
                    <td style="padding: 6px; font-size: 11px; font-weight: bold; text-align: right; color: #92400e;">
                        $ {{ number_format($factura->almacenajes->sum('monto_original'), 2) }}
                    </td>
                </tr>
                @endif
            </table>
        </div>
    </div>

    <!-- FOOTER -->
    <div class="footer">
        <div class="footer-contacts">
            <strong>📍</strong> Zofra Tacna Mz B Lot. 7-8 &nbsp;&nbsp;|&nbsp;&nbsp;
            <strong>📞</strong> 973699262 / 952000800 / 908846125 &nbsp;&nbsp;|&nbsp;&nbsp;
            <strong>📧</strong> almacenlosandesda@gmail.com
        </div>
        <div class="footer-segments">LOGÍSTICA INTERNACIONAL • DEPÓSITO PÚBLICO • COMERCIO EXTERIOR</div>
    </div>
</body>
</html>
