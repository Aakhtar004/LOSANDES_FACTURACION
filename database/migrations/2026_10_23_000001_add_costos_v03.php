<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void
    {
        Schema::table('tb_facturas', function (Blueprint $table) {
            $table->decimal('costo_ing_rampa', 10, 2)->default(0);
            $table->decimal('costo_ing_montacarga', 10, 2)->default(0);
            // null preserves existing manual/automatic states until the next explicit edit.
            $table->boolean('estado_manual')->nullable();
        });
        Schema::table('tb_facturas_salida', function (Blueprint $table) {
            $table->decimal('costo_sal_rampa', 10, 2)->default(0);
            $table->decimal('costo_sal_montacarga', 10, 2)->default(0);
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE tb_facturas_salida MODIFY subtotal DECIMAL(10,2) GENERATED ALWAYS AS (COALESCE(costo_sal_balanza,0)+COALESCE(costo_sal_zofra,0)+COALESCE(costo_sal_formato,0)+COALESCE(costo_sal_carga,0)+COALESCE(costo_sal_hora_extra,0)+COALESCE(costo_sal_tramite,0)+costo_sal_rampa+costo_sal_montacarga) STORED');
        }
        Schema::create('tb_facturas_auditoria', function (Blueprint $table) {
            $table->id();
            // Deliberately retain history even if an account or invoice is physically deleted.
            $table->unsignedBigInteger('id_factura')->index();
            $table->unsignedBigInteger('id_usuario')->nullable();
            $table->string('usuario');
            $table->string('tipo');
            $table->json('antes');
            $table->json('despues');
            $table->timestamp('created_at')->useCurrent();
            $table->index('created_at');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('tb_facturas_auditoria');
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE tb_facturas_salida MODIFY subtotal DECIMAL(10,2) GENERATED ALWAYS AS (costo_sal_balanza+costo_sal_zofra+costo_sal_formato+costo_sal_carga+costo_sal_hora_extra+costo_sal_tramite) STORED');
        }
        Schema::table('tb_facturas_salida', fn (Blueprint $t) => $t->dropColumn(['costo_sal_rampa','costo_sal_montacarga']));
        Schema::table('tb_facturas', fn (Blueprint $t) => $t->dropColumn(['costo_ing_rampa','costo_ing_montacarga','estado_manual']));
    }
};
