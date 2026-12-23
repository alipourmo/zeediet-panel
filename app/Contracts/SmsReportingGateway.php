<?php
namespace App\Contracts;

interface SmsReportingGateway extends SmsGateway
{
    /** Return delivered, failed, or null when the outcome is unknown. */
    public function delivery(string $reference): ?string;
    public function credit(): ?string;
}
