<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case AwaitingVerification = 'awaiting_verification';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Received = 'received';
    case Cancelled = 'cancelled';

    /**
     * Get the human-readable Indonesian label for the order status.
     */
    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Menunggu Pembayaran',
            self::AwaitingVerification => 'Menunggu Verifikasi Pembayaran',
            self::Processing => 'Sedang Diproses',
            self::Shipped => 'Sedang Dikirim',
            self::Received => 'Sudah Diterima',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Get Tailwind CSS badge classes for the status.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::PendingPayment => 'bg-amber-100 text-amber-800',
            self::AwaitingVerification => 'bg-sky-100 text-sky-800',
            self::Processing => 'bg-indigo-100 text-indigo-800',
            self::Shipped => 'bg-purple-100 text-purple-800',
            self::Received => 'bg-emerald-100 text-emerald-800',
            self::Cancelled => 'bg-rose-100 text-rose-800',
        };
    }

    /**
     * Determine whether the customer can confirm receipt of the order.
     */
    public function canBeConfirmedReceived(): bool
    {
        return $this === self::Shipped;
    }

    /**
     * Determine whether a receipt can be printed for this order status.
     */
    public function canPrintReceipt(): bool
    {
        return in_array($this, [self::Processing, self::Shipped, self::Received], true);
    }
}
