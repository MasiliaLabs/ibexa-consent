<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Bundle;

use Masilia\Bundle\IbexaConsent\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

final class ConfigurationTest extends TestCase
{
    /** @param list<array<string, mixed>> $configs @return array<string, mixed> */
    private function process(array $configs): array
    {
        return (new Processor())->processConfiguration(new Configuration(), $configs);
    }

    public function testTheDefaults(): void
    {
        $config = $this->process([]);

        self::assertSame('masilia_consent', $config['cookie']['name']);
        self::assertSame(180, $config['cookie']['retention_days']);
        self::assertTrue($config['log']['enabled']);
        self::assertSame(365, $config['log']['retention_days']);
        self::assertTrue($config['log']['anonymize_ip']);
    }

    public function testAProjectOverridesWhatItNeeds(): void
    {
        $config = $this->process([['cookie' => ['name' => 'imal_consent'], 'log' => ['anonymize_ip' => false, 'retention_days' => 90]]]);

        self::assertSame('imal_consent', $config['cookie']['name']);
        self::assertSame(180, $config['cookie']['retention_days']);
        self::assertFalse($config['log']['anonymize_ip']);
        self::assertSame(90, $config['log']['retention_days']);
    }

    public function testABadCookieNameIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process([['cookie' => ['name' => 'a b;c']]]);
    }

    public function testTheRetentionStaysInRange(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process([['cookie' => ['retention_days' => 5000]]]);
    }
}
