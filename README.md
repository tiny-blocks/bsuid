# Bsuid

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/bsuid/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Creating](#creating)
        - [from](#from)
        - [tryFrom](#tryfrom)
    + [Reading](#reading)
        - [country](#country)
        - [isParent](#isparent)
    + [Comparing](#comparing)
        - [equals](#equals)
        - [hashCode](#hashcode)
    + [Converting](#converting)
        - [toString](#tostring)
        - [toJson](#tojson)
        - [JSON](#json)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

An immutable value object for the WhatsApp business-scoped user ID (BSUID), the identifier Meta assigns to a WhatsApp
user within a business. It comes in every incoming message webhook, so the user can be identified and answered even when
the phone number is hidden behind a username.

Both formats of the
[Meta documentation](https://developers.facebook.com/documentation/business-messaging/whatsapp/business-scoped-user-ids/)
are supported. The country is an ISO 3166-1 alpha-2 code.

| Kind         | Format                                                           | Example                       |
|--------------|------------------------------------------------------------------|-------------------------------|
| BSUID        | Country, period, 1 to 128 alphanumeric characters                | `US.13491208655302741918`     |
| Parent BSUID | Country, period, `ENT`, period, 1 to 128 alphanumeric characters | `US.ENT.11815799212886844830` |

Documentation: [tiny-blocks.github.io/bsuid](https://tiny-blocks.github.io/bsuid/)

## Installation

```bash
composer require tiny-blocks/bsuid
```

## How to use

Create a `Bsuid` from the value of the webhook, and send its text back to the Meta API.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Bsuid\Bsuid;

$bsuid = Bsuid::from(value: 'BR.13491208655302741918');

$bsuid->country()->name(); # Brazil
$bsuid->isParent();        # false
$bsuid->toString();        # BR.13491208655302741918
```

The short examples below use the same imports.

### Creating

#### from

Creates a `Bsuid` from its text. Surrounding whitespace is ignored.

```php
Bsuid::from(value: ' US.13491208655302741918 ')->toString(); # US.13491208655302741918
```

Raises `TinyBlocks\Bsuid\Exceptions\InvalidBsuid` when the value has neither of the two formats, or its country code is
not one of ISO 3166-1, which has none for Kosovo (`XK`). A BSUID identifies a person, so the rejected value is absent
from the exception message and from the frames of this library in the stack trace. The frames of the calling code may
still show it.

#### tryFrom

Does the same as [from](#from), and returns `null` when the value is not a BSUID. Use it to validate input, or in a
field that holds either a phone number or a BSUID.

```php
Bsuid::tryFrom(value: 'ZZ.13491208655302741918'); # null
Bsuid::tryFrom(value: '+5544999999999');          # null
```

### Reading

#### country

Returns the country of the user, a `Country` of [tiny-blocks/country](https://github.com/tiny-blocks/country). It is
known even when the phone number is hidden.

```php
Bsuid::from(value: 'BR.13491208655302741918')->country()->alpha2()->value; # BR
```

#### isParent

Tells whether the value is a parent BSUID, shared by every business portfolio enrolled in the same parent account. Any
other belongs to a single portfolio.

```php
Bsuid::from(value: 'US.13491208655302741918')->isParent();     # false
Bsuid::from(value: 'US.ENT.11815799212886844830')->isParent(); # true
```

### Comparing

#### equals

Tells whether two BSUIDs have the same text. The comparison is case-sensitive.

```php
$bsuid = Bsuid::from(value: 'US.13491208655302741918');
$bsuid->equals(other: Bsuid::from(value: 'US.13491208655302741918'));     # true
$bsuid->equals(other: Bsuid::from(value: 'US.ENT.13491208655302741918')); # false
```

#### hashCode

Returns the same text for equal BSUIDs. Use it as an array key. Do not store it, since it is only guaranteed to be the
same within one process.

```php
$bsuid = Bsuid::from(value: 'US.13491208655302741918');
$bsuid->hashCode() === Bsuid::from(value: 'US.13491208655302741918')->hashCode(); # true
```

### Converting

#### toString

Returns the entire text, the one to store and to send to the Meta API.

```php
Bsuid::from(value: 'US.13491208655302741918')->toString(); # US.13491208655302741918
```

#### toJson

Returns the text between quotes, as `json_encode` writes it.

```php
Bsuid::from(value: 'US.13491208655302741918')->toJson(); # "US.13491208655302741918"
```

#### JSON

`json_encode` writes a BSUID as its text. [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper) writes the same
text and reads it back through [from](#from).

```php
<?php

declare(strict_types=1);

use TinyBlocks\Bsuid\Bsuid;
use TinyBlocks\Mapper\Mapper;

final readonly class Message
{
    public function __construct(public Bsuid $sender)
    {
    }
}

$message = new Message(sender: Bsuid::from(value: 'US.13491208655302741918'));

json_encode($message); # {"sender":"US.13491208655302741918"}

$stored = Mapper::create()->toObject(type: Message::class, source: '{"sender":"US.13491208655302741918"}');

$stored->sender->equals(other: $message->sender); # true
```

## FAQ

### 01. Does a BSUID identify a person forever?

No. Meta regenerates it when the user changes phone number, and reports the change in a system message webhook that
carries the new value and, when available, the previous one. It is also unique per pair of user and business portfolio,
so the same person has a different BSUID in each portfolio.

### 02. Why is there no method for the part after the country?

Because it means nothing on its own. Meta refuses a request when the country, the period, or any character is omitted or
changed.

### 03. What happens if Meta adds a new format?

It is refused with `InvalidBsuid`. Only documented formats are accepted, so another value never passes by accident.

## License

**Bsuid** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
