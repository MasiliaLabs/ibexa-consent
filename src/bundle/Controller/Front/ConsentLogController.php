<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Controller\Front;

use Ibexa\Core\MVC\Symfony\SiteAccess;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\IbexaConsent\Policy\LogRecorder;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** The visitor's choice, sent by the banner once it is made (sendBeacon). Nothing is trusted: the site comes from the siteaccess served. */
final class ConsentLogController
{
    private const MAX_BODY = 4096;

    public function __construct(
        private readonly SiteRegistry $sites,
        private readonly LogRecorder $log,
        private readonly EventDispatcherInterface $events,
    ) {
    }

    #[Route('/masilia/consent/log', name: 'masilia.ibexa_consent.log', methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        $siteaccess = $request->attributes->get('siteaccess');
        $content = $request->getContent();
        $body = strlen($content) <= self::MAX_BODY ? json_decode($content, true) : null;
        if (!$siteaccess instanceof SiteAccess || !is_array($body) || !is_int($body['version'] ?? null) || !is_array($body['choices'] ?? null)) {
            return new JsonResponse(null, Response::HTTP_BAD_REQUEST);
        }
        foreach ($this->sites->list() as $site) {
            if ($site->siteaccess($siteaccess->name) !== null && !$site->isAdmin($siteaccess->name)) {
                $recorded = $this->log->record($site->identifier, $siteaccess->name, $body['version'], $body['choices'], $request->getClientIp());
                if ($recorded === null) {
                    return new JsonResponse(null, Response::HTTP_UNPROCESSABLE_ENTITY);
                }
                $this->events->dispatch($recorded);

                return new Response('', Response::HTTP_NO_CONTENT);
            }
        }

        return new JsonResponse(null, Response::HTTP_NOT_FOUND);
    }
}
