<?php

declare(strict_types=1);

namespace EugeneErg\AssertGuard\Tests;

use Countable;
use DateTimeImmutable;
use EugeneErg\Assert\Assert;
use EugeneErg\AssertGuard\Guard;

use function PHPStan\Testing\assertType;

/**
 * What PHPStan knows of a value after a guard, and of what the guard returns. Psalm reads the same annotations.
 */
function narrowed(mixed $a, mixed $b, mixed $c, mixed $d, mixed $e, mixed $l, ?DateTimeImmutable $date, int $limit): void
{
    assertType('int', Guard::int($a));
    assertType('int', $a);

    Guard::instanceOf($b, Countable::class, 'b');
    assertType('Countable', $b);

    assertType('list<mixed>', Guard::list($l));
    assertType('list<mixed>', $l);

    assertType('non-empty-string', Guard::email($c));
    assertType('non-empty-string', $c);

    assertType('class-string<Countable>', Guard::classString($d, Countable::class));
    assertType('class-string<Countable>', $d);

    assertType('DateTimeImmutable', Guard::notNull($date));
    assertType('DateTimeImmutable', $date);

    assertType('int', Guard::between($limit, 1, 100));
    assertType('float|int<1, max>', Guard::positive($e));
    assertType('array{1}', Guard::that([1], Assert::each(Assert::value(), Assert::isInt(Assert::value()))));
}
