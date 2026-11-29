<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Bundle;

use Ibexa\Contracts\Core\Repository\Values\User\UserReference;
use Ibexa\Core\Base\Exceptions\InvalidArgumentException;
use Ibexa\Core\Base\Exceptions\InvalidArgumentType;
use Masilia\Bundle\IbexaConsent\Security\Limitation\SiteLimitation;
use Masilia\Bundle\IbexaConsent\Security\Limitation\SiteLimitationType;
use Masilia\Contracts\IbexaConsent\SiteResource;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSites\SiteStatus;
use PHPUnit\Framework\TestCase;
use stdClass;

final class SiteLimitationTest extends TestCase
{
    private function type(): SiteLimitationType
    {
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('list')->willReturn([
            new Site('mattcch_group', 'Mattcch', SiteStatus::Active, 2, 'standard', []),
            new Site('fossil_exit_group', 'Fuelexit', SiteStatus::Active, 3, 'standard', []),
        ]);

        return new SiteLimitationType($registry);
    }

    public function testTheLimitationValueIsBuiltFromTheStoredIdentifiers(): void
    {
        $value = $this->type()->buildValue(['mattcch_group']);

        self::assertInstanceOf(SiteLimitation::class, $value);
        self::assertSame('Site', $value->getIdentifier());
        self::assertSame(['mattcch_group'], $value->limitationValues);
    }

    public function testASiteInTheLimitationIsAllowedAndAnotherIsNot(): void
    {
        $type = $this->type();
        $limitation = $type->buildValue(['mattcch_group']);
        $user = $this->createStub(UserReference::class);

        self::assertTrue($type->evaluate($limitation, $user, new SiteResource('mattcch_group')));
        self::assertFalse($type->evaluate($limitation, $user, new SiteResource('fossil_exit_group')));
    }

    public function testAnObjectThatIsNotASiteIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->type()->evaluate($this->type()->buildValue(['mattcch_group']), $this->createStub(UserReference::class), new stdClass());
    }

    public function testAnUnknownSiteIsAValidationError(): void
    {
        $errors = $this->type()->validate($this->type()->buildValue(['mattcch_group', 'nope']));

        self::assertCount(1, $errors);
    }

    public function testOnlyStringsAreAccepted(): void
    {
        $this->expectException(InvalidArgumentType::class);

        $this->type()->acceptValue(new SiteLimitation(['limitationValues' => [12]]));
    }
}
