<?php

declare(strict_types=1);

use EugeneErg\AssertGuard\Guard;

/**
 * What Psalm knows of a value after a guard and of what the guard returns: psalm --config=tests/psalm/psalm.xml.
 */
function narrowed(mixed $a, mixed $b, mixed $c, mixed $d, ?DateTimeImmutable $date, int $limit): void
{
    /** @psalm-check-type-exact $int = int */
    $int = Guard::int($a);

    // @psalm-check-type-exact $a = int
    Guard::instanceOf($b, Countable::class, 'b');

    /** @psalm-check-type-exact $b = Countable */
    $email = Guard::email($c);

    // @psalm-check-type-exact $email = non-empty-string
    Guard::classString($d, Countable::class);

    /** @psalm-check-type-exact $d = class-string<Countable> */
    $given = Guard::notNull($date);

    /** @psalm-check-type-exact $given = DateTimeImmutable */
    $between = Guard::between($limit, 1, 100);

    // @psalm-check-type-exact $between = int
    echo $int, $email, $given->format('c'), $between;
}
