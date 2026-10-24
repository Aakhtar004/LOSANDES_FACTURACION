@props(['currency' => 'S/', 'currencyExpression' => null])
<div class="amountbox">
    <span class="money-sign" aria-hidden="true" @if($currencyExpression) x-text="{{ $currencyExpression }}" @endif>{{ $currency }}</span>
    <input {{ $attributes->class(['control']) }}>
</div>
