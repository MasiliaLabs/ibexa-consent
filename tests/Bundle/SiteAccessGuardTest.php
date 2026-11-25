<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Bundle;

use Ibexa\Core\MVC\Symfony\SiteAccess;
use Masilia\Bundle\IbexaConsent\Controller\Argument\MapSite;
use Masilia\Bundle\IbexaConsent\Controller\Argument\SiteValueResolver;
use Masilia\Bundle\IbexaConsent\EventListener\SiteNotAllowedListener;
use Masilia\Contracts\IbexaConsent\SiteNotAllowed;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteAccessDefinition;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaConsent\Access\SitePermissions;
use Masilia\IbexaConsent\Access\SiteScope;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class SiteAccessGuardTest extends TestCase
{
    private function resolver(): SiteValueResolver
    {
        $site = static fn (string $id, string $admin): Site => new Site($id, $id, SiteStatus::Active, 2, 'standard', [], adminSiteaccesses: [new SiteAccessDefinition($admin, ['eng-GB'], $admin . '.test')]);
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('list')->willReturn([$site('mattcch_group', 'admin_mattcch'), $site('fossil_exit_group', 'admin_fossil_exit')]);

        $allowAll = new class implements SitePermissions {
            public function can(string $function, Site $site): bool
            {
                return true;
            }
        };

        return new SiteValueResolver(new SiteScope($registry, $allowAll));
    }

    private function request(string $site, string $admin): Request
    {
        $request = new Request();
        $request->attributes->set('site', $site);
        $request->attributes->set('siteaccess', new SiteAccess($admin));

        return $request;
    }

    private function argument(): ArgumentMetadata
    {
        return new ArgumentMetadata('site', Site::class, false, false, null, false, [new MapSite()]);
    }

    public function testTheSiteOfTheAdminIsGivenToTheController(): void
    {
        $resolved = $this->resolver()->resolve($this->request('mattcch_group', 'admin_mattcch'), $this->argument());

        self::assertSame('mattcch_group', [...$resolved][0]->identifier);
    }

    public function testAnotherSiteIsRefused(): void
    {
        $this->expectException(SiteNotAllowed::class);

        [...$this->resolver()->resolve($this->request('fossil_exit_group', 'admin_mattcch'), $this->argument())];
    }

    public function testAnArgumentWithoutTheAttributeIsLeftAlone(): void
    {
        $plain = new ArgumentMetadata('site', Site::class, false, false, null);

        self::assertSame([], $this->resolver()->resolve($this->request('mattcch_group', 'admin_mattcch'), $plain));
    }

    public function testTheRefusalBecomesAJson403(): void
    {
        $event = new ExceptionEvent($this->createStub(HttpKernelInterface::class), new Request(), HttpKernelInterface::MAIN_REQUEST, new \RuntimeException('wrapped', 0, SiteNotAllowed::for('x', 'admin_mattcch')));

        (new SiteNotAllowedListener())->onException($event);

        $response = $event->getResponse();
        self::assertNotNull($response);
        self::assertSame(403, $response->getStatusCode());
        self::assertSame('forbidden_site', json_decode((string) $response->getContent(), true)['error']['code']);
    }

    public function testOtherErrorsAreNotTouched(): void
    {
        $event = new ExceptionEvent($this->createStub(HttpKernelInterface::class), new Request(), HttpKernelInterface::MAIN_REQUEST, new \RuntimeException('boom'));

        (new SiteNotAllowedListener())->onException($event);

        self::assertNull($event->getResponse());
    }
}
