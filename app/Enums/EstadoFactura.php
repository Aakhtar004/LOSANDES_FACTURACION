<?php

namespace App\Enums;

enum EstadoFactura: string
{
    case PENDIENTE = 'PENDIENTE';
    case PAGADO = 'PAGADO';
    case ADEUDADO = 'ADEUDADO';
    case CANCELADO = 'CANCELADO';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::PENDIENTE => 'Pendiente',
            self::PAGADO => 'Pagado',
            self::ADEUDADO => 'Adeudado',
            self::CANCELADO => 'Cancelado',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PENDIENTE => 'warn',
            self::PAGADO => 'blue',
            self::ADEUDADO => 'bad',
            self::CANCELADO => 'good',
        };
    }

    public static function badgeClassFor(?string $value): string
    {
        return self::tryFrom((string) $value)?->badgeClass() ?? 'warn';
    }
}
