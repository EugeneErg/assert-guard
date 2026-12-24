<?php

declare(strict_types=1);

namespace EugeneErg\AssertGuard;

use Closure;
use EugeneErg\Assert\Assert;
use EugeneErg\Assert\Chain;
use EugeneErg\Assert\Expressions\Ref;
use EugeneErg\Assert\Rule;
use EugeneErg\Assert\Violation;

/**
 * Checks an argument by a rule of Assert and returns it:
 *
 *     $this->email = Guard::email($email, 'email');
 *
 * A value that passes costs an if or a call of a compiled rule; the rule itself is built to tell what is wrong.
 */
final class Guard
{
    /** how many rules with settings of their own are kept compiled */
    private const int KEPT = 500;

    /** @var array<string, Closure(mixed): bool> */
    private static array $compiled = [];

    // Types

    /**
     * Text.
     *
     * @psalm-assert string $value
     *
     * @throws GuardException
     */
    public static function string(mixed $value, ?string $name = null): string
    {
        if (!\is_string($value)) {
            self::refuse(Assert::isString(Assert::value()), $value, $name);
        }

        return $value;
    }

    /**
     * A whole number.
     *
     * @psalm-assert int $value
     *
     * @throws GuardException
     */
    public static function int(mixed $value, ?string $name = null): int
    {
        if (!\is_int($value)) {
            self::refuse(Assert::isInt(Assert::value()), $value, $name);
        }

        return $value;
    }

    /**
     * A float: 1 is an int, and no float.
     *
     * @psalm-assert float $value
     *
     * @throws GuardException
     */
    public static function float(mixed $value, ?string $name = null): float
    {
        if (!\is_float($value)) {
            self::refuse(Assert::isFloat(Assert::value()), $value, $name);
        }

        return $value;
    }

    /**
     * True or false.
     *
     * @psalm-assert bool $value
     *
     * @throws GuardException
     */
    public static function bool(mixed $value, ?string $name = null): bool
    {
        if (!\is_bool($value)) {
            self::refuse(Assert::isBool(Assert::value()), $value, $name);
        }

        return $value;
    }

    /**
     * An array.
     *
     * @psalm-assert array<array-key, mixed> $value
     *
     * @return array<array-key, mixed>
     *
     * @throws GuardException
     */
    public static function array(mixed $value, ?string $name = null): array
    {
        if (!\is_array($value)) {
            self::refuse(Assert::isArray(Assert::value()), $value, $name);
        }

        return $value;
    }

    /**
     * An array with the keys 0, 1, 2 and on.
     *
     * @psalm-assert list<mixed> $value
     *
     * @return list<mixed>
     *
     * @throws GuardException
     */
    public static function list(mixed $value, ?string $name = null): array
    {
        if (!\is_array($value) || !array_is_list($value)) {
            self::refuse(Assert::isList(Assert::value()), $value, $name);
        }

        return $value;
    }

    /**
     * An object of any class.
     *
     * @psalm-assert object $value
     *
     * @throws GuardException
     */
    public static function object(mixed $value, ?string $name = null): object
    {
        if (!\is_object($value)) {
            self::refuse(Assert::isObject(Assert::value()), $value, $name);
        }

        return $value;
    }

    /**
     * An array or a Traversable.
     *
     * @psalm-assert iterable<mixed, mixed> $value
     *
     * @return iterable<mixed, mixed>
     *
     * @throws GuardException
     */
    public static function iterable(mixed $value, ?string $name = null): iterable
    {
        if (!is_iterable($value)) {
            self::refuse(Assert::isIterable(Assert::value()), $value, $name);
        }

        return $value;
    }

    /**
     * What can be called.
     *
     * @psalm-assert callable(mixed...): mixed $value
     *
     * @return callable(mixed...): mixed
     *
     * @throws GuardException
     */
    public static function callable(mixed $value, ?string $name = null): callable
    {
        if (!\is_callable($value)) {
            self::refuse(Assert::isCallable(Assert::value()), $value, $name);
        }

        return $value;
    }

    /**
     * A number, or a string that is one: 5, "5", "1.5e3".
     *
     * @psalm-assert numeric $value
     *
     * @return float|int|numeric-string
     *
     * @throws GuardException
     */
    public static function numeric(mixed $value, ?string $name = null): float|int|string
    {
        if (!is_numeric($value)) {
            self::refuse(Assert::isNumeric(Assert::value()), $value, $name);
        }

        return $value;
    }

