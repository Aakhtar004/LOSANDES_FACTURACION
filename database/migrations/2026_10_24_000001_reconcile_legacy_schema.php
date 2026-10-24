<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->ensureAlmacenajeTable();
        $this->ensureColumn('tb_facturas', 'costo_ing_rampa', fn (Blueprint $table) => $table->decimal('costo_ing_rampa', 10, 2)->default(0));
        $this->ensureColumn('tb_facturas', 'costo_ing_montacarga', fn (Blueprint $table) => $table->decimal('costo_ing_montacarga', 10, 2)->default(0));
        $this->ensureColumn('tb_facturas', 'estado_manual', fn (Blueprint $table) => $table->boolean('estado_manual')->nullable());
        $this->ensureColumn('tb_facturas_salida', 'costo_sal_rampa', fn (Blueprint $table) => $table->decimal('costo_sal_rampa', 10, 2)->default(0));
        $this->ensureColumn('tb_facturas_salida', 'costo_sal_montacarga', fn (Blueprint $table) => $table->decimal('costo_sal_montacarga', 10, 2)->default(0));

        if (Schema::hasTable('tb_facturas_auditoria')) {
            return;
        }

        Schema::create('tb_facturas_auditoria', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_factura')->index();
            $table->unsignedBigInteger('id_usuario')->nullable()->index();
            $table->string('usuario');
            $table->string('tipo');
            $table->json('antes');
            $table->json('despues');
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('id_factura')->references('id_factura')->on('tb_facturas')->restrictOnDelete();
            $table->foreign('id_usuario')->references('id_usuario')->on('tb_usuarios')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_facturas_auditoria');
    }

    private function ensureAlmacenajeTable(): void
    {
        if (! Schema::hasTable('tb_facturas_almacenaje')) {
            $this->createAlmacenajeTable();
            return;
        }

        $requiredColumns = [
            'id_almacenaje',
            'id_factura',
            'fecha_inicio',
            'fecha_fin',
            'moneda',
            'tipo_cambio',
            'monto_original',
            'monto_base',
        ];

        $isComplete = collect($requiredColumns)
            ->every(fn (string $column) => Schema::hasColumn('tb_facturas_almacenaje', $column));

        if ($isComplete) {
            return;
        }

        if (DB::table('tb_facturas_almacenaje')->count() > 0) {
            throw new RuntimeException(
                'La tabla tb_facturas_almacenaje tiene datos con el esquema legacy incompleto; se requiere una migración manual revisada para preservar esos registros.'
            );
        }

        Schema::drop('tb_facturas_almacenaje');
        $this->createAlmacenajeTable();
    }

    private function createAlmacenajeTable(): void
    {
        Schema::create('tb_facturas_almacenaje', function (Blueprint $table) {
            $table->id('id_almacenaje');
            $table->unsignedBigInteger('id_factura');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->enum('moneda', ['PEN', 'USD'])->default('PEN');
            $table->decimal('tipo_cambio', 10, 4)->default(1);
            $table->decimal('monto_original', 10, 2);
            $table->decimal('monto_base', 10, 2);
            $table->timestamps();
            $table->foreign('id_factura')->references('id_factura')->on('tb_facturas')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    private function ensureColumn(string $tableName, string $columnName, callable $definition): void
    {
        if (! Schema::hasColumn($tableName, $columnName)) {
            Schema::table($tableName, $definition);
        }
    }
};
