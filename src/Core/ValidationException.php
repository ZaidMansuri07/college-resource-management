<?php
namespace App\Core;

use RuntimeException;

/**
 * Thrown by services when user input breaks a business rule.
 * Pages catch it and show the message to the user as a red alert.
 */
final class ValidationException extends RuntimeException
{
}
