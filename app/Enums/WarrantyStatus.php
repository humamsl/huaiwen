<?php

namespace App\Enums;

enum WarrantyStatus: string
{
    case Active = 'active';
    case Expired = 'expired';
    case Pending = 'pending';
    case Invalid = 'invalid';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Expired => 'Expired',
            self::Pending => 'Pending',
            self::Invalid => 'Invalid',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Active => 'This product is covered by an active warranty.',
            self::Expired => 'The warranty period for this product has ended.',
            self::Pending => 'The warranty period has not started yet.',
            self::Invalid => 'The serial number could not be found in our records.',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Active => 'shield-check',
            self::Expired => 'shield-x',
            self::Pending => 'clock',
            self::Invalid => 'shield-alert',
        };
    }

    /** Tailwind classes for badge rendering. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Active => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Expired => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            self::Pending => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::Invalid => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        };
    }

    public function dotClasses(): string
    {
        return match ($this) {
            self::Active => 'bg-emerald-500',
            self::Expired => 'bg-rose-500',
            self::Pending => 'bg-amber-500',
            self::Invalid => 'bg-slate-400',
        };
    }

    public function chartColor(): string
    {
        return match ($this) {
            self::Active => '#10b981',
            self::Expired => '#f43f5e',
            self::Pending => '#f59e0b',
            self::Invalid => '#94a3b8',
        };
    }

    /** Statuses that can be computed for an existing record. */
    public static function recordStatuses(): array
    {
        return [self::Active, self::Pending, self::Expired];
    }
}
