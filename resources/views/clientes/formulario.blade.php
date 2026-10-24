<section class="card client-form-card">
    <div class="card-h"><h2>Datos del cliente</h2><span class="badge blue">{{ isset($cliente) ? 'Actualización' : 'Nuevo registro' }}</span></div>
    <form class="card-b" method="POST" action="{{ isset($cliente)?route('clientes.update',$cliente):route('clientes.store') }}" x-data="rucLookup(@js(url('/api/ruc')))" @submit="busy=true">
        @csrf @isset($cliente) @method('PUT') @endisset
        <div class="grid2">
            <div class="field">
                <label for="ruc_cliente">RUC <span style="color:var(--bad)">*</span></label>
                <div class="row nowrap"><input id="ruc_cliente" name="ruc_cliente" class="control" value="{{ old('ruc_cliente',$cliente->ruc_cliente ?? '') }}" required maxlength="11" pattern="[0-9]{11}" inputmode="numeric" placeholder="11 dígitos" x-ref="ruc"><button type="button" class="btn sm" @click="lookup" :disabled="loading"><x-icon name="search"/><span x-text="loading?'Consultando...':'Buscar'"></span></button></div>
                @error('ruc_cliente')<p class="field-error">{{ $message }}</p>@enderror
                <p class="minihelp" role="status" x-text="message || 'Consulta de referencia; si no responde, ingresa los datos manualmente.'"></p>
            </div>
            <x-field name="nombre_cliente" label="Razón social *" :value="$cliente->nombre_cliente ?? ''" required maxlength="255" placeholder="Nombre de la empresa" x-ref="nombre"/>
        </div>
        <div class="separator"></div><div class="actions form-actions"><a class="btn" href="{{ route('clientes.index') }}">Cancelar</a><button class="btn primary" :disabled="busy"><x-icon name="check"/><span x-text="busy?'Guardando...':@js(isset($cliente)?'Actualizar cliente':'Guardar cliente')"></span></button></div>
    </form>
</section>
