<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Bsuid\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Bsuid\Bsuid;
use TinyBlocks\Bsuid\Exceptions\InvalidBsuid;
use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Mapper\Mapper;

final class BsuidTest extends TestCase
{
    protected function tearDown(): void
    {
        ini_restore('zend.exception_ignore_args');
        ini_restore('zend.exception_string_param_max_len');
    }

    #[DataProvider('validValuesDataProvider')]
    public function testFromWhenValueIsValidThenItIsPreserved(string $value): void
    {
        /** @Given a value in one of the formats documented by Meta */

        /** @When creating a Bsuid from it */
        $bsuid = Bsuid::from(value: $value);

        /** @Then the entire value is preserved */
        self::assertSame($value, $bsuid->toString());
    }

    #[DataProvider('invalidValuesDataProvider')]
    public function testFromWhenValueIsInvalidThenInvalidBsuid(string $value): void
    {
        /** @Given a value that is not a BSUID */

        /** @Then an exception indicating an invalid BSUID should be thrown */
        $this->expectException(InvalidBsuid::class);

        /** @And its message does not carry the rejected value */
        $this->expectExceptionMessageMatches('/^The value is not a valid business-scoped user ID\.$/');

        /** @When creating a Bsuid from it */
        Bsuid::from(value: $value);
    }

    #[DataProvider('validValuesDataProvider')]
    public function testToJsonThenGivesTheTextJsonEncodeWrites(string $value): void
    {
        /** @Given a BSUID */
        $bsuid = Bsuid::from(value: $value);

        /** @When converting it to JSON */
        $json = $bsuid->toJson();

        /** @Then it is its text between quotes */
        $template = '"%s"';
        self::assertSame(sprintf($template, $value), $json);

        /** @And json_encode writes the same */
        self::assertSame(json_encode($bsuid), $json);
    }

    #[DataProvider('invalidValuesDataProvider')]
    public function testTryFromWhenValueIsInvalidThenReturnsNull(string $value): void
    {
        /** @Given a value that is not a BSUID */

        /** @When trying to create a Bsuid from it */
        $bsuid = Bsuid::tryFrom(value: $value);

        /** @Then nothing is created */
        self::assertNull($bsuid);
    }

    #[DataProvider('validValuesDataProvider')]
    public function testTryFromWhenValueIsValidThenItIsPreserved(string $value): void
    {
        /** @Given a value in one of the formats documented by Meta */

        /** @When trying to create a Bsuid from it */
        $bsuid = Bsuid::tryFrom(value: $value);

        /** @Then the entire value is preserved */
        self::assertSame($value, $bsuid?->toString());
    }

    #[DataProvider('differentValuesDataProvider')]
    public function testEqualsWhenValuesDifferThenTheyAreNotEqual(string $value): void
    {
        /** @Given a BSUID */
        $bsuid = Bsuid::from(value: 'US.13491208655302741918');

        /** @And another BSUID with a different value */
        $other = Bsuid::from(value: $value);

        /** @When comparing them */
        $isEqual = $bsuid->equals(other: $other);

        /** @Then they are not equal */
        self::assertFalse($isEqual);
    }

    public function testEqualsWhenValuesAreTheSameThenTheyAreEqual(): void
    {
        /** @Given a BSUID */
        $bsuid = Bsuid::from(value: 'US.13491208655302741918');

        /** @And the same BSUID received with surrounding whitespace */
        $received = Bsuid::from(value: ' US.13491208655302741918 ');

        /** @When comparing them */
        $isEqual = $bsuid->equals(other: $received);

        /** @Then they are equal */
        self::assertTrue($isEqual);

        /** @And they share the same hash */
        self::assertSame($bsuid->hashCode(), $received->hashCode());
    }

    public function testFromWhenValueIsInvalidThenTraceOmitsTheValue(): void
    {
        /** @Given stack traces that carry the arguments of every call */
        ini_set('zend.exception_ignore_args', '0');

        /** @And that show each argument in full */
        ini_set('zend.exception_string_param_max_len', '64');

        try {
            /** @When creating a Bsuid from an invalid value */
            Bsuid::from(value: 'ZZ.13491208655302741918');
        } catch (InvalidBsuid $exception) {
            /** @Then neither the message nor the stack trace carries the value */
            self::assertStringNotContainsString('13491208655302741918', (string)$exception);
        }
    }

