<?php

declare(strict_types=1);

use EugeneErg\AssertGuard\Guard;

/**
 * What Psalm knows of what a guard returns and of the value after it: psalm --config=tests/psalm/psalm.xml.
 * A type is checked only at an assignment, so what is narrowed is assigned.
 */
function narrowed(mixed $a, mixed $b, mixed $c, mixed $d, ?DateTimeImmutable $date, int $limit): void
{
    /** @psalm-check-type-exact $int = int */
    $int = Guard::int($a);

    /** @psalm-check-type-exact $sameInt = int */
    $sameInt = $a;

    /** @psalm-check-type-exact $email = non-empty-string */
    $email = Guard::email($c);

    Guard::instanceOf($b, Countable::class, 'b');

    /** @psalm-check-type-exact $countable = Countable */
    $countable = $b;

    /** @psalm-check-type-exact $class = class-string<Countable> */
    $class = Guard::classString($d, Countable::class);

    /** @psalm-check-type-exact $given = DateTimeImmutable */
    $given = Guard::notNull($date);

    /** @psalm-check-type-exact $between = int */
    $between = Guard::between($limit, 1, 100);

    echo $int, $sameInt, $email, $countable->count(), $class, $given->format('c'), $between;
}
