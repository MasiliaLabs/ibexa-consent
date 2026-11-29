<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * The configuration of the bundle (masilia_ibexa_consent): the defaults of a new policy, and the log of consents. The policy of a
 * site itself (texts, categories, services) lives in the database and is edited in the admin.
 *
 * @internal
 */
final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $tree = new TreeBuilder('masilia_ibexa_consent');
        $root = $tree->getRootNode();
        $root
            ->children()
                ->arrayNode('cookie')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('name')
                            ->defaultValue('masilia_consent')
                            ->info('Name of the cookie that holds the choice of the visitor, for a new policy.')
                            ->validate()
                                ->ifTrue(static fn ($value): bool => !is_string($value) || preg_match('/^[A-Za-z0-9_-]{3,80}$/', $value) !== 1)
                                ->thenInvalid('Letters, digits, "_" and "-", 3 to 80 characters.')
                            ->end()
                        ->end()
                        ->integerNode('retention_days')
                            ->defaultValue(180)
                            ->min(1)
                            ->max(730)
                            ->info('Days the choice is kept before the visitor is asked again, for a new policy.')
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('log')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultTrue()
                            ->info('Keep the proof of each choice (version of the policy, choices, date).')
                        ->end()
                        ->integerNode('retention_days')
                            ->defaultValue(365)
                            ->min(1)
                            ->info('Days an entry of the log is kept; masilia:consent:purge-log removes the older ones.')
                        ->end()
                        ->booleanNode('anonymize_ip')
                            ->defaultTrue()
                            ->info('Truncate the IP address before it is stored (203.0.113.77 becomes 203.0.113.0).')
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $tree;
    }
}
