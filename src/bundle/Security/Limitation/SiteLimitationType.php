<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Security\Limitation;

use Ibexa\Contracts\Core\Limitation\Type;
use Ibexa\Contracts\Core\Repository\Exceptions\NotImplementedException;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\CriterionInterface;
use Ibexa\Contracts\Core\Repository\Values\User\Limitation as APILimitation;
use Ibexa\Contracts\Core\Repository\Values\User\UserReference;
use Ibexa\Core\Base\Exceptions\InvalidArgumentException;
use Ibexa\Core\Base\Exceptions\InvalidArgumentType;
use Ibexa\Core\FieldType\ValidationError;
use Masilia\Contracts\IbexaConsent\SiteResource;
use Masilia\Contracts\IbexaSites\SiteRegistry;

/**
 * "Site": a role gives masilia_consent/view or /manage on some sites of the registry only. It is checked on a SiteResource: a
 * policy without this limitation reaches every site of the registry, from any admin siteaccess (see SiteScope): to keep an editor to
 * his own site, give him this limitation.
 *
 * @internal
 */
final readonly class SiteLimitationType implements Type
{
    public function __construct(private SiteRegistry $sites)
    {
    }

    public function acceptValue(APILimitation $limitationValue): void
    {
        if (!$limitationValue instanceof SiteLimitation) {
            throw new InvalidArgumentType('$limitationValue', SiteLimitation::class, $limitationValue);
        }
        foreach ($limitationValue->limitationValues as $key => $value) {
            if (!is_string($value)) {
                throw new InvalidArgumentType("\$limitationValue->limitationValues[{$key}]", 'string', $value);
            }
        }
    }

    public function validate(APILimitation $limitationValue): array
    {
        $known = array_map(static fn ($site): string => $site->identifier, $this->sites->list());
        $errors = [];
        foreach ($limitationValue->limitationValues as $key => $value) {
            if (!in_array($value, $known, true)) {
                $errors[] = new ValidationError(
                    '$limitationValue->limitationValues[%key%] => There is no site "%value%" in the registry',
                    null,
                    ['value' => $value, 'key' => $key],
                );
            }
        }

        return $errors;
    }

    public function buildValue(array $limitationValues): APILimitation
    {
        return new SiteLimitation(['limitationValues' => $limitationValues]);
    }

    public function evaluate(APILimitation $value, UserReference $currentUser, object $object, ?array $targets = null): bool
    {
        if (!$value instanceof SiteLimitation) {
            throw new InvalidArgumentException('$value', 'Must be of type: '.SiteLimitation::class);
        }
        if (!$object instanceof SiteResource) {
            throw new InvalidArgumentException('$object', 'Must be of type: '.SiteResource::class);
        }

        return in_array($object->identifier, $value->limitationValues, true);
    }

    public function getCriterion(APILimitation $value, UserReference $currentUser): CriterionInterface
    {
        throw new NotImplementedException(__METHOD__);
    }

    public function valueSchema(): array|int
    {
        throw new NotImplementedException(__METHOD__);
    }
}
