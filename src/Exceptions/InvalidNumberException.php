<?php

declare(strict_types=1);

namespace ArabicSupport\Exceptions;

use InvalidArgumentException;

/**
 * Thrown when a number cannot be converted (not numeric, or out of the supported range).
 */
final class InvalidNumberException extends InvalidArgumentException {}