    #[DataProvider('countriesDataProvider')]
    public function testCountryWhenPrefixIsAnIsoCodeThenResolvesTheCountry(string $value, Alpha2Code $expected): void
    {
        /** @Given a BSUID prefixed with an ISO 3166-1 alpha-2 code */
        $bsuid = Bsuid::from(value: $value);

        /** @When reading its country */
        $country = $bsuid->country();

        /** @Then it is the country of the prefix */
        self::assertSame($expected, $country->alpha2());
    }

    #[DataProvider('scopesDataProvider')]
    public function testIsParentWhenScopeIsGivenThenTellsParentFromRegular(string $value, bool $expected): void
    {
        /** @Given a BSUID with a known scope */
        $bsuid = Bsuid::from(value: $value);

        /** @When asking whether it is a parent BSUID */
        $isParent = $bsuid->isParent();

        /** @Then only the value carrying the ENT segment is a parent */
        self::assertSame($expected, $isParent);
    }

    #[DataProvider('surroundedValuesDataProvider')]
    public function testFromWhenValueIsSurroundedByWhitespaceThenItIsTrimmed(string $value): void
    {
        /** @Given a BSUID surrounded by whitespace */

        /** @When creating a Bsuid from it */
        $bsuid = Bsuid::from(value: $value);

        /** @Then the surrounding whitespace is gone */
        self::assertSame('US.13491208655302741918', $bsuid->toString());
    }

    public function testToObjectWhenMapperReadsAnInvalidTextThenInvalidBsuid(): void
    {
        /** @Given the row of a message whose sender is not a BSUID */
        $row = ['text' => 'Hello', 'sender' => 'US'];

        /** @Then an exception indicating an invalid BSUID should be thrown */
        $this->expectException(InvalidBsuid::class);

        /** @When the mapper reads the row */
        Mapper::create()->toObject(type: Message::class, source: $row);
    }

    #[DataProvider('validValuesDataProvider')]
    public function testJsonEncodeWhenBsuidIsGivenThenItIsTheTextTheMapperWrites(string $value): void
    {
        /** @Given a message sent by a user */
        $message = new Message(text: 'Hello', sender: Bsuid::from(value: $value));

        /** @And the JSON its receiver expects */
        $template = '{"text":"Hello","sender":"%s"}';

        /** @When encoding it as JSON */
        $json = json_encode($message);

        /** @Then the user is the entire value */
        self::assertSame(sprintf($template, $value), $json);

        /** @And the mapper writes the same */
        self::assertSame($json, Mapper::create()->toJson(source: $message));
    }

    #[DataProvider('validValuesDataProvider')]
    public function testToObjectWhenMapperReadsTheTextItWritesThenTheBsuidIsTheSame(string $value): void
    {
        /** @Given a message sent by a user */
        $message = new Message(text: 'Hello', sender: Bsuid::from(value: $value));

        /** @When the mapper reads the message it wrote */
        $read = Mapper::create()->toObject(
            type: Message::class,
            source: Mapper::create()->toJson(source: $message)
        );

        /** @Then the user is the same */
        self::assertTrue($message->sender->equals(other: $read->sender));
    }

    public static function scopesDataProvider(): array
    {
        return [
            'Parent BSUID'                    => ['value' => 'US.ENT.11815799212886844830', 'expected' => true],
            'Regular BSUID'                   => ['value' => 'US.13491208655302741918', 'expected' => false],
            'Regular BSUID, ENT as the id'    => ['value' => 'US.ENT', 'expected' => false],
            'Regular BSUID, ENT opens the id' => ['value' => 'US.ENT118157992128', 'expected' => false]
        ];
    }

