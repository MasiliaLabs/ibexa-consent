<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Bundle;

use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Ibexa\Core\MVC\Symfony\Security\Authorization\Attribute;
use Masilia\Bundle\IbexaConsent\EventListener\MainMenuBuilderListener;
use Masilia\Bundle\IbexaConsent\Security\ConsentAccess;
use Masilia\Bundle\IbexaConsent\Security\IbexaSitePermissions;
use Masilia\Contracts\IbexaConsent\SiteResource;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/** Who may change the cookie policy of a site may see it, and enter the pages: a role with `manage` only is not stuck on an empty menu. */
final class ManageIncludesViewTest extends TestCase
{
    /** @param array<string, list<string>> $grants function => identifiers of the sites the role reaches */
    private function permissions(array $grants): IbexaSitePermissions
    {
        $resolver = $this->createStub(PermissionResolver::class);
        $resolver->method('canUser')->willReturnCallback(
            static fn (string $module, string $function, object $object): bool => $module === 'masilia_consent'
                && $object instanceof SiteResource
                && in_array($object->identifier, $grants[$function] ?? [], true),
        );

        return new IbexaSitePermissions($resolver);
    }

    private function site(string $identifier): \Masilia\Contracts\IbexaSites\Site
    {
        return new \Masilia\Contracts\IbexaSites\Site($identifier, $identifier, \Masilia\Contracts\IbexaSites\SiteStatus::Active, 2, 'standard', []);
    }

    public function testARoleThatMayManageASiteMayAlsoSeeIt(): void
    {
        $permissions = $this->permissions(['manage' => ['mattcch_group']]);

        self::assertTrue($permissions->can('manage', $this->site('mattcch_group')));
        self::assertTrue($permissions->can('view', $this->site('mattcch_group')), 'no view of its own: manage includes it');
    }

    public function testOnlyOnTheSitesItManages(): void
    {
        $permissions = $this->permissions(['manage' => ['mattcch_group']]);

        self::assertFalse($permissions->can('view', $this->site('fossil_exit_group')));
        self::assertFalse($permissions->can('manage', $this->site('fossil_exit_group')));
    }

    public function testViewingDoesNotGiveTheRightToChange(): void
    {
        $permissions = $this->permissions(['view' => ['mattcch_group']]);

        self::assertTrue($permissions->can('view', $this->site('mattcch_group')));
        self::assertFalse($permissions->can('manage', $this->site('mattcch_group')));
    }

    public function testARoleWithNeitherSeesNothing(): void
    {
        self::assertFalse($this->permissions([])->can('view', $this->site('mattcch_group')));
    }

    /** @param list<string> $granted the functions of masilia_consent the role has, asked without a site */
    private function access(array $granted): ConsentAccess
    {
        $checker = $this->createStub(AuthorizationCheckerInterface::class);
        $checker->method('isGranted')->willReturnCallback(
            static fn (mixed $attribute): bool => $attribute instanceof Attribute && $attribute->module === 'masilia_consent' && in_array($attribute->function, $granted, true),
        );

        return new ConsentAccess($checker);
    }

    public function testThePagesOpenForViewOrManageAndForNothingElse(): void
    {
        self::assertTrue($this->access(['view'])->mayEnter());
        self::assertTrue($this->access(['manage'])->mayEnter(), 'the Mattcch editor of the report: manage only');
        self::assertTrue($this->access(['view', 'manage'])->mayEnter());
        self::assertFalse($this->access([])->mayEnter());
    }

    /** The main menu as Ibexa builds it: Content, then (for a user with setup/administrate only) the Admin group, then the bottom items. */
    private function menu(bool $withAdmin): \Knp\Menu\MenuItem
    {
        $factory = new \Knp\Menu\MenuFactory();
        $root = new \Knp\Menu\MenuItem('root', $factory);
        $root->addChild('main__content');
        if ($withAdmin) {
            $root->addChild('main__admin');
        }
        $root->addChild('main__bookmarks');
        $root->addChild('main__trash');

        return $root;
    }

    /** What Ibexa and then the listener make of the menu of a user, in the order Ibexa runs them. */
    private function build(bool $withAdmin, array $granted): \Knp\Menu\MenuItem
    {
        $menu = $this->menu($withAdmin);
        $event = new \Ibexa\AdminUi\Menu\Event\ConfigureMenuEvent(new \Knp\Menu\MenuFactory(), $menu);
        $listener = new MainMenuBuilderListener($this->access($granted));
        $listener->onMainMenuBuild($event);
        // Ibexa's MenuPermissionsListener (priority -250) takes the Admin group away from a user without setup/administrate
        if (!$withAdmin) {
            $menu->removeChild('main__admin');
        }
        $listener->onMainMenuWithoutAdmin($event);

        return $menu;
    }

    public function testInTheAdminGroupWhenTheUserHasIt(): void
    {
        foreach ([['view'], ['manage']] as $granted) {
            $menu = $this->build(true, $granted);

            self::assertNotNull($menu->getChild('main__admin')?->getChild('main__admin__masilia_consent'), implode('+', $granted));
            self::assertNull($menu->getChild('main__masilia_consent'), 'not twice');
        }
        self::assertNull($this->build(true, [])->getChild('main__admin')?->getChild('main__admin__masilia_consent'));
    }

    public function testAnEditorWithoutTheAdminGroupGetsAFirstLevelEntryRightAfterContent(): void
    {
        foreach ([['view'], ['manage'], ['view', 'manage']] as $granted) {
            $menu = $this->build(false, $granted);

            self::assertNotNull($menu->getChild('main__masilia_consent'), implode('+', $granted));
            self::assertSame(['main__content', 'main__masilia_consent', 'main__bookmarks', 'main__trash'], array_keys($menu->getChildren()));
        }
    }

    public function testNoEntryAnywhereForAUserWhoMayNotEnter(): void
    {
        foreach ([true, false] as $withAdmin) {
            $menu = $this->build($withAdmin, []);

            self::assertNull($menu->getChild('main__masilia_consent'));
            self::assertNull($menu->getChild('main__admin')?->getChild('main__admin__masilia_consent'));
        }
    }
}
