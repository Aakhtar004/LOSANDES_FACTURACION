@php
$ingreso=collect(config('facturacion.ingreso'))->keys()->sum(fn($key)=>(float)$factura->{'costo_ing_'.$key});
$salida=collect(config('facturacion.salida'))->keys()->mapWithKeys(fn($key)=>[$key=>$factura->salidas->isNotEmpty()?$factura->salidas->sum('costo_sal_'.$key):(float)($factura->{'costo_sal_'.$key} ?? 0)]);
$almPen=$factura->almacenajes->where('moneda','PEN')->sum('monto_original');
$almUsd=$factura->almacenajes->where('moneda','USD')->sum('monto_original');
$periodos=$compacto?$factura->almacenajes->take(3):$factura->almacenajes;
$logoData='data:image/png;base64,'.base64_encode(file_get_contents(public_path(config('branding.logo'))));
@endphp
<article class="document corporate-document {{ $compacto?'compact':'' }}">
    <table class="document-header"><tr>
        <td class="logo-cell"><img src="{{ $logoData }}" alt="{{ config('branding.legal_name') }}"></td>
        <td class="company-cell"><div class="brand">{{ config('branding.legal_name') }}</div><div class="institution">{{ mb_strtoupper(config('branding.institutional_name')) }}</div><div class="subtitle">SERVICIOS LOGÍSTICOS · LIQUIDACIÓN INTERNA</div></td>
        <td class="document-meta"><strong>LIQUIDACIÓN #{{ $factura->id_factura }}</strong><span>{{ $factura->fecha_emision }}</span><span class="status">{{ $factura->estado_factura }}</span></td>
    </tr></table>

    <table class="client-box"><tr><td><small>CLIENTE</small><strong>{{ $factura->cliente?->nombre_cliente }}</strong><span>RUC {{ $factura->cliente?->ruc_cliente }}</span></td><td><small>OPERACIÓN</small><strong>Ingreso {{ $factura->nro_ingreso ?: '—' }}</strong><span>MIC/DTA {{ $factura->mic_referencia ?: '—' }} · {{ $factura->cant_bulto }} bultos</span></td></tr></table>

    <table class="costs"><tr>
        <td><div class="label">COSTOS DE INGRESO (PEN)</div><table>@foreach(config('facturacion.ingreso') as $key=>$label)<tr><td>{{ $label }}</td><td class="money">{{ number_format($factura->{'costo_ing_'.$key},2) }}</td></tr>@endforeach<tr class="subtotal"><td>Subtotal ingreso</td><td class="money">{{ number_format($ingreso,2) }}</td></tr></table></td>
        <td><div class="label salida-label">COSTOS DE SALIDA (PEN)</div><table>@foreach(config('facturacion.salida') as $key=>$label)<tr><td>{{ $label }}</td><td class="money">{{ number_format($salida[$key],2) }}</td></tr>@endforeach<tr class="subtotal"><td>Subtotal salida</td><td class="money">{{ number_format($salida->sum(),2) }}</td></tr></table></td>
    </tr></table>

    @if($factura->almacenajes->isNotEmpty())
        <div class="label storage-label">ALMACENAJE</div>
        <table class="storage-table">@foreach($periodos as $a)<tr><td>{{ $a->fecha_inicio->format('d/m/Y') }} - {{ $a->fecha_fin->format('d/m/Y') }}</td><td class="money">{{ $a->moneda }} {{ number_format($a->monto_original,2) }}</td></tr>@endforeach</table>
        @if($compacto && $factura->almacenajes->count()>3)<div class="note">+ {{ $factura->almacenajes->count()-3 }} períodos adicionales incluidos en los totales.</div>@endif
        <div class="storage-total">Total almacenaje: S/ {{ number_format($almPen,2) }}@if($almUsd>0) · USD {{ number_format($almUsd,2) }}@endif</div>
    @endif

    <table class="financial"><tr><td><small>PAGADO EN PEN</small><strong>S/ {{ number_format($factura->pagos->sum('monto_pen'),2) }}</strong></td><td><small>SALDO INTERNO EN PEN</small><strong>S/ {{ number_format(max(0,$factura->monto_total_calculado-$factura->pagos->sum('monto_pen')),2) }}</strong></td><td class="grand-total"><small>TOTAL</small><strong>S/ {{ number_format($ingreso+$salida->sum()+$almPen,2) }}</strong>@if($almUsd>0)<span>ALMACENAJE USD {{ number_format($almUsd,2) }}</span>@endif</td></tr></table>

    @if($factura->nota)<div class="note"><b>Observaciones:</b> {{ $compacto?\Illuminate\Support\Str::limit($factura->nota,180):$factura->nota }}</div>@if($compacto && mb_strlen($factura->nota)>180)<small>Nota completa disponible en el documento individual.</small>@endif @endif
    <div class="document-footer"><span>{{ config('branding.display_name') }} · {{ config('branding.location') }}</span><span>Liquidación interna. No acredita emisión electrónica SUNAT.</span></div>
</article>
