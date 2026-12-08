<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case AwaitingVerification = 'awaiting_verification';
    case Paid = 'paid';
    case Rejected = 'rejected';

    /**
     * Get the human-readable Indonesian label for the payment status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pembayaran',
            self::AwaitingVerification => 'Menunggu Verifikasi Admin',
            self::Paid => 'Lunas',
            self::Rejected => 'Pembayaran Ditolak',
        };
    }

    /**
     * Get Tailwind CSS badge classes for the payment status.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800',
            self::AwaitingVerification => 'bg-sky-100 text-sky-800',
            self::Paid => 'bg-emerald-100 text-emerald-800',
            self::Rejected => 'bg-rose-100 text-rose-800',
        };
    }
}
