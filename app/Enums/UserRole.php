<?php

namespace App\Enums;

enum UserRole: string
{
    case Administrator = 'administrator';
    case Supervisor = 'supervisor';
    case WarehouseStaff = 'warehouse_staff';

    /**
     * Human readable label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrator',
            self::Supervisor => 'Supervisor / Manager',
            self::WarehouseStaff => 'Staff Gudang',
        };
    }

    /**
     * Short description of the responsibilities of the role.
     */
    public function description(): string
    {
        return match ($this) {
            self::Administrator => 'Akses penuh: kelola pengguna & role, master data, otorisasi PO, laporan.',
            self::Supervisor => 'Otorisasi 1-klik draf PO, kelola master produk & supplier, scan burn rate, laporan.',
            self::WarehouseStaff => 'Input mutasi stok IN/OUT, terima barang dari PO, lihat dashboard & dokumen.',
        };
    }

    /**
     * Tailwind badge classes for the role.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Administrator => 'bg-violet-100 text-violet-700 ring-violet-600/20',
            self::Supervisor => 'bg-sky-100 text-sky-700 ring-sky-600/20',
            self::WarehouseStaff => 'bg-emerald-100 text-emerald-700 ring-emerald-600/20',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