    /**
     * Anything but null.
     *
     * @template T
     *
     * @psalm-assert !null $value
     *
     * @param null|T $value
     *
     * @return T
     *
     * @throws GuardException
     */
    public static function notNull(mixed $value, ?string $name = null): mixed
    {
        if ($value === null) {
            self::refuse(Assert::not(Assert::isNull(Assert::value())), $value, $name);
        }

        return $value;
    }

    /**
     * An object of the class.
     *
     * @template T of object
     *
     * @psalm-assert T $value
     *
     * @param class-string<T> $class
     *
     * @return T
     *
     * @throws GuardException
     */
    public static function instanceOf(mixed $value, string $class, ?string $name = null): object
    {
        if (!$value instanceof $class) {
            self::refuse(Assert::instanceOf(Assert::value(), $class), $value, $name);
        }

        return $value;
    }

    /**
     * The name of the class, or of one that extends or implements it.
     *
     * @template T of object
     *
     * @psalm-assert class-string<T> $value
     *
     * @param class-string<T> $class
     *
     * @return class-string<T>
     *
     * @throws GuardException
     */
    public static function classString(mixed $value, string $class, ?string $name = null): string
    {
        if (!\is_string($value) || !is_a($value, $class, true)) {
            self::refuse(Assert::that(Assert::value())->isString()->isA($class, true), $value, $name);
        }

        return $value;
    }

    // Comparison

    /**
     * The same value (===).
     *
     * @template T
     *
     * @psalm-assert =T $value
     *
     * @param T $expected
     *
     * @return T
     *
     * @throws GuardException
     */
    public static function equal(mixed $value, mixed $expected, ?string $name = null): mixed
    {
        if ($value !== $expected) {
            self::refuse(Assert::equal(Assert::value(), $expected), $value, $name);
        }

        return $value;
    }

    /**
     * One of the values (===).
     *
     * @template T
     *
     * @psalm-assert T $value
     *
     * @param array<array-key, T> $choices
     *
     * @return T
     *
     * @throws GuardException
     */
    public static function in(mixed $value, array $choices, ?string $name = null): mixed
    {
        if (!\in_array($value, $choices, true)) {
            self::refuse(Assert::in(Assert::value(), $choices), $value, $name);
        }

        return $value;
    }

    /**
     * Less than the limit. Numbers are compared with numbers, strings with strings, dates with dates.
     *
     * @template T
     *
     * @param T $value
     *
     * @return T
     *
     * @throws GuardException
     */
    public static function lessThan(mixed $value, mixed $limit, ?string $name = null): mixed
    {
        if (!(self::areNumbers($value, $limit) ? ($value <=> $limit) < 0 : Assert::lessThan(Assert::value(), $limit)->validate($value))) {
            self::refuse(Assert::lessThan(Assert::value(), $limit), $value, $name);
        }

        return $value;
    }

    /**
     * The limit at most. Numbers are compared with numbers, strings with strings, dates with dates.
     *
     * @template T
     *
     * @param T $value
     *
     * @return T
     *
     * @throws GuardException
     */
    public static function lessThanOrEqual(mixed $value, mixed $limit, ?string $name = null): mixed
    {
        if (!(self::areNumbers($value, $limit) ? ($value <=> $limit) <= 0 : Assert::lessThanOrEqual(Assert::value(), $limit)->validate($value))) {
            self::refuse(Assert::lessThanOrEqual(Assert::value(), $limit), $value, $name);
        }

        return $value;
    }

    /**
     * Greater than the limit. Numbers are compared with numbers, strings with strings, dates with dates.
     *
     * @template T
     *
     * @param T $value
     *
     * @return T
     *
     * @throws GuardException
     */
    public static function greaterThan(mixed $value, mixed $limit, ?string $name = null): mixed
    {
        if (!(self::areNumbers($value, $limit) ? ($value <=> $limit) > 0 : Assert::greaterThan(Assert::value(), $limit)->validate($value))) {
            self::refuse(Assert::greaterThan(Assert::value(), $limit), $value, $name);
        }

        return $value;
    }

    /**
     * The limit at least. Numbers are compared with numbers, strings with strings, dates with dates.
     *
     * @template T
     *
     * @param T $value
     *
     * @return T
     *
     * @throws GuardException
     */
    public static function greaterThanOrEqual(mixed $value, mixed $limit, ?string $name = null): mixed
    {
        if (!(self::areNumbers($value, $limit) ? ($value <=> $limit) >= 0 : Assert::greaterThanOrEqual(Assert::value(), $limit)->validate($value))) {
            self::refuse(Assert::greaterThanOrEqual(Assert::value(), $limit), $value, $name);
        }

        return $value;
    }

