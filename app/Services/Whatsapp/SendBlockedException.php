<?php

namespace App\Services\Whatsapp;

use RuntimeException;

/** A send we refused locally (24h window, daily cap, paused number) — nothing hit Meta. */
class SendBlockedException extends RuntimeException {}
