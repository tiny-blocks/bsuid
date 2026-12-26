# Bsuid

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/bsuid/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Creating from string](#creating-from-string)
    + [Reading the country and the kind](#reading-the-country-and-the-kind)
    + [Comparing](#comparing)
    + [JSON](#json)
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

## Installation

```bash
composer require tiny-blocks/bsuid
```

## How to use

### Creating from string

`from()` ignores surrounding whitespace and raises `InvalidBsuid`, of `TinyBlocks\Bsuid\Exceptions`, when the value is
malformed or its country does not exist. `tryFrom()` returns `null` instead, which suits a field that holds either a
phone number or a BSUID.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Bsuid\Bsuid;

Bsuid::from(value: ' US.13491208655302741918 ')->toString(); # US.13491208655302741918

Bsuid::tryFrom(value: 'ZZ.13491208655302741918'); # null
Bsuid::tryFrom(value: '+5544999999999');          # null
```

Send the entire value of `toString()` to the Meta API. A request fails when the country, the period, or any character is
omitted or changed.

A BSUID identifies a person, so the rejected value is absent from the exception message and from the frames of this
library in the stack trace. The frames of the calling code may still show it.

### Reading the country and the kind

`country()` returns a `Country` of [tiny-blocks/country](https://github.com/tiny-blocks/country). `isParent()` tells a
parent BSUID, shared by every business portfolio enrolled in the same parent account, from one that belongs to a single
portfolio.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Bsuid\Bsuid;

$bsuid = Bsuid::from(value: 'BR.13491208655302741918');

$bsuid->country()->name();          # Brazil
$bsuid->country()->alpha2()->value; # BR
$bsuid->isParent();                 # false

Bsuid::from(value: 'US.ENT.11815799212886844830')->isParent(); # true
```

### Comparing

Two BSUIDs are equal when their entire values are equal. The comparison is case-sensitive. Equal BSUIDs have the same
`hashCode()`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Bsuid\Bsuid;

$bsuid = Bsuid::from(value: 'US.13491208655302741918');

$bsuid->equals(other: Bsuid::from(value: 'US.13491208655302741918'));     # true
$bsuid->equals(other: Bsuid::from(value: 'US.ENT.13491208655302741918')); # false
```

### JSON

`json_encode()` writes a BSUID as its entire value. [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper) writes
the same text and reads it back through `from()`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Bsuid\Bsuid;

json_encode(['sender' => Bsuid::from(value: 'US.13491208655302741918')]); # {"sender":"US.13491208655302741918"}
```

## FAQ

### 01. Does a BSUID identify a person forever?

No. Meta regenerates it when the user changes phone number, and reports the change in a system message webhook that
carries the new value and, when available, the previous one. It is also unique per pair of user and business portfolio,
so the same person has a different BSUID in each portfolio.

## License

**Bsuid** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
