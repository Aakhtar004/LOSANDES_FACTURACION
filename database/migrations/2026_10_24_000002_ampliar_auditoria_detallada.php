<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_facturas_auditoria')) {
            return;
        }

        Schema::table('tb_facturas_auditoria', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_facturas_auditoria', 'motivo')) {
                $table->string('motivo', 500)->nullable();
            }
            if (! Schema::hasColumn('tb_facturas_auditoria', 'ip_origen')) {
                $table->string('ip_origen', 45)->nullable();
            }
            if (! Schema::hasColumn('tb_facturas_auditoria', 'agente_usuario')) {
                $table->string('agente_usuario', 255)->nullable();
            }
            if (! Schema::hasColumn('tb_facturas_auditoria', 'operacion_uuid')) {
                $table->uuid('operacion_uuid')->nullable()->index();
            }
        });

        if (! Schema::hasTable('tb_facturas_auditoria_detalle')) {
            Schema::create('tb_facturas_auditoria_detalle', function (Blueprint $table) {
                $table->id('id_detalle');
                $table->unsignedBigInteger('id_auditoria')->index();
                $table->string('seccion', 40);
                $table->string('campo', 100);
                $table->string('registro_clave', 80)->nullable();
                $table->string('accion', 24);
                $table->json('valor_anterior')->nullable();
                $table->json('valor_nuevo')->nullable();
                $table->decimal('diferencia_monto', 14, 2)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['seccion', 'campo']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_facturas_auditoria_detalle');

        if (Schema::hasTable('tb_facturas_auditoria')) {
            Schema::table('tb_facturas_auditoria', function (Blueprint $table) {
                foreach (['motivo', 'ip_origen', 'agente_usuario', 'operacion_uuid'] as $column) {
                    if (Schema::hasColumn('tb_facturas_auditoria', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
