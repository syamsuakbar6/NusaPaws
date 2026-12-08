<?php

namespace App\Enums;

enum GroomingStatus: string
{
    case PendingPayment = 'pending_payment';
    case AwaitingVerification = 'awaiting_verification';
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * Get the human-readable Indonesian label for the grooming status.
     */
    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Menunggu Pembayaran',
            self::AwaitingVerification => 'Menunggu Verifikasi Pembayaran',
            self::Scheduled => 'Dijadwalkan',
            self::InProgress => 'Sedang Grooming',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Get Tailwind CSS badge classes for the grooming status.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::PendingPayment => 'bg-amber-100 text-amber-800',
            self::AwaitingVerification => 'bg-sky-100 text-sky-800',
            self::Scheduled => 'bg-indigo-100 text-indigo-800',
            self::InProgress => 'bg-purple-100 text-purple-800',
            self::Completed => 'bg-emerald-100 text-emerald-800',
            self::Cancelled => 'bg-rose-100 text-rose-800',
        };
    }

    /**
     * Determine whether the customer can submit a review for this booking.
     */
    public function canBeReviewed(): bool
    {
        return $this === self::Completed;
    }

    /**
     * Determine whether a receipt can be printed for this grooming status.
     */
    public function canPrintReceipt(): bool
    {
        return in_array($this, [self::Scheduled, self::InProgress, self::Completed], true);
    }
}
