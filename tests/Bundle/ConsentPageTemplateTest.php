<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Bundle;

use DOMDocument;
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
 * The cookies page is a page of the admin kit's skeleton: it sets what the skeleton asks for (a title, breadcrumbs, an entry, a root, the
 * actions of the context menu). The skeleton itself is tested in the kit; here it is replaced by a stand-in that shows what it was given.
 */
final class ConsentPageTemplateTest extends TestCase
{
    /** @return array<string, string> what the skeleton was given, by name */
    private function given(string $view): array
    {
        $skeleton = <<<'TWIG'
            {% block kit_before_root %}{% endblock %}
            <skeleton
                title="{{ kit_title }}"
                crumbs="{% for crumb in kit_breadcrumbs %}{{ crumb.value }}{% if crumb.url is defined %}({{ crumb.url }}){% endif %}{% if not loop.last %}>{% endif %}{% endfor %}"
                entry="{{ kit_entry }}"
                body-class="{{ kit_body_class }}"
                container="{{ kit_container ? 'yes' : 'no' }}"
                actions="{{ kit_actions|join(',') }}"
                root="{{ kit_root.id }}"
                data="{% for name, value in kit_root.data %}{{ name }}={{ value }};{% endfor %}"
            ></skeleton>
            TWIG;
        $stubs = new ArrayLoader(['@ibexadesign/masilia_kit/page.html.twig' => $skeleton]);
        $views = new FilesystemLoader(dirname(__DIR__, 2).'/src/bundle/Resources/views/themes/admin');
        $twig = new Environment(new ChainLoader([$stubs, $views]), ['strict_variables' => true]);
        $twig->addExtension(new TranslationExtension(new IdentityTranslator()));
        $twig->addFunction(new TwigFunction('path', static fn (string $route): string => '/'.$route));

        $html = $twig->render('consent/page.html.twig', ['view' => $view, 'site' => $view === 'edit' ? Fixtures::mattcch() : null, 'previewHead' => '<link rel="stylesheet" href="/banner.css">']);

        $document = new DOMDocument();
        $document->loadHTML('<!doctype html><meta charset="utf-8">'.$html, LIBXML_NOERROR);
        $skeletonNode = $document->getElementsByTagName('skeleton')->item(0);
        self::assertNotNull($skeletonNode);
        $values = [];
        foreach (['title', 'crumbs', 'entry', 'body-class', 'container', 'actions', 'root', 'data'] as $name) {
            $values[$name] = $skeletonNode->getAttribute($name);
        }
        $values['html'] = $html;

        return $values;
    }

    public function testTheEditorOfASiteGivesItsTitleItsBreadcrumbsAndItsRoot(): void
    {
        $given = $this->given('edit');
        $site = Fixtures::mattcch();

        self::assertSame($site->name, $given['title']);
        self::assertSame(sprintf('ui.title(/masilia.ibexa_consent.page)>%s', $site->name), $given['crumbs'], 'Admin > Cookies > the site: the list is a link');
        self::assertSame('masilia-consent-react', $given['entry']);
        self::assertSame('masilia-consent-view', $given['body-class']);
        self::assertSame('masilia-consent-root', $given['root']);
        self::assertSame(sprintf('view=edit;api=/masilia.ibexa_consent.api.sites;list-url=/masilia.ibexa_consent.page;site=%s;', $site->identifier), $given['data']);
        self::assertSame('no', $given['container'], 'the editor has its own tabs and no container');
    }

    public function testTheListGivesTheTitleOfThePageAndNoSite(): void
    {
        $given = $this->given('list');

        self::assertSame('ui.title', $given['title']);
        self::assertSame('ui.title', $given['crumbs']);
        self::assertSame('view=list;api=/masilia.ibexa_consent.api.sites;list-url=/masilia.ibexa_consent.page;', $given['data'], 'no site, so no data-site');
        self::assertSame('yes', $given['container'], 'the list sits in the container of the admin lists');
        self::assertSame('', $given['actions'], 'the list has no action of a policy');
    }

    public function testTheStylesheetOfTheBannerIsGivenBeforeTheRoot(): void
    {
        $html = $this->given('edit')['html'];

        self::assertMatchesRegularExpression('#<template id="masilia-consent-preview-head">\s*<link rel="stylesheet" href="/banner.css">\s*</template>#', $html);
        self::assertLessThan(strpos($html, '<skeleton'), strpos($html, 'masilia-consent-preview-head'), 'before the root the app mounts on');
    }

    public function testTheActionsOfTheContextMenuAreTheOnesTheAppDrawsInTheOrderItDrawsThem(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/src/bundle/Resources/public/admin/consent/ConsentApp.tsx');
        self::assertIsString($source);
        preg_match_all('#<ContextSlot name="([a-z]+)">#', $source, $matches);

        self::assertSame(['preview', 'export', 'import', 'discard', 'save', 'publish'], $matches[1], 'what the app draws in (ConsentApp.tsx)');
        self::assertSame(implode(',', $matches[1]), $this->given('edit')['actions'], 'the template draws an item for each, in that order: a slot without an item leaves its button on the page');
    }
}
