<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Capability;

use Masilia\Contracts\IbexaAi\Os\AbstractCapability;

/**
 * What the capabilities of the cookie policies have in common: they are of the domain "consent", and the role of the user decides, with the
 * policy `masilia_consent/view` to read and `masilia_consent/manage` to change (the same ones as the admin pages of the cookies).
 *
 * @internal
 */
abstract class ConsentCapability extends AbstractCapability
{
    /** "view" or "manage": the function of the policy `masilia_consent` the user needs. */
    abstract protected function permission(): string;

    public function requires(): array
    {
        return [['masilia_consent', $this->permission()]];
    }
}
