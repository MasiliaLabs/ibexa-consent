<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\EventListener;

use Ibexa\AdminUi\Menu\Event\ConfigureMenuEvent;
use Knp\Menu\ItemInterface;
use Knp\Menu\Util\MenuManipulator;
use Masilia\Bundle\IbexaConsent\Security\ConsentAccess;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * "Cookies" under the Admin group of the Ibexa sidebar, for those who may see the consent policies, or change them.
 *
 * Ibexa removes the whole Admin group from the menu of a user who lacks the policy setup/administrate (MenuPermissionsListener, priority
 * -250), and an editor of one site does not have it: for him the entry is a first-level item of the sidebar instead, added once that rule
 * has run, so that it never depends on which one ran first.
 *
 * @internal
 */
final readonly class MainMenuBuilderListener implements EventSubscriberInterface
{
    public function __construct(private ConsentAccess $access)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [ConfigureMenuEvent::MAIN_MENU => [['onMainMenuBuild'], ['onMainMenuWithoutAdmin', -300]]];
    }

    public function onMainMenuBuild(ConfigureMenuEvent $event): void
    {
        $admin = $event->getMenu()->getChild('main__admin');
        if (!$admin instanceof ItemInterface || !$this->access->mayEnter()) {
            return;
        }

        $admin->addChild('main__admin__masilia_consent', ['route' => 'masilia.ibexa_consent.page'])
            ->setLabel('menu.consent')
            ->setExtra('translation_domain', 'masilia_ibexa_consent')
            ->setExtra('icon', 'file-text')
            ->setExtra('orderNumber', 156);
    }

    /** The Admin group is gone for this user: the entry stands on its own, right after "Content". */
    public function onMainMenuWithoutAdmin(ConfigureMenuEvent $event): void
    {
        $menu = $event->getMenu();
        if ($menu->getChild('main__admin') instanceof ItemInterface || !$this->access->mayEnter()) {
            return;
        }

        $item = $menu->addChild('main__masilia_consent', [
            'route' => 'masilia.ibexa_consent.page',
            'attributes' => ['data-tooltip-placement' => 'right', 'data-tooltip-extra-class' => 'ibexa-tooltip--navigation'],
        ])
            ->setLabel('menu.consent')
            ->setExtra('translation_domain', 'masilia_ibexa_consent')
            ->setExtra('icon', 'file-text')
            ->setExtra('orderNumber', 100);

        $position = array_search('main__content', array_keys($menu->getChildren()), true);
        if ($position !== false) {
            (new MenuManipulator())->moveToPosition($item, $position + 1);
        }
    }
}
