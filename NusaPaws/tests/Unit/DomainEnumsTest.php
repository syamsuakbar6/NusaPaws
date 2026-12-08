<?php

namespace Tests\Unit;

use App\Enums\GroomingStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use PHPUnit\Framework\TestCase;

class DomainEnumsTest extends TestCase
{
    public function test_order_status_helpers_enforce_state_rules(): void
    {
        $this->assertFalse(OrderStatus::PendingPayment->canBeConfirmedReceived());
        $this->assertFalse(OrderStatus::Processing->canBeConfirmedReceived());
        $this->assertTrue(OrderStatus::Shipped->canBeConfirmedReceived());
        $this->assertFalse(OrderStatus::Received->canBeConfirmedReceived());

        $this->assertFalse(OrderStatus::PendingPayment->canPrintReceipt());
        $this->assertTrue(OrderStatus::Processing->canPrintReceipt());
        $this->assertTrue(OrderStatus::Shipped->canPrintReceipt());
        $this->assertTrue(OrderStatus::Received->canPrintReceipt());
    }

    public function test_grooming_status_and_role_labels_are_defined(): void
    {
        $this->assertSame('Admin', UserRole::Admin->label());
        $this->assertSame('Pelanggan', UserRole::Customer->label());
        $this->assertSame('Lunas', PaymentStatus::Paid->label());
        $this->assertTrue(GroomingStatus::Completed->canBeReviewed());
        $this->assertFalse(GroomingStatus::Scheduled->canBeReviewed());
        $this->assertTrue(GroomingStatus::Scheduled->canPrintReceipt());
    }
}
