<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\DependencyInjection;

use Masilia\Contracts\IbexaAi\Os\Capability;
use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

/** @internal */
final class MasiliaIbexaConsentExtension extends Extension implements PrependExtensionInterface
{
    public function getAlias(): string
    {
        return 'masilia_ibexa_consent';
    }

    public function prepend(ContainerBuilder $container): void
    {
        $container->prependExtensionConfig('doctrine', [
            'orm' => [
                'mappings' => [
                    'MasiliaIbexaConsent' => [
                        'type' => 'attribute',
                        'is_bundle' => false,
                        'dir' => __DIR__.'/../../lib/Persistence/Entity',
                        'prefix' => 'Masilia\IbexaConsent\Persistence\Entity',
                        'alias' => 'MasiliaIbexaConsent',
                    ],
                ],
            ],
        ]);
        // The build of the banner (see Resources/encore/consent.config.js) has its own entrypoints.json: declared here, nothing to add in the project.
        if ($container->hasExtension('webpack_encore')) {
            $container->prependExtensionConfig('webpack_encore', ['builds' => ['consent' => '%kernel.project_dir%/public/build/consent']]);
        }
        // The texts of the cookies page (React) come from the translation domain of this bundle, published to the scripts of the admin.
        if ($container->hasExtension('bazinga_js_translation')) {
            $container->prependExtensionConfig('bazinga_js_translation', ['active_domains' => ['masilia_ibexa_consent']]);
        }
        // The role pages of the admin show the value of a limitation with a block named after it: the one of the "Site" limitation is here.
        if ($container->hasExtension('ibexa')) {
            $container->prependExtensionConfig('ibexa', ['system' => ['default' => ['limitation_value_templates' => [
                ['template' => '@ibexadesign/limitation/masilia_consent_site_value.html.twig', 'priority' => 0],
            ]]]]);
        }
        $container->prependExtensionConfig('doctrine_migrations', [
            'migrations_paths' => [
                'Masilia\\Bundle\\IbexaConsent\\Migrations' => __DIR__.'/../Migrations',
            ],
        ]);
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));
        // A package that brings a service (analytics, maps…) only implements the contract: it is tagged here.
        $container->registerForAutoconfiguration(ConsentServiceProvider::class)->addTag('masilia.consent.service');
        $loader->load('services.yaml');
        // The capabilities of the assistant only when masilia/ibexa-ai is there to run them.
        if (interface_exists(Capability::class)) {
            $loader->load('capabilities.yaml');
        }

        $config = $this->processConfiguration(new Configuration(), $configs);
        $container->setParameter('masilia_ibexa_consent.cookie.name', $config['cookie']['name']);
        $container->setParameter('masilia_ibexa_consent.cookie.retention_days', $config['cookie']['retention_days']);
        $container->setParameter('masilia_ibexa_consent.log.enabled', $config['log']['enabled']);
        $container->setParameter('masilia_ibexa_consent.log.retention_days', $config['log']['retention_days']);
        $container->setParameter('masilia_ibexa_consent.log.anonymize_ip', $config['log']['anonymize_ip']);
    }
}
