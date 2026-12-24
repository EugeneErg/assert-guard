<?php

declare(strict_types=1);

namespace EugeneErg\AssertGuard\Tests;

use ArrayObject;
use Closure;
use Countable;
use DateTimeImmutable;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Rules\Predicate;
use EugeneErg\Assert\Violation;
use EugeneErg\AssertGuard\Guard;
use EugeneErg\AssertGuard\GuardException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionProperty;
use stdClass;

/**
 * @internal
 */
#[CoversClass(Guard::class)]
#[CoversClass(GuardException::class)]
final class GuardTest extends TestCase
{
    /** the rules of Assert with no guard of their own, and why */
    private const array WITHOUT = [
        'exists' => 'an argument is always there',
        'type' => 'each type has its guard; a union is a rule for that()',
        'isString' => 'string()',
        'isInt' => 'int()',
        'isFloat' => 'float()',
        'isBool' => 'bool()',
        'isNull' => 'notNull(); null alone is no argument',
        'isArray' => 'array()',
        'isList' => 'list()',
        'isObject' => 'object()',
        'isIterable' => 'iterable()',
        'isCallable' => 'callable()',
        'isNumeric' => 'numeric()',
        'isA' => 'instanceOf() and classString()',
        'isSubclassOf' => 'instanceOf() and classString()',
        'empty' => 'notEmpty()',
        'blank' => 'notBlank()',
        'callback' => 'a rule for that()',
        'isRegex' => 'a rule for that()',
        'mimeType' => 'a rule for that()',
        'extension' => 'a rule for that()',
    ];

    /**
     * Every guard passes what its rule passes, gives the value back, and says of the rest what the rule does.
     *
     * @param Closure(mixed, ?string): mixed $guard
     */
    #[DataProvider('provideAGuardIsItsRuleCases')]
    public function testAGuardIsItsRule(Closure $guard, Rule $rule): void
    {
        $passed = 0;
        $values = self::values();

        foreach ($values as $value) {
            $violations = self::told($rule->violations($value));
            $passed += $violations === [] ? 1 : 0;

            self::assertSame($violations, self::violations($guard, $value, null), var_export($value, true));
            self::assertSame(
                self::told(Assert::each(Assert::value(), $rule)->violations(['size' => $value])),
                self::violations($guard, $value, 'size'),
            );
        }

        self::assertGreaterThan(0, $passed, 'no value passes');
        self::assertLessThan(\count($values), $passed, 'every value passes');
    }

