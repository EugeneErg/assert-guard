<?php

declare(strict_types=1);

namespace EugeneErg\AssertGuard;

use EugeneErg\Assert\Violation;
use InvalidArgumentException;

/**
 * An argument that is not what the function takes.
 */
final class GuardException extends InvalidArgumentException
{
    /** @param non-empty-list<Violation> $violations as every check of Assert tells them */
    public function __construct(public readonly array $violations)
    {
        parent::__construct(implode(PHP_EOL, array_map(static fn(Violation $violation): string => $violation->message, $violations)));
    }
}
