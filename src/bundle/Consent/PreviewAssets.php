<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Consent;

use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\WebpackEncoreBundle\Asset\TagRenderer;

/**
 * What the preview of the admin loads from the build of the banner: its stylesheet, so that the preview is drawn as a visitor sees it.
 *
 * @internal
 */
final readonly class PreviewAssets
{
    public function __construct(
        #[Autowire(service: 'webpack_encore.tag_renderer')]
        private TagRenderer $tags,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /** The <link> tags of the stylesheet; nothing when the banner is not built, the admin page still works (it says so). */
    public function stylesheets(): string
    {
        try {
            return $this->tags->renderWebpackLinkTags(FrontBuild::ENTRY, null, FrontBuild::NAME);
        } catch (InvalidArgumentException $e) {
            // the build was not made (no entrypoints.json) or has no such entry
            $this->logger?->warning('The cookie consent banner is not built, the preview has no stylesheet (yarn encore): '.$e->getMessage());

            return '';
        }
    }
}