    /**
     * @return iterable<string, array{Closure(mixed, ?string): mixed, Rule}>
     */
    public static function provideAGuardIsItsRuleCases(): iterable
    {
        yield 'string' => [static fn(mixed $value, ?string $name): mixed => Guard::string($value, $name), Assert::isString(Assert::value())];

        yield 'int' => [static fn(mixed $value, ?string $name): mixed => Guard::int($value, $name), Assert::isInt(Assert::value())];

        yield 'float' => [static fn(mixed $value, ?string $name): mixed => Guard::float($value, $name), Assert::isFloat(Assert::value())];

        yield 'bool' => [static fn(mixed $value, ?string $name): mixed => Guard::bool($value, $name), Assert::isBool(Assert::value())];

        yield 'array' => [static fn(mixed $value, ?string $name): mixed => Guard::array($value, $name), Assert::isArray(Assert::value())];

        yield 'list' => [static fn(mixed $value, ?string $name): mixed => Guard::list($value, $name), Assert::isList(Assert::value())];

        yield 'object' => [static fn(mixed $value, ?string $name): mixed => Guard::object($value, $name), Assert::isObject(Assert::value())];

        yield 'iterable' => [static fn(mixed $value, ?string $name): mixed => Guard::iterable($value, $name), Assert::isIterable(Assert::value())];

        yield 'callable' => [static fn(mixed $value, ?string $name): mixed => Guard::callable($value, $name), Assert::isCallable(Assert::value())];

        yield 'numeric' => [static fn(mixed $value, ?string $name): mixed => Guard::numeric($value, $name), Assert::isNumeric(Assert::value())];

        yield 'notNull' => [static fn(mixed $value, ?string $name): mixed => Guard::notNull($value, $name), Assert::not(Assert::isNull(Assert::value()))];

        yield 'instanceOf' => [static fn(mixed $value, ?string $name): mixed => Guard::instanceOf($value, Countable::class, $name), Assert::instanceOf(Assert::value(), Countable::class)];

        yield 'classString' => [static fn(mixed $value, ?string $name): mixed => Guard::classString($value, Countable::class, $name), Assert::that(Assert::value())->isString()->isA(Countable::class, true)];

        yield 'equal' => [static fn(mixed $value, ?string $name): mixed => Guard::equal($value, 5, $name), Assert::equal(Assert::value(), 5)];

        yield 'equal to a string' => [static fn(mixed $value, ?string $name): mixed => Guard::equal($value, '5', $name), Assert::equal(Assert::value(), '5')];

        yield 'in' => [static fn(mixed $value, ?string $name): mixed => Guard::in($value, [5, 'a'], $name), Assert::in(Assert::value(), [5, 'a'])];

        yield 'lessThan 5' => [static fn(mixed $value, ?string $name): mixed => Guard::lessThan($value, 5, $name), Assert::lessThan(Assert::value(), 5)];

        yield 'lessThan 1.5' => [static fn(mixed $value, ?string $name): mixed => Guard::lessThan($value, 1.5, $name), Assert::lessThan(Assert::value(), 1.5)];

        yield 'lessThan a string' => [static fn(mixed $value, ?string $name): mixed => Guard::lessThan($value, 'b', $name), Assert::lessThan(Assert::value(), 'b')];

        yield 'lessThan a date' => [static fn(mixed $value, ?string $name): mixed => Guard::lessThan($value, new DateTimeImmutable('2026-01-01'), $name), Assert::lessThan(Assert::value(), new DateTimeImmutable('2026-01-01'))];

        yield 'lessThanOrEqual 5' => [static fn(mixed $value, ?string $name): mixed => Guard::lessThanOrEqual($value, 5, $name), Assert::lessThanOrEqual(Assert::value(), 5)];

        yield 'lessThanOrEqual 1.5' => [static fn(mixed $value, ?string $name): mixed => Guard::lessThanOrEqual($value, 1.5, $name), Assert::lessThanOrEqual(Assert::value(), 1.5)];

        yield 'lessThanOrEqual a string' => [static fn(mixed $value, ?string $name): mixed => Guard::lessThanOrEqual($value, 'b', $name), Assert::lessThanOrEqual(Assert::value(), 'b')];

        yield 'lessThanOrEqual a date' => [static fn(mixed $value, ?string $name): mixed => Guard::lessThanOrEqual($value, new DateTimeImmutable('2026-01-01'), $name), Assert::lessThanOrEqual(Assert::value(), new DateTimeImmutable('2026-01-01'))];

        yield 'greaterThan 5' => [static fn(mixed $value, ?string $name): mixed => Guard::greaterThan($value, 5, $name), Assert::greaterThan(Assert::value(), 5)];

        yield 'greaterThan 1.5' => [static fn(mixed $value, ?string $name): mixed => Guard::greaterThan($value, 1.5, $name), Assert::greaterThan(Assert::value(), 1.5)];

        yield 'greaterThan a string' => [static fn(mixed $value, ?string $name): mixed => Guard::greaterThan($value, 'b', $name), Assert::greaterThan(Assert::value(), 'b')];

        yield 'greaterThan a date' => [static fn(mixed $value, ?string $name): mixed => Guard::greaterThan($value, new DateTimeImmutable('2026-01-01'), $name), Assert::greaterThan(Assert::value(), new DateTimeImmutable('2026-01-01'))];

        yield 'greaterThanOrEqual 5' => [static fn(mixed $value, ?string $name): mixed => Guard::greaterThanOrEqual($value, 5, $name), Assert::greaterThanOrEqual(Assert::value(), 5)];

        yield 'greaterThanOrEqual 1.5' => [static fn(mixed $value, ?string $name): mixed => Guard::greaterThanOrEqual($value, 1.5, $name), Assert::greaterThanOrEqual(Assert::value(), 1.5)];

        yield 'greaterThanOrEqual a string' => [static fn(mixed $value, ?string $name): mixed => Guard::greaterThanOrEqual($value, 'b', $name), Assert::greaterThanOrEqual(Assert::value(), 'b')];

        yield 'greaterThanOrEqual a date' => [static fn(mixed $value, ?string $name): mixed => Guard::greaterThanOrEqual($value, new DateTimeImmutable('2026-01-01'), $name), Assert::greaterThanOrEqual(Assert::value(), new DateTimeImmutable('2026-01-01'))];

        yield 'between numbers' => [static fn(mixed $value, ?string $name): mixed => Guard::between($value, 1, 5, $name), Assert::between(Assert::value(), 1, 5)];

        yield 'between floats' => [static fn(mixed $value, ?string $name): mixed => Guard::between($value, 1.5, 5.0, $name), Assert::between(Assert::value(), 1.5, 5.0)];

        yield 'between strings' => [static fn(mixed $value, ?string $name): mixed => Guard::between($value, 'a', 'b', $name), Assert::between(Assert::value(), 'a', 'b')];

        yield 'positive' => [static fn(mixed $value, ?string $name): mixed => Guard::positive($value, $name), Assert::that(Assert::value())->type('int|float')->positive()];

        yield 'negative' => [static fn(mixed $value, ?string $name): mixed => Guard::negative($value, $name), Assert::that(Assert::value())->type('int|float')->negative()];

        yield 'multipleOf 5' => [static fn(mixed $value, ?string $name): mixed => Guard::multipleOf($value, 5, $name), Assert::multipleOf(Assert::value(), 5)];

        yield 'multipleOf 0.5' => [static fn(mixed $value, ?string $name): mixed => Guard::multipleOf($value, 0.5, $name), Assert::multipleOf(Assert::value(), 0.5)];

        yield 'length' => [static fn(mixed $value, ?string $name): mixed => Guard::length($value, name: $name), Assert::that(Assert::value())->isString()->length()->greaterThanOrEqual(0)];

        yield 'length from' => [static fn(mixed $value, ?string $name): mixed => Guard::length($value, 2, name: $name), Assert::that(Assert::value())->isString()->length()->greaterThanOrEqual(2)];

        yield 'length to' => [static fn(mixed $value, ?string $name): mixed => Guard::length($value, 2, 3, $name), Assert::that(Assert::value())->isString()->length()->between(2, 3)];

        yield 'count' => [static fn(mixed $value, ?string $name): mixed => Guard::count($value, name: $name), Assert::that(Assert::value())->isArray()->count()->greaterThanOrEqual(0)];

        yield 'count from' => [static fn(mixed $value, ?string $name): mixed => Guard::count($value, 2, name: $name), Assert::that(Assert::value())->isArray()->count()->greaterThanOrEqual(2)];

        yield 'count to' => [static fn(mixed $value, ?string $name): mixed => Guard::count($value, 2, 3, $name), Assert::that(Assert::value())->isArray()->count()->between(2, 3)];

        yield 'notEmpty' => [static fn(mixed $value, ?string $name): mixed => Guard::notEmpty($value, $name), Assert::notEmpty(Assert::value())];

        yield 'unique' => [static fn(mixed $value, ?string $name): mixed => Guard::unique($value, $name), Assert::unique(Assert::value())];

        yield 'notBlank' => [static fn(mixed $value, ?string $name): mixed => Guard::notBlank($value, $name), Assert::not(Assert::blank(Assert::value()))];

        yield 'startsWith' => [static fn(mixed $value, ?string $name): mixed => Guard::startsWith($value, 'a', $name), Assert::startsWith(Assert::value(), 'a')];

        yield 'endsWith' => [static fn(mixed $value, ?string $name): mixed => Guard::endsWith($value, 'a', $name), Assert::endsWith(Assert::value(), 'a')];

        yield 'contains' => [static fn(mixed $value, ?string $name): mixed => Guard::contains($value, 'a', $name), Assert::contains(Assert::value(), 'a')];

        yield 'regex' => [static fn(mixed $value, ?string $name): mixed => Guard::regex($value, '/^a/', $name), Assert::regex(Assert::value(), '/^a/')];

        yield 'another regex' => [static fn(mixed $value, ?string $name): mixed => Guard::regex($value, '/b$/', $name), Assert::regex(Assert::value(), '/b$/')];

        yield 'email' => [static fn(mixed $value, ?string $name): mixed => Guard::email($value, name: $name), Assert::email(Assert::value())];

        yield 'uuid' => [static fn(mixed $value, ?string $name): mixed => Guard::uuid($value, name: $name), Assert::uuid(Assert::value())];

        yield 'url' => [static fn(mixed $value, ?string $name): mixed => Guard::url($value, name: $name), Assert::url(Assert::value())];

        yield 'ip' => [static fn(mixed $value, ?string $name): mixed => Guard::ip($value, name: $name), Assert::ip(Assert::value())];

        yield 'hostname' => [static fn(mixed $value, ?string $name): mixed => Guard::hostname($value, name: $name), Assert::hostname(Assert::value())];

        yield 'uri' => [static fn(mixed $value, ?string $name): mixed => Guard::uri($value, name: $name), Assert::uri(Assert::value())];

        yield 'uriReference' => [static fn(mixed $value, ?string $name): mixed => Guard::uriReference($value, name: $name), Assert::uriReference(Assert::value())];

        yield 'date' => [static fn(mixed $value, ?string $name): mixed => Guard::date($value, name: $name), Assert::date(Assert::value())];

        yield 'dateTime' => [static fn(mixed $value, ?string $name): mixed => Guard::dateTime($value, name: $name), Assert::dateTime(Assert::value())];

        yield 'time' => [static fn(mixed $value, ?string $name): mixed => Guard::time($value, name: $name), Assert::time(Assert::value())];

        yield 'duration' => [static fn(mixed $value, ?string $name): mixed => Guard::duration($value, name: $name), Assert::duration(Assert::value())];

        yield 'jsonPointer' => [static fn(mixed $value, ?string $name): mixed => Guard::jsonPointer($value, name: $name), Assert::jsonPointer(Assert::value())];

        yield 'json' => [static fn(mixed $value, ?string $name): mixed => Guard::json($value, name: $name), Assert::json(Assert::value())];

        yield 'base64' => [static fn(mixed $value, ?string $name): mixed => Guard::base64($value, name: $name), Assert::base64(Assert::value())];

        yield 'ulid' => [static fn(mixed $value, ?string $name): mixed => Guard::ulid($value, name: $name), Assert::ulid(Assert::value())];

        yield 'macAddress' => [static fn(mixed $value, ?string $name): mixed => Guard::macAddress($value, name: $name), Assert::macAddress(Assert::value())];

        yield 'timezone' => [static fn(mixed $value, ?string $name): mixed => Guard::timezone($value, name: $name), Assert::timezone(Assert::value())];

        yield 'alpha' => [static fn(mixed $value, ?string $name): mixed => Guard::alpha($value, name: $name), Assert::alpha(Assert::value())];

        yield 'alphanumeric' => [static fn(mixed $value, ?string $name): mixed => Guard::alphanumeric($value, name: $name), Assert::alphanumeric(Assert::value())];

        yield 'digits' => [static fn(mixed $value, ?string $name): mixed => Guard::digits($value, name: $name), Assert::digits(Assert::value())];

        yield 'lowercase' => [static fn(mixed $value, ?string $name): mixed => Guard::lowercase($value, name: $name), Assert::lowercase(Assert::value())];

        yield 'uppercase' => [static fn(mixed $value, ?string $name): mixed => Guard::uppercase($value, name: $name), Assert::uppercase(Assert::value())];

        yield 'slug' => [static fn(mixed $value, ?string $name): mixed => Guard::slug($value, name: $name), Assert::slug(Assert::value())];

        yield 'hexColor' => [static fn(mixed $value, ?string $name): mixed => Guard::hexColor($value, name: $name), Assert::hexColor(Assert::value())];

        yield 'semver' => [static fn(mixed $value, ?string $name): mixed => Guard::semver($value, name: $name), Assert::semver(Assert::value())];

        yield 'countryCode' => [static fn(mixed $value, ?string $name): mixed => Guard::countryCode($value, name: $name), Assert::countryCode(Assert::value())];

        yield 'currencyCode' => [static fn(mixed $value, ?string $name): mixed => Guard::currencyCode($value, name: $name), Assert::currencyCode(Assert::value())];

        yield 'languageCode' => [static fn(mixed $value, ?string $name): mixed => Guard::languageCode($value, name: $name), Assert::languageCode(Assert::value())];

        yield 'iban' => [static fn(mixed $value, ?string $name): mixed => Guard::iban($value, name: $name), Assert::iban(Assert::value())];

        yield 'luhn' => [static fn(mixed $value, ?string $name): mixed => Guard::luhn($value, name: $name), Assert::luhn(Assert::value())];

        yield 'isbn' => [static fn(mixed $value, ?string $name): mixed => Guard::isbn($value, name: $name), Assert::isbn(Assert::value())];

        yield 'email unicode' => [static fn(mixed $value, ?string $name): mixed => Guard::email($value, true, $name), Assert::email(Assert::value(), true)];

        yield 'alpha unicode' => [static fn(mixed $value, ?string $name): mixed => Guard::alpha($value, true, $name), Assert::alpha(Assert::value(), true)];

        yield 'alphanumeric unicode' => [static fn(mixed $value, ?string $name): mixed => Guard::alphanumeric($value, true, $name), Assert::alphanumeric(Assert::value(), true)];

        yield 'url of ftp' => [static fn(mixed $value, ?string $name): mixed => Guard::url($value, ['ftp'], $name), Assert::url(Assert::value(), ['ftp'])];

        yield 'cidr' => [static fn(mixed $value, ?string $name): mixed => Guard::cidr($value, name: $name), Assert::cidr(Assert::value())];

        yield 'cidr 4' => [static fn(mixed $value, ?string $name): mixed => Guard::cidr($value, 4, $name), Assert::cidr(Assert::value(), 4)];

        yield 'cidr 6' => [static fn(mixed $value, ?string $name): mixed => Guard::cidr($value, 6, $name), Assert::cidr(Assert::value(), 6)];

        yield 'bic' => [static fn(mixed $value, ?string $name): mixed => Guard::bic($value, $name), Assert::bic(Assert::value())];

        yield 'encoding' => [static fn(mixed $value, ?string $name): mixed => Guard::encoding($value, name: $name), Assert::encoding(Assert::value())];

        yield 'encoding ASCII' => [static fn(mixed $value, ?string $name): mixed => Guard::encoding($value, 'ASCII', $name), Assert::encoding(Assert::value(), 'ASCII')];

        yield 'ip 6' => [static fn(mixed $value, ?string $name): mixed => Guard::ip($value, 6, $name), Assert::ip(Assert::value(), 6)];

        yield 'ip 4' => [static fn(mixed $value, ?string $name): mixed => Guard::ip($value, 4, $name), Assert::ip(Assert::value(), 4)];

        yield 'isbn 13' => [static fn(mixed $value, ?string $name): mixed => Guard::isbn($value, 13, $name), Assert::isbn(Assert::value(), 13)];

        yield 'dateFormat' => [static fn(mixed $value, ?string $name): mixed => Guard::dateFormat($value, 'd.m.Y', $name), Assert::dateFormat(Assert::value(), 'd.m.Y')];

        yield 'that' => [static fn(mixed $value, ?string $name): mixed => Guard::that($value, Assert::each(Assert::value(), Assert::isInt(Assert::value())), $name), Assert::each(Assert::value(), Assert::isInt(Assert::value()))];
    }