    /**
     * From one limit to the other, both included.
     *
     * @template T
     *
     * @param T $value
     *
     * @return T
     *
     * @throws GuardException
     */
    public static function between(mixed $value, mixed $from, mixed $to, ?string $name = null): mixed
    {
        $passes = self::areNumbers($value, $from, $to)
            ? ($value <=> $from) >= 0 && ($value <=> $to) <= 0
            : Assert::between(Assert::value(), $from, $to)->validate($value);

        if (!$passes) {
            self::refuse(Assert::between(Assert::value(), $from, $to), $value, $name);
        }

        return $value;
    }

    /**
     * Greater than 0.
     *
     * @psalm-assert float|positive-int $value
     *
     * @return float|positive-int
     *
     * @throws GuardException
     */
    public static function positive(mixed $value, ?string $name = null): float|int
    {
        if ((!\is_int($value) && !\is_float($value)) || ($value <=> 0) !== 1) {
            self::refuse(Assert::that(Assert::value())->type('int|float')->positive(), $value, $name);
        }

        return $value;
    }

    /**
     * Less than 0.
     *
     * @psalm-assert float|negative-int $value
     *
     * @return float|negative-int
     *
     * @throws GuardException
     */
    public static function negative(mixed $value, ?string $name = null): float|int
    {
        if ((!\is_int($value) && !\is_float($value)) || ($value <=> 0) !== -1) {
            self::refuse(Assert::that(Assert::value())->type('int|float')->negative(), $value, $name);
        }

        return $value;
    }

    /**
     * A whole number of divisors; 0.3 is a multiple of 0.1.
     *
     * @psalm-assert float|int $value
     *
     * @throws GuardException
     */
    public static function multipleOf(mixed $value, float|int $divisor, ?string $name = null): float|int
    {
        $rule = static fn(Ref $number): Rule => Assert::multipleOf($number, $divisor);

        if ((!\is_int($value) && !\is_float($value)) || !self::passes(self::key('multipleOf', var_export($divisor, true)), $rule, $value)) {
            self::refuse($rule(Assert::value()), $value, $name);
        }

        return $value;
    }

    // Sizes

    /**
     * A string of so many characters.
     *
     * @psalm-assert string $value
     *
     * @throws GuardException
     */
    public static function length(mixed $value, int $min = 0, ?int $max = null, ?string $name = null): string
    {
        return self::text(self::key('length', $min, $max), static fn(Ref $text): Rule => self::size(Assert::that($text)->isString()->length(), $min, $max), $value, $name);
    }

    /**
     * An array of so many items.
     *
     * @psalm-assert array<array-key, mixed> $value
     *
     * @return array<array-key, mixed>
     *
     * @throws GuardException
     */
    public static function count(mixed $value, int $min = 0, ?int $max = null, ?string $name = null): array
    {
        if (!\is_array($value) || \count($value) < $min || ($max !== null && \count($value) > $max)) {
            self::refuse(self::size(Assert::that(Assert::value())->isArray()->count(), $min, $max), $value, $name);
        }

        return $value;
    }

    /**
     * Not empty as PHP has it: not "", "0", 0, false, null or [].
     *
     * @template T
     *
     * @psalm-assert !empty $value
     *
     * @param T $value
     *
     * @return T
     *
     * @throws GuardException
     */
    public static function notEmpty(mixed $value, ?string $name = null): mixed
    {
        if (!self::passes('notEmpty', Assert::notEmpty(...), $value)) {
            self::refuse(Assert::notEmpty(Assert::value()), $value, $name);
        }

        return $value;
    }

    /**
     * An array with no two items identical (===).
     *
     * @psalm-assert array<array-key, mixed> $value
     *
     * @return array<array-key, mixed>
     *
     * @throws GuardException
     */
    public static function unique(mixed $value, ?string $name = null): array
    {
        if (!\is_array($value) || !self::passes('unique', Assert::unique(...), $value)) {
            self::refuse(Assert::unique(Assert::value()), $value, $name);
        }

        return $value;
    }

    // Strings

