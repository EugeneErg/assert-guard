# eugene-erg/assert-guard

Guards of function arguments in one line, by the rules of [eugene-erg/assert](https://github.com/EugeneErg/Assert). A guard checks a value and gives it back, and PHPStan and Psalm know its type after it.

```bash
composer require eugene-erg/assert-guard
```

PHP 8.3+, no framework.

## Use

```php
use EugeneErg\AssertGuard\Guard;

final class Subscription
{
    public readonly string $email;

    public function __construct(string $email, public readonly int $months)
    {
        $this->email = Guard::email($email, 'email');
        Guard::between($months, 1, 24, 'months');
    }
}

new Subscription('ann@example.com', 36);
// GuardException: months must be greater than or equal to 1 and less than or equal to 24
```

The last argument is the name for the message; without it the message says `value`.

`GuardException` is an `InvalidArgumentException`. Its `violations` are those of Assert, with a code and parameters, so they are translated and shown as any others.

## Guards

| | |
|---|---|
| Types | `string` `int` `float` `bool` `array` `list` `object` `iterable` `callable` `numeric` `notNull` `instanceOf` `classString` |
| Comparison | `equal` `in` `lessThan` `lessThanOrEqual` `greaterThan` `greaterThanOrEqual` `between` `positive` `negative` `multipleOf` |
| Sizes | `length` `count` `notEmpty` `unique` |
| Strings | `notBlank` `startsWith` `endsWith` `contains` `regex` `encoding` |
| Formats | `email` `uuid` `url` `dateFormat` `ip` `cidr` `hostname` `uri` `uriReference` `date` `dateTime` `time` `duration` `jsonPointer` `json` `base64` `ulid` `macAddress` `timezone` `alpha` `alphanumeric` `digits` `lowercase` `uppercase` `slug` `hexColor` `semver` `countryCode` `currencyCode` `languageCode` `iban` `bic` `luhn` `isbn` |
| Any rule | `that` |

Types are strict: `Guard::int('5')` refuses. `Guard::length($name, 1, 100)` and `Guard::count($items, 1)` take the least and the most.

For what has no guard of its own, a list or one thing of two, `that()` takes a rule written about `Assert::value()`:

```php
use EugeneErg\Assert\Assert;

Guard::that($ids, Assert::each(Assert::value(), Assert::isInt(Assert::value())), 'ids');
// ids[2] must be of type int, string given
```

A guard for `null` too is PHP itself: `$age === null ? null : Guard::int($age, 'age')`.

## Types

```php
$email = Guard::email($input);                       // non-empty-string
Guard::instanceOf($listener, Listener::class);       // $listener is a Listener below
$class = Guard::classString($name, Listener::class); // class-string<Listener>
$user  = Guard::notNull($users->find($id), 'user');  // User, not ?User
```

They are plain annotations: no plugin is needed for either tool.

## Speed

A value that passes costs an `if`, or a call of a rule compiled once. In a warm process, in microseconds, beside webmozart/assert 2.6:

| | assert-guard | webmozart/assert |
|---|---:|---:|
| `int` | 0.04 | 0.03 |
| `instanceOf` | 0.06 | 0.06 |
| `between` | 0.19 | 0.04 |
| `uuid` | 0.42 | 0.21 |
| `length` | 0.67 | 0.21 |
| `email` | 1.6 | 0.7 |

## When you do not need it

- **You use nothing else of Assert**: [webmozart/assert](https://github.com/webmozarts/assert) guards arguments as well, depends on nothing and is faster. This package is for a project whose classes are checked by Assert already: the same rules, codes, messages and translations in both places.
- **Data from outside**, a request or a file: [`Assert::hydrate()`](https://eugeneerg.github.io/docs/assert/classes) tells everything that is wrong, a guard only the first thing.

## Development

```bash
composer check   # code style, PHPStan at the highest level, tests, mutation tests
```

`GuardTest` runs every guard and the rule of Assert it stands for over the same hundred values: they have to agree on each, and on what they say. It also fails when Assert has a new rule and there is no guard for it.
