<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Bundle;

use Masilia\Bundle\IbexaConsent\Consent\PreviewAssets;
use Masilia\Bundle\IbexaConsent\Controller\ConsentController;
use Masilia\Bundle\IbexaConsent\Security\ConsentAccess;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\IbexaConsent\Access\SitePermissions;
use Masilia\IbexaConsent\Access\SiteScope;
use Masilia\IbexaConsent\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Asset\Package;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Asset\VersionStrategy\EmptyVersionStrategy;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\WebpackEncoreBundle\Asset\EntrypointLookup;
use Symfony\WebpackEncoreBundle\Asset\EntrypointLookupCollection;
use Symfony\WebpackEncoreBundle\Asset\TagRenderer;
use Twig\Environment;

/** The two pages of the cookies in the admin: the list, and the editor of one site. */
final class ConsentControllerTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $rendered = [];

    private function controller(bool $mayView = true): ConsentController
    {
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('find')->willReturnCallback(static fn (string $id): ?Site => $id === 'mattcch_group' ? Fixtures::mattcch() : null);
        $registry->method('list')->willReturn([Fixtures::mattcch()]);
        $role = new readonly class($mayView) implements SitePermissions {
            public function __construct(private bool $view)
            {
            }

            public function can(string $function, Site $site): bool
            {
                return $this->view;
            }
        };
        $lookups = new EntrypointLookupCollection(new ServiceLocator(['consent' => fn (): EntrypointLookup => new EntrypointLookup('/nope/entrypoints.json')]));
        $assets = new PreviewAssets(new TagRenderer($lookups, new Packages(new Package(new EmptyVersionStrategy()))));

        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturnCallback(function (string $view, array $parameters = []): string {
            $this->rendered = ['template' => $view] + $parameters;

            return 'page';
        });
        $access = new ConsentAccess($this->createStub(AuthorizationCheckerInterface::class));
        $controller = new ConsentController($assets, new SiteScope($registry, $role), $registry, $access);
        $controller->setContainer(new ServiceLocator(['twig' => static fn (): Environment => $twig]));

        return $controller;
    }

    public function testTheListIsTheEntryOfTheMenuAndDoesNotNameASite(): void
    {
        $this->controller()->page();

        self::assertSame('@ibexadesign/consent/page.html.twig', $this->rendered['template']);
        self::assertSame('list', $this->rendered['view']);
        self::assertNull($this->rendered['site']);
        self::assertSame('', $this->rendered['previewHead'], 'the list draws no preview');
    }

    public function testTheEditorOfASiteTheRoleMaySeeOpens(): void
    {
        $this->controller()->edit('mattcch_group');

        self::assertSame('edit', $this->rendered['view']);
        self::assertSame('mattcch_group', $this->rendered['site']->identifier);
    }

    public function testASiteThatDoesNotExistIsA404(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->controller()->edit('nope');
    }

    public function testASiteTheRoleDoesNotAllowIsA403(): void
    {
        $this->expectException(AccessDeniedException::class);

        $this->controller(mayView: false)->edit('mattcch_group');
    }
}
