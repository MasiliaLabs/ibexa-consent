<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Controller\Front;

use Ibexa\Core\MVC\Symfony\SiteAccess;
use Masilia\Bundle\IbexaConsent\Cache\ResponseTags;
use Masilia\Bundle\IbexaConsent\Consent\PreviewGate;
use Masilia\IbexaConsent\Config\ConfigBuilder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * The configuration the banner reads: what was published for the site of the siteaccess served, with the texts in its language. It is
 * the same for every visitor, so it is cacheable (and identified by its version); nothing about the visitor is asked or kept. An editor
 * who adds ?preview=1 gets the draft instead, never cached.
 */
final class ConfigController
{
    /** Seconds a browser keeps the configuration, and a shared cache (Varnish) keeps it: a publication is live within the second one. */
    private const MAX_AGE = 60;
    private const SHARED_MAX_AGE = 300;

    public function __construct(
        private readonly ConfigBuilder $config,
        private readonly PreviewGate $previews,
        private readonly UrlGeneratorInterface $urls,
        private readonly ResponseTags $tags,
    ) {
    }

    #[Route('/masilia/consent/config', name: 'masilia.ibexa_consent.config', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $siteaccess = $request->attributes->get('siteaccess');
        if (!$siteaccess instanceof SiteAccess) {
            return new JsonResponse(null, Response::HTTP_NOT_FOUND);
        }

        $preview = $request->query->getBoolean('preview') && $this->previews->allowed($siteaccess->name);
        $config = $preview ? $this->config->draft($siteaccess->name) : $this->config->build($siteaccess->name);
        if ($config === null) {
            return new JsonResponse(null, Response::HTTP_NOT_FOUND);
        }

        // Where the banner sends the proof of a choice: the same siteaccess as this answer (its prefix included).
        $config['logUrl'] = $this->urls->generate('masilia.ibexa_consent.log');

        $response = new JsonResponse($config);
        $response->headers->set('Content-Type', 'application/json; charset=utf-8');
        if ($preview) {
            $response->headers->set('Cache-Control', 'no-store, private');

            return $response;
        }
        $this->tags->tagSite($config['site']);
        $response->setPublic();
        $response->setMaxAge(self::MAX_AGE);
        $response->setSharedMaxAge(self::SHARED_MAX_AGE);
        // Same version and same language of the siteaccess: same answer.
        $response->setEtag(hash('sha256', $siteaccess->name . '|' . $config['version'] . '|' . $config['language'] . '|' . json_encode($config)));
        $response->isNotModified($request);

        return $response;
    }
}