    public function testTheMessage(): void
    {
        try {
            Guard::between(500, 1, 100, 'limit');
            self::fail('It does not pass.');
        } catch (GuardException $exception) {
            self::assertSame('limit must be greater than or equal to 1 and less than or equal to 100', $exception->getMessage());
            self::assertSame(['between'], array_map(static fn(Violation $violation): string => $violation->code, $exception->violations));
        }
    }

    public function testEveryViolationInTheMessage(): void
    {
        $this->expectException(GuardException::class);
        $this->expectExceptionMessage('ids[0] must be of type int, string given' . PHP_EOL . 'ids[2] must be of type int, string given');

        Guard::that(['a', 1, 'b'], Assert::each(Assert::value(), Assert::isInt(Assert::value())), 'ids');
    }

    /**
     * A rule with settings is compiled once, and those kept are bounded: settings may come from data.
     *
     * @throws ReflectionException
     */
    public function testCompiledRulesAreKeptAndBounded(): void
    {
        $compiled = new ReflectionProperty(Guard::class, 'compiled');
        $compiled->setValue(null, []);
        Guard::length('a', 1);
        $first = $compiled->getValue();
        Guard::length('a', 1);
        self::assertSame($first, $compiled->getValue());

        for ($max = 1; $max < 500; ++$max) {
            Guard::length('a', 1, $max);
        }

        self::assertIsArray($compiled->getValue());
        self::assertCount(500, $compiled->getValue());

        Guard::length('a', 1, 500);
        self::assertCount(1, $compiled->getValue());
    }