    public static function countriesDataProvider(): array
    {
        return [
            'Brazil'               => ['value' => 'BR.13491208655302741918', 'expected' => Alpha2Code::BRAZIL],
            'Hong Kong'            => ['value' => 'HK.13491208655302741918', 'expected' => Alpha2Code::HONG_KONG],
            'Brazil, parent BSUID' => ['value' => 'BR.ENT.11815799212886844830', 'expected' => Alpha2Code::BRAZIL]
        ];
    }

    public static function validValuesDataProvider(): array
    {
        $regularTemplate = 'BR.%s';
        $parentTemplate = 'BR.ENT.%s';

        return [
            'Regular BSUID'                         => ['value' => 'US.13491208655302741918'],
            'Parent BSUID'                          => ['value' => 'US.ENT.11815799212886844830'],
            'Identifier with letters in both cases' => ['value' => 'BR.aZ09bY18'],
            'Regular BSUID of minimum length'       => ['value' => 'BR.1'],
            'Regular BSUID of maximum length'       => ['value' => sprintf($regularTemplate, str_repeat('9', 128))],
            'Parent BSUID of minimum length'        => ['value' => 'BR.ENT.1'],
            'Parent BSUID of maximum length'        => ['value' => sprintf($parentTemplate, str_repeat('9', 128))]
        ];
    }

    public static function invalidValuesDataProvider(): array
    {
        $regularTemplate = 'US.%s';
        $parentTemplate = 'US.ENT.%s';

        return [
            'Empty'                               => ['value' => ''],
            'Only whitespace'                     => ['value' => " \t\n"],
            'Phone number in the E.164 format'    => ['value' => '+5544999999999'],
            'No country code'                     => ['value' => '13491208655302741918'],
            'No period'                           => ['value' => 'US13491208655302741918'],
            'No identifier'                       => ['value' => 'US.'],
            'No identifier after the ENT segment' => ['value' => 'US.ENT.'],
            'Identifier longer than the maximum'  => ['value' => sprintf($regularTemplate, str_repeat('9', 129))],
            'Parent longer than the maximum'      => ['value' => sprintf($parentTemplate, str_repeat('9', 129))],
            'ENT segment before the country'      => ['value' => 'ENT.US.11815799212886844830'],
            'ENT segment in lowercase'            => ['value' => 'US.ent.11815799212886844830'],
            'Unknown segment'                     => ['value' => 'US.ORG.11815799212886844830'],
            'Country in lowercase'                => ['value' => 'us.13491208655302741918'],
            'Country as an alpha-3 code'          => ['value' => 'USA.13491208655302741918'],
            'Country as a numeric code'           => ['value' => '840.13491208655302741918'],
            'Country absent from ISO 3166-1'      => ['value' => 'ZZ.13491208655302741918'],
            'Parent country absent from ISO'      => ['value' => 'ZZ.ENT.11815799212886844830'],
            'Whitespace inside the identifier'    => ['value' => 'US.1349120 8655302741918'],
            'Line break inside the identifier'    => ['value' => "US.1349120\n8655302741918"],
            'Symbol inside the identifier'        => ['value' => 'US.1349120-8655302741918'],
            'Accented letter in the identifier'   => ['value' => 'US.1349120é8655302741918'],
            'Text before the BSUID'               => ['value' => 'id:US.13491208655302741918']
        ];
    }

    public static function differentValuesDataProvider(): array
    {
        return [
            'Different scope'           => ['value' => 'US.ENT.13491208655302741918'],
            'Different country'         => ['value' => 'BR.13491208655302741918'],
            'Different identifier'      => ['value' => 'US.13491208655302741919'],
            'Different identifier size' => ['value' => 'US.1349120865530274191']
        ];
    }

    public static function surroundedValuesDataProvider(): array
    {
        return [
            'Leading spaces'      => ['value' => '  US.13491208655302741918'],
            'Trailing spaces'     => ['value' => 'US.13491208655302741918  '],
            'Trailing line break' => ['value' => "US.13491208655302741918\n"],
            'Mixed on both sides' => ['value' => "\t\r\n US.13491208655302741918 \r\n\t"]
        ];
    }
}