    /**
     * Text with something but white space.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function notBlank(mixed $value, ?string $name = null): string
    {
        return self::filled('notBlank', static fn(Ref $text): Rule => Assert::not(Assert::blank($text)), $value, $name);
    }

    /**
     * Begins with the prefix.
     *
     * @psalm-assert string $value
     *
     * @throws GuardException
     */
    public static function startsWith(mixed $value, string $prefix, ?string $name = null): string
    {
        if (!\is_string($value) || !str_starts_with($value, $prefix)) {
            self::refuse(Assert::startsWith(Assert::value(), $prefix), $value, $name);
        }

        return $value;
    }

    /**
     * Ends with the suffix.
     *
     * @psalm-assert string $value
     *
     * @throws GuardException
     */
    public static function endsWith(mixed $value, string $suffix, ?string $name = null): string
    {
        if (!\is_string($value) || !str_ends_with($value, $suffix)) {
            self::refuse(Assert::endsWith(Assert::value(), $suffix), $value, $name);
        }

        return $value;
    }

    /**
     * Has the string inside.
     *
     * @psalm-assert string $value
     *
     * @throws GuardException
     */
    public static function contains(mixed $value, string $needle, ?string $name = null): string
    {
        if (!\is_string($value) || !str_contains($value, $needle)) {
            self::refuse(Assert::contains(Assert::value(), $needle), $value, $name);
        }

        return $value;
    }

    /**
     * Text whose bytes are right in the encoding, as mbstring names it.
     *
     * @psalm-assert string $value
     *
     * @throws GuardException
     */
    public static function encoding(mixed $value, string $encoding = 'UTF-8', ?string $name = null): string
    {
        return self::text(self::key('encoding', $encoding), static fn(Ref $text): Rule => Assert::encoding($text, $encoding), $value, $name);
    }

    /**
     * Matches the regular expression.
     *
     * @psalm-assert string $value
     *
     * @throws GuardException
     */
    public static function regex(mixed $value, string $pattern, ?string $name = null): string
    {
        return self::text(self::key('regex', $pattern), static fn(Ref $text): Rule => Assert::regex($text, $pattern), $value, $name);
    }

    // Formats

    /**
     * An address of email.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function email(mixed $value, bool $unicode = false, ?string $name = null): string
    {
        return self::filled(self::key('email', $unicode), static fn(Ref $text): Rule => Assert::email($text, $unicode), $value, $name);
    }

    /**
     * A UUID.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function uuid(mixed $value, ?string $name = null): string
    {
        return self::filled('uuid', Assert::uuid(...), $value, $name);
    }

    /**
     * A URL of one of the schemes.
     *
     * @psalm-assert non-empty-string $value
     *
     * @param non-empty-list<string> $schemes
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function url(mixed $value, array $schemes = ['http', 'https'], ?string $name = null): string
    {
        return self::filled(self::key('url', ...$schemes), static fn(Ref $text): Rule => Assert::url($text, $schemes), $value, $name);
    }

    /**
     * A date in the format of PHP: "d.m.Y".
     *
     * @psalm-assert string $value
     *
     * @throws GuardException
     */
    public static function dateFormat(mixed $value, string $format, ?string $name = null): string
    {
        return self::text(self::key('dateFormat', $format), static fn(Ref $text): Rule => Assert::dateFormat($text, $format), $value, $name);
    }

    /**
     * An IP address, of version 4 or 6 or of either.
     *
     * @psalm-assert non-empty-string $value
     *
     * @param null|4|6 $version
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function ip(mixed $value, ?int $version = null, ?string $name = null): string
    {
        return self::filled(self::key('ip', $version), static fn(Ref $text): Rule => Assert::ip($text, $version), $value, $name);
    }

    /**
     * A range of addresses: "10.0.0.0/8".
     *
     * @psalm-assert non-empty-string $value
     *
     * @param null|4|6 $version
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function cidr(mixed $value, ?int $version = null, ?string $name = null): string
    {
        return self::filled(self::key('cidr', $version), static fn(Ref $text): Rule => Assert::cidr($text, $version), $value, $name);
    }

    /**
     * A name of a host.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function hostname(mixed $value, ?string $name = null): string
    {
        return self::filled('hostname', Assert::hostname(...), $value, $name);
    }

    /**
     * An absolute URI.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function uri(mixed $value, ?string $name = null): string
    {
        return self::filled('uri', Assert::uri(...), $value, $name);
    }

    /**
     * A URI or a relative reference; the empty string is one.
     *
     * @psalm-assert string $value
     *
     * @throws GuardException
     */
    public static function uriReference(mixed $value, ?string $name = null): string
    {
        return self::text('uriReference', Assert::uriReference(...), $value, $name);
    }

