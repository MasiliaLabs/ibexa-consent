<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Bundle;

use Masilia\Bundle\IbexaConsent\DependencyInjection\MasiliaIbexaConsentExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/** The role pages of the admin ask for a block named after the limitation ("ibexa_limitation_site_value") in the templates the bundle declares. */
final class SiteLimitationTemplateTest extends TestCase
{
    private const string TEMPLATE = 'limitation/masilia_consent_site_value.html.twig';

    public function testTheBlockOfTheLimitationShowsTheNamesOfTheSites(): void
    {
        $views = dirname(__DIR__, 2).'/src/bundle/Resources/views/themes/admin';
        $twig = new Environment(new FilesystemLoader($views));

        $html = $twig->load(self::TEMPLATE)->renderBlock('ibexa_limitation_site_value', ['values' => ['Mattcch', 'Fossil Exit']]);

        self::assertSame('Mattcch, Fossil Exit', trim($html));
    }

    public function testTheTemplateIsDeclaredToTheAdmin(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new class implements ExtensionInterface {
            public function load(array $configs, ContainerBuilder $container): void
            {
            }

            public function getNamespace(): string
            {
                return 'http://example.test/ibexa';
            }

            public function getXsdValidationBasePath(): string|false
            {
                return false;
            }

            public function getAlias(): string
            {
                return 'ibexa';
            }
        });

        (new MasiliaIbexaConsentExtension())->prepend($container);

        $declared = $container->getExtensionConfig('ibexa')[0]['system']['default']['limitation_value_templates'] ?? [];
        self::assertSame(['@ibexadesign/'.self::TEMPLATE], array_column($declared, 'template'));
    }
}
