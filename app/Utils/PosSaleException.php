<?php

namespace App\Utils;

/**
 * A sale from the Kingdom Key POS screen was refused. The message is shown to
 * the cashier as-is.
 */
class PosSaleException extends \RuntimeException
{
}
