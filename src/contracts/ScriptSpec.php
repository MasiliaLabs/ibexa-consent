<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaConsent;

/** The script of a service: a file to load, code to run, or both. It is never printed as is: the gate holds it until the consent. */
final readonly class ScriptSpec
{
    public function __construct(
        public ?string $src = null,
        public string $inline = '',
        public bool $async = false,
    ) {
    }
}