    /**
     * A date: "2026-12-24".
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function date(mixed $value, ?string $name = null): string
    {
        return self::filled('date', Assert::date(...), $value, $name);
    }

    /**
     * A date and time of RFC 3339.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function dateTime(mixed $value, ?string $name = null): string
    {
        return self::filled('dateTime', Assert::dateTime(...), $value, $name);
    }

    /**
     * A time of RFC 3339.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function time(mixed $value, ?string $name = null): string
    {
        return self::filled('time', Assert::time(...), $value, $name);
    }

    /**
     * A duration of ISO 8601.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function duration(mixed $value, ?string $name = null): string
    {
        return self::filled('duration', Assert::duration(...), $value, $name);
    }

    /**
     * A JSON Pointer; the empty string is one.
     *
     * @psalm-assert string $value
     *
     * @throws GuardException
     */
    public static function jsonPointer(mixed $value, ?string $name = null): string
    {
        return self::text('jsonPointer', Assert::jsonPointer(...), $value, $name);
    }

    /**
     * A JSON text.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function json(mixed $value, ?string $name = null): string
    {
        return self::filled('json', Assert::json(...), $value, $name);
    }

    /**
     * Base64 with its padding; the empty string is base64.
     *
     * @psalm-assert string $value
     *
     * @throws GuardException
     */
    public static function base64(mixed $value, ?string $name = null): string
    {
        return self::text('base64', Assert::base64(...), $value, $name);
    }

    /**
     * A ULID.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function ulid(mixed $value, ?string $name = null): string
    {
        return self::filled('ulid', Assert::ulid(...), $value, $name);
    }

    /**
     * A MAC address.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function macAddress(mixed $value, ?string $name = null): string
    {
        return self::filled('macAddress', Assert::macAddress(...), $value, $name);
    }

    /**
     * A time zone of the IANA database.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function timezone(mixed $value, ?string $name = null): string
    {
        return self::filled('timezone', Assert::timezone(...), $value, $name);
    }

    /**
     * Letters only.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function alpha(mixed $value, bool $unicode = false, ?string $name = null): string
    {
        return self::filled(self::key('alpha', $unicode), static fn(Ref $text): Rule => Assert::alpha($text, $unicode), $value, $name);
    }

    /**
     * Letters and digits only.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function alphanumeric(mixed $value, bool $unicode = false, ?string $name = null): string
    {
        return self::filled(self::key('alphanumeric', $unicode), static fn(Ref $text): Rule => Assert::alphanumeric($text, $unicode), $value, $name);
    }

    /**
     * Digits only.
     *
     * @psalm-assert numeric-string $value
     *
     * @return numeric-string
     *
     * @throws GuardException
     */
    public static function digits(mixed $value, ?string $name = null): string
    {
        if (!is_numeric($value) || !\is_string($value) || !self::passes('digits', Assert::digits(...), $value)) {
            self::refuse(Assert::digits(Assert::value()), $value, $name);
        }

        return $value;
    }

    /**
     * No uppercase letters.
     *
     * @psalm-assert string $value
     *
     * @throws GuardException
     */
    public static function lowercase(mixed $value, ?string $name = null): string
    {
        return self::text('lowercase', Assert::lowercase(...), $value, $name);
    }

    /**
     * No lowercase letters.
     *
     * @psalm-assert string $value
     *
     * @throws GuardException
     */
    public static function uppercase(mixed $value, ?string $name = null): string
    {
        return self::text('uppercase', Assert::uppercase(...), $value, $name);
    }