    /**
     * A rule that is new in Assert is noticed here.
     */
    public function testEveryRuleOfAssertHasAGuard(): void
    {
        $rules = [];

        foreach ((new ReflectionClass(Assert::class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $type = $method->getReturnType();

            if ($type instanceof ReflectionNamedType && $type->getName() === Predicate::class) {
                $rules[] = $method->getName();
            }
        }

        self::assertSame([], array_values(array_filter(
            $rules,
            static fn(string $rule): bool => method_exists(Guard::class, $rule) === isset(self::WITHOUT[$rule]),
        )));
    }

    /**
     * @param Closure(mixed, ?string): mixed $guard
     *
     * @return list<string>
     */
    private static function violations(Closure $guard, mixed $value, ?string $name): array
    {
        try {
            $given = $guard($value, $name);
            // NAN is identical to nothing, itself too
            self::assertTrue($given === $value || (\is_float($given) && is_nan($given) && \is_float($value) && is_nan($value)));

            return [];
        } catch (GuardException $exception) {
            // one with nothing in it would be a guard that refuses what its rule passes
            return $exception->violations === [] ? ['nothing is wrong'] : self::told($exception->violations);
        }
    }

    /**
     * @param list<Violation> $violations
     *
     * @return list<string>
     */
    private static function told(array $violations): array
    {
        return array_map(static fn(Violation $violation): string => "{$violation->code}: {$violation->message} "
            . var_export(array_diff_key($violation->parameters, ['value' => true]), true), $violations);
    }

    /**
     * @return list<mixed>
     */
    private static function values(): array
    {
        return [
            null, true, false, NAN, 0, 1, 2, 5, 6, 10, -1, -5, PHP_INT_MAX, 0.0, 1.0, 1.5, 0.3, 5.0, -2.5, INF, -INF,
            '', ' ', '0', '5', '1.5', 'a', 'b', 'ab', 'abc', 'abcd', 'cab', 'A', 'AB', 'Ab', 'é', 'żó', 'é1', 'a1', '01', '79927398713', 'x y',
            [], [1], [1, 2], [1, 1], [1, 2, 3], ['a', 'b', 'c', 'd'], ['k' => 5],
            new stdClass(), new ArrayObject([1, 2]), new DateTimeImmutable('2025-01-01'), new DateTimeImmutable('2026-01-01'), new DateTimeImmutable('2027-01-01'),
            static fn(): int => 1, 'strlen', ArrayObject::class, stdClass::class, Countable::class,
            'a@b.co', 'ż@b.co', 'f47ac10b-58cc-4372-a567-0e02b2c3d479', 'https://a.co/b?c', 'ftp://a.co', '127.0.0.1', '::1', 'a.co', 'urn:isbn:1', '../a',
            '2026-12-24', '24.12.2026', '31.02.2026', '2026-12-24T10:20:30Z', '10:20:30Z', 'P1D', '/a/b', '{}', 'aGk=', '01ARZ3NDEKTSV4RRFFQ69G5FAV',
            '01:23:45:67:89:ab', 'Europe/Moscow', 'hello-world-2', '#fff', '1.2.3', 'DE', 'EUR', 'en', 'DE89370400440532013000', '9783161484100', '316148410X',
            '10.0.0.0/8', '2001:db8::/32', 'DEUTDEFF', "\xFF", [1 => 'a'],
        ];
    }
}
