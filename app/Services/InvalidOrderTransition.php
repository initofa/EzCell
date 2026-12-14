<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/** Dilempar saat aksi tidak valid untuk status pesanan saat ini (state machine PRD 6.1). */
final class InvalidOrderTransition extends RuntimeException
{
}
