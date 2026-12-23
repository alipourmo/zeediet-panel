<?php
namespace App\Services\Sms;

use RuntimeException;

/** The provider explicitly rejected the request before accepting it. */
class SmsRejected extends RuntimeException {}
