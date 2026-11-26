<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Bundle;

use Masilia\IbexaConsent\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Component\Translation\IdentityTranslator;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

/**
 * The actions of a site's policy are drawn by the app in items the page leaves in the context menu of the admin, which sits under
 * `.ibexa-content-menu-wrapper` in the layout: the ids of those items are what the app looks for (ContextActions.tsx).
 */
final class ConsentPageTemplateTest extends TestCase
{
    /** The slots the app draws in, as ContextActions.tsx names them */
    private const SLOT_IDS = ['masilia-consent-context-preview', 'masilia-consent-context-export', 'masilia-consent-context-import', 'masilia-consent-context-discard', 'masilia-consent-context-save', 'masilia-consent-context-publish'];

    private function page(string $view): string
    {
        $layout = <<<'TWIG'
            {% block breadcrumbs %}{% endblock %}
            <div class="ibexa-content-menu-wrapper">{% block context_menu %}{% endblock %}</div>
            {% block header %}{% endblock %}{% block content %}{% endblock %}
            {% block stylesheets %}{% endblock %}{% block javascripts %}{% endblock %}{% block title %}{% endblock %}{% block body_class %}{% endblock %}
            TWIG;
        $stubs = new ArrayLoader([
            '@ibexadesign/ui/layout.html.twig' => $layout,
            '@ibexadesign/ui/breadcrumbs.html.twig' => '',
            '@ibexadesign/ui/page_title.html.twig' => '',
            // the component of the admin: the list of the items, then its own "more" item
            '@ibexadesign/ui/component/context_menu/context_menu.html.twig' => '<ul class="ibexa-context-menu">{{ menu_items }}<li class="ibexa-context-menu__item--more"></li></ul>',
        ]);
        $twig = new Environment(new ChainLoader([$stubs, new FilesystemLoader(dirname(__DIR__, 2) . '/src/bundle/Resources/views/themes/admin')]));
        $twig->addExtension(new TranslationExtension(new IdentityTranslator()));
        foreach (['path', 'encore_entry_link_tags', 'encore_entry_script_tags'] as $function) {
            $twig->addFunction(new TwigFunction($function, static fn (): string => ''));
        }

        return $twig->render('consent/page.html.twig', ['view' => $view, 'site' => $view === 'edit' ? Fixtures::mattcch() : null, 'previewHead' => '']);
    }

    public function testTheEditorPutsItsActionsInTheContextMenuOfTheAdmin(): void
    {
        $html = $this->page('edit');

        self::assertMatchesRegularExpression('#<div class="ibexa-content-menu-wrapper">\s*<ul class="ibexa-context-menu">#', $html, 'the items are in the context menu, under the wrapper of the layout');
        foreach (self::SLOT_IDS as $id) {
            self::assertMatchesRegularExpression(
                sprintf('#<li id="%s" class="[^"]*\bibexa-context-menu__item\b[^"]*\bibexa-adaptive-items__item\b[^"]*\bibexa-adaptive-items__item--force-show\b[^"]*"></li>#', $id),
                $html,
                sprintf('the item "%s" is an item of the context menu that the admin never moves to its "more" menu', $id),
            );
        }
        self::assertSame(self::SLOT_IDS, $this->idsInOrder($html), 'preview, export, import, discard, save, publish: the order of the buttons');
    }

    public function testTheListHasNoActionsOfAPolicy(): void
    {
        $html = $this->page('list');

        self::assertStringNotContainsString('ibexa-context-menu', $html);
        self::assertStringNotContainsString('masilia-consent-context-', $html);
    }

    /** @return list<string> */
    private function idsInOrder(string $html): array
    {
        preg_match_all('#<li id="(masilia-consent-context-[a-z]+)"#', $html, $matches);

        return $matches[1];
    }
}
