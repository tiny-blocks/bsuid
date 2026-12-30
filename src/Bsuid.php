<?php

declare(strict_types=1);

namespace TinyBlocks\Bsuid;

use JsonSerializable;
use SensitiveParameter;
use TinyBlocks\Bsuid\Exceptions\InvalidBsuid;
use TinyBlocks\Bsuid\Internal\JsonBehavior;
use TinyBlocks\Bsuid\Internal\Scope;
use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\Country;
use TinyBlocks\Mapper\ScalarCodec;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

/**
 * Business-scoped user ID (BSUID), the identifier Meta assigns to a WhatsApp user within a business.
 *
 * <p>It is written as the ISO 3166-1 alpha-2 code of the user country, a period, and up to 128 alphanumeric
 * characters (e.g. <code>US.13491208655302741918</code>). A parent BSUID carries <code>ENT</code> between the
 * country and the identifier (e.g. <code>US.ENT.11815799212886844830</code>).</p>
 *
 * @see https://developers.facebook.com/documentation/business-messaging/whatsapp/business-scoped-user-ids/
 */
#[ScalarCodec(decode: 'from', encode: 'toString')]
final readonly class Bsuid implements ValueObject, JsonSerializable
{
    use JsonBehavior;
    use ValueObjectBehavior;

    private const string PATTERN = '/^(?<country>[A-Z]{2})\.(?:(?<scope>ENT)\.)?[A-Za-z0-9]{1,128}\z/';

    private function __construct(
        private Scope $scope,
        #[SensitiveParameter] private string $value,
        private Country $country
    ) {
    }

    /**
     * Creates a Bsuid from its string value, ignoring surrounding whitespace.
     *
     * @param string $value The BSUID as delivered by Meta (e.g. 'US.13491208655302741918').
     * @return Bsuid The created Bsuid.
     * @throws InvalidBsuid If the value is malformed, or its country code is not one of ISO 3166-1, which has none for
     *                      Kosovo (<code>XK</code>).
     */
    public static function from(#[SensitiveParameter] string $value): Bsuid
    {
        return (Bsuid::tryFrom(value: $value) ?? throw new InvalidBsuid());
    }

    /**
     * Creates a Bsuid from its string value, or null when the value is not a BSUID.
     *
     * @param string $value The BSUID as delivered by Meta (e.g. 'US.13491208655302741918').
     * @return Bsuid|null The created Bsuid, or null when the value is not a BSUID.
     */
    public static function tryFrom(#[SensitiveParameter] string $value): ?Bsuid
    {
        $identifier = trim($value);

        if (preg_match(self::PATTERN, $identifier, $segments) !== 1) {
            return null;
        }

        $country = Alpha2Code::tryFrom($segments['country']);

        return is_null($country) ? null : new Bsuid(
            scope: Scope::from(($segments['scope'] ?? '')),
            value: $identifier,
            country: Country::from(code: $country)
        );
    }

    /**
     * Returns the Bsuid as JSON, the form <code>json_encode</code> and the mapper write.
     *
     * @return string The entire text, quotes included.
     */
    public function toJson(): string
    {
        $template = '"%s"';

        return sprintf($template, $this->value);
    }

    /**
     * Returns the country of the user.
     *
     * @return Country The country the BSUID is prefixed with.
     */
    public function country(): Country
    {
        return $this->country;
    }

    /**
     * Tells whether this is a parent BSUID, shared by every business portfolio enrolled in the same account.
     *
     * @return bool True for a parent BSUID, false for a BSUID scoped to a single business portfolio.
     */
    public function isParent(): bool
    {
        return $this->scope->isParentAccount();
    }

    /**
     * Returns the Bsuid as the entire string value, the only form the Meta API accepts.
     *
     * @return string The country code, the period, and every character after it.
     */
    public function toString(): string
    {
        return $this->value;
    }
}
