<?php
declare(strict_types=1);

namespace App\Services;

/** Thrown when another booking already holds one of the requested seats. */
final class SeatUnavailableException extends \RuntimeException
{
}
