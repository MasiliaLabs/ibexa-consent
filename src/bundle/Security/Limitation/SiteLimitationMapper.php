<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Security\Limitation;

use Ibexa\AdminUi\Limitation\LimitationValueMapperInterface;
use Ibexa\AdminUi\Limitation\Mapper\MultipleSelectionBasedMapper;
use Ibexa\Contracts\Core\Repository\Values\User\Limitation;
use Masilia\Contracts\IbexaSites\SiteRegistry;

/**
 * The "Site" limitation in the role editor: a list of the sites of the registry to choose from, and their names when shown.
 *
 * @internal
 */
final class SiteLimitationMapper extends MultipleSelectionBasedMapper implements LimitationValueMapperInterface
{
    public function __construct(private readonly SiteRegistry $sites)
    {
    }

    protected function getSelectionChoices(): array
    {
        $choices = [];
        foreach ($this->sites->list() as $site) {
            $choices[$site->identifier] = $site->name;
        }

        return $choices;
    }

    /** @return list<string> */
    public function mapLimitationValue(Limitation $limitation): array
    {
        $names = [];
        foreach ($this->sites->list() as $site) {
            if (in_array($site->identifier, $limitation->limitationValues, true)) {
                $names[] = $site->name;
            }
        }

        return $names;
    }
}