    /**
     * Words of small letters and digits, joined by hyphens.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function slug(mixed $value, ?string $name = null): string
    {
        return self::filled('slug', Assert::slug(...), $value, $name);
    }

    /**
     * A color as CSS writes it: "#fff".
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function hexColor(mixed $value, ?string $name = null): string
    {
        return self::filled('hexColor', Assert::hexColor(...), $value, $name);
    }

    /**
     * A semantic version: "1.2.3".
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function semver(mixed $value, ?string $name = null): string
    {
        return self::filled('semver', Assert::semver(...), $value, $name);
    }

    /**
     * A country of ISO 3166-1: "DE".
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function countryCode(mixed $value, ?string $name = null): string
    {
        return self::filled('countryCode', Assert::countryCode(...), $value, $name);
    }

    /**
     * A currency of ISO 4217: "EUR".
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function currencyCode(mixed $value, ?string $name = null): string
    {
        return self::filled('currencyCode', Assert::currencyCode(...), $value, $name);
    }

    /**
     * A language of ISO 639-1: "en".
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function languageCode(mixed $value, ?string $name = null): string
    {
        return self::filled('languageCode', Assert::languageCode(...), $value, $name);
    }

    /**
     * An IBAN with right check digits.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function iban(mixed $value, ?string $name = null): string
    {
        return self::filled('iban', Assert::iban(...), $value, $name);
    }

    /**
     * A BIC (SWIFT code) of a bank.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function bic(mixed $value, ?string $name = null): string
    {
        return self::filled('bic', Assert::bic(...), $value, $name);
    }

    /**
     * Digits with a right check digit of Luhn: a number of a card.
     *
     * @psalm-assert non-empty-string $value
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function luhn(mixed $value, ?string $name = null): string
    {
        return self::filled('luhn', Assert::luhn(...), $value, $name);
    }

    /**
     * An ISBN-10 or ISBN-13, or only one of them.
     *
     * @psalm-assert non-empty-string $value
     *
     * @param null|10|13 $type
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    public static function isbn(mixed $value, ?int $type = null, ?string $name = null): string
    {
        return self::filled(self::key('isbn', $type), static fn(Ref $text): Rule => Assert::isbn($text, $type), $value, $name);
    }

    // Any rule

    /**
     * What passes a rule of Assert, written about Assert::value(): a list of numbers, a map with some keys, one thing or another.
     *
     * @template T
     *
     * @param T $value
     *
     * @return T
     *
     * @throws GuardException
     */
    public static function that(mixed $value, Rule $rule, ?string $name = null): mixed
    {
        self::decide($rule, $value, $name);

        return $value;
    }

    /** @phpstan-assert-if-true float|int $values */
    private static function areNumbers(mixed ...$values): bool
    {
        foreach ($values as $value) {
            if (!\is_int($value) && !\is_float($value)) {
                return false;
            }
        }

        return true;
    }

    private static function size(Chain $size, int $min, ?int $max): Rule
    {
        return $max === null ? $size->greaterThanOrEqual($min) : $size->between($min, $max);
    }

    /**
     * @param Closure(Ref): Rule $rule of a string
     *
     * @throws GuardException
     */
    private static function text(string $key, Closure $rule, mixed $value, ?string $name): string
    {
        if (!\is_string($value) || !self::passes($key, $rule, $value)) {
            self::refuse($rule(Assert::value()), $value, $name);
        }

        return $value;
    }

    /**
     * @param Closure(Ref): Rule $rule of a string, one the empty string does not pass
     *
     * @return non-empty-string
     *
     * @throws GuardException
     */
    private static function filled(string $key, Closure $rule, mixed $value, ?string $name): string
    {
        if (!\is_string($value) || $value === '' || !self::passes($key, $rule, $value)) {
            self::refuse($rule(Assert::value()), $value, $name);
        }

        return $value;
    }

    /**
     * @param string             $key  of the rule with its settings: it is compiled once
     * @param Closure(Ref): Rule $rule
     */
    private static function passes(string $key, Closure $rule, mixed $value): bool
    {
        if (!isset(self::$compiled[$key])) {
            if (\count(self::$compiled) >= self::KEPT) {
                self::$compiled = [];
            }

            self::$compiled[$key] = Assert::compile($rule(Assert::value()))->closure();
        }

        return (self::$compiled[$key])($value);
    }

    /**
     * Of a rule with its settings.
     */
    private static function key(string $rule, bool|int|string|null ...$settings): string
    {
        return implode("\n", [$rule, ...$settings]);
    }

    /**
     * The rule decides whether the value passes.
     *
     * @throws GuardException
     */
    private static function decide(Rule $rule, mixed $value, ?string $name): void
    {
        $violations = self::violations($rule, $value, $name);

        if ($violations !== []) {
            throw new GuardException($violations);
        }
    }

    /**
     * For a value that is known not to pass: the rule tells what is wrong.
     *
     * @throws GuardException
     */
    private static function refuse(Rule $rule, mixed $value, ?string $name): never
    {
        /** @var non-empty-list<Violation> $violations */
        $violations = self::violations($rule, $value, $name);

        throw new GuardException($violations);
    }

    /** @return list<Violation> */
    private static function violations(Rule $rule, mixed $value, ?string $name): array
    {
        // the name is the key of the value: every message begins with it, one about an item inside too
        return $name === null
            ? $rule->violations($value)
            : Assert::each(Assert::value(), $rule)->violations([$name => $value]);
    }
}
