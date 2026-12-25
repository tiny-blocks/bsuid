# Bsuid

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/bsuid/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Creating from string](#creating-from-string)
    + [Safe creation](#safe-creation)
    + [Country](#country)
    + [Parent BSUID](#parent-bsuid)
    + [Comparing](#comparing)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

Models the WhatsApp business-scoped user ID (BSUID) as an immutable value object. A BSUID is the identifier Meta assigns
to a WhatsApp user within a business. It comes in every incoming message webhook, so the user can still be identified
and answered when the phone number is hidden behind a username.

Both formats in the
[Meta documentation](https://developers.facebook.com/documentation/business-messaging/whatsapp/business-scoped-user-ids/)
are supported:

| Kind         | Format                                                           | Example                       |
|--------------|------------------------------------------------------------------|-------------------------------|
| BSUID        | Country, period, 1 to 128 alphanumeric characters                | `US.13491208655302741918`     |
| Parent BSUID | Country, period, `ENT`, period, 1 to 128 alphanumeric characters | `US.ENT.11815799212886844830` |

The country is an ISO 3166-1 alpha-2 code, resolved by [tiny-blocks/country](https://github.com/tiny-blocks/country).
Equality and hashing come from [tiny-blocks/value-object](https://github.com/tiny-blocks/value-object).

## Installation

```bash
composer require tiny-blocks/bsuid
```

## How to use

### Creating from string

`from` ignores surrounding whitespace and throws `InvalidBsuid` when the value is malformed or its country is not in
ISO 3166-1.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Bsuid\Bsuid;

$bsuid = Bsuid::from(value: ' US.13491208655302741918 ');

$bsuid->toString(); # US.13491208655302741918
```

### Safe creation

`tryFrom` returns `null` instead of throwing, which suits input validation and fields that hold either a phone number or
a BSUID.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Bsuid\Bsuid;

Bsuid::tryFrom(value: 'US.13491208655302741918')?->toString(); # US.13491208655302741918
Bsuid::tryFrom(value: 'ZZ.13491208655302741918');              # null
Bsuid::tryFrom(value: '+5544999999999');                       # null
```

### Country

`country` returns the `Country` of the user, which is still known when the phone number is hidden.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Bsuid\Bsuid;

$country = Bsuid::from(value: 'BR.13491208655302741918')->country();

$country->name();          # Brazil
$country->alpha2()->value; # BR
```

### Parent BSUID

A regular BSUID belongs to a single business portfolio. A parent BSUID is shared by every portfolio enrolled in the same
parent account.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Bsuid\Bsuid;

Bsuid::from(value: 'US.13491208655302741918')->isParent();     # false
Bsuid::from(value: 'US.ENT.11815799212886844830')->isParent(); # true
```

### Comparing

Two BSUIDs are equal when their entire values are equal. The comparison is case-sensitive.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Bsuid\Bsuid;

$bsuid = Bsuid::from(value: 'US.13491208655302741918');

$bsuid->equals(other: Bsuid::from(value: 'US.13491208655302741918'));     # true
$bsuid->equals(other: Bsuid::from(value: 'US.ENT.13491208655302741918')); # false
```

## FAQ

### 01. Does a BSUID identify a person forever?

No. Meta regenerates it when the user changes phone number, and reports the change in a system message webhook that
carries the new value and, when available, the previous one. It is also unique per pair of user and business portfolio,
so the same person has a different BSUID in each portfolio.

### 02. Why is there no accessor for the part after the country?

Because it means nothing on its own. Meta requires the entire value in API requests, and a request fails when the
country code, the period, or any character is omitted or changed.

### 03. Why does the exception not show the rejected value?

A BSUID identifies a person, and exceptions usually end up in logs. The message is fixed, and every parameter that
receives the value is marked with `#[SensitiveParameter]`, so the value is also absent from the stack trace of the
library. The frames of the calling code are outside its control.

### 04. What happens if Meta adds a new format?

An unknown format is rejected with `InvalidBsuid` until a release of this library supports it. Only documented formats
are accepted, so a value never passes by accident.

## License

Bsuid is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
