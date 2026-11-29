<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\EventListener;

use Masilia\Contracts\IbexaConsent\SiteNotAllowed;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * A site the editor may not manage answers 403 as JSON, whichever controller asked for it.
 *
 * @internal
 */
final class SiteNotAllowedListener implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => 'onException'];
    }

    public function onException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        while ($exception !== null && !$exception instanceof SiteNotAllowed) {
            $exception = $exception->getPrevious();
        }
        if ($exception === null) {
            return;
        }

        $event->setResponse(new JsonResponse(['error' => ['code' => 'forbidden_site', 'message' => $exception->getMessage()], 'problems' => []], Response::HTTP_FORBIDDEN));
    }
}
