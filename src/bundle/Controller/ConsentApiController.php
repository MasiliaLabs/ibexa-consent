<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Controller;

use DateTimeImmutable;
use DateTimeZone;
use Ibexa\Contracts\AdminUi\Controller\Controller;
use Ibexa\Core\MVC\Symfony\Security\Authorization\Attribute;
use Masilia\Bundle\IbexaConsent\Controller\Argument\MapSite;
use Masilia\Bundle\IbexaConsent\Security\ConsentAccess;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Access\SiteScope;
use Masilia\IbexaConsent\Language\SiteLanguages;
use Masilia\IbexaConsent\Persistence\StatStore;
use Masilia\IbexaConsent\Policy\LogRecorder;
use Masilia\IbexaConsent\Policy\PolicyEditor;
use Masilia\IbexaConsent\Policy\PolicyInitializer;
use Masilia\IbexaConsent\Policy\PolicyList;
use Masilia\IbexaConsent\Policy\PolicyPorter;
use Masilia\IbexaConsent\Policy\PolicyPublisher;
use Masilia\IbexaConsent\Policy\PolicyValidator;
use Masilia\IbexaConsent\Stats\StatsSummary;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * What the consent pages of the admin ask for, as JSON. Seen with masilia_consent/view, changed with masilia_consent/manage, on the
 * sites the roles of the user allow (SiteScope): any other site answers 403. A write carries the CSRF token of
 * the page in the X-CSRF-Token header (see CsrfTokenSubscriber).
 *
 * @internal
 */
#[Route('/api/masilia/consent')]
final class ConsentApiController extends Controller
{
    public const string ROUTE_PREFIX = 'masilia.ibexa_consent.api.';

    public function __construct(
        private readonly SiteScope $scope,
        private readonly PolicyEditor $editor,
        private readonly PolicyList $list,
        private readonly PolicyValidator $validator,
        private readonly PolicyInitializer $initializer,
        private readonly PolicyPublisher $publisher,
        private readonly PolicyPorter $porter,
        private readonly StatStore $stats,
        private readonly LogRecorder $log,
        private readonly ConsentAccess $access,
    ) {
    }

    public function performAccessCheck(): void
    {
        parent::performAccessCheck();
        if (!$this->access->mayEnter()) {
            throw $this->createAccessDeniedException('Your roles give you no access to the cookie policies.');
        }
    }

    #[Route('/sites', name: self::ROUTE_PREFIX.'sites', methods: ['GET'])]
    public function sites(): JsonResponse
    {
        // the policies of the sites the roles of the user allow him to see, each with the address of its editor
        return new JsonResponse(['sites' => array_map(
            fn (array $row): array => $row + ['editUrl' => $this->generateUrl(ConsentController::ROUTE_EDIT, ['site' => $row['identifier']])],
            $this->list->rows(),
        )]);
    }

    #[Route('/sites/{site}', name: self::ROUTE_PREFIX.'read', requirements: ['site' => '[A-Za-z0-9_\-]+'], methods: ['GET'])]
    public function read(#[MapSite] Site $site): JsonResponse
    {
        return new JsonResponse($this->document($site));
    }

    #[Route('/sites/{site}/init', name: self::ROUTE_PREFIX.'init', requirements: ['site' => '[A-Za-z0-9_\-]+'], methods: ['POST'])]
    public function init(#[MapSite(function: 'manage')] Site $site): JsonResponse
    {
        $this->denyAccessUnlessGranted(new Attribute('masilia_consent', 'manage'));
        $this->initializer->initialize($site->identifier, SiteLanguages::of($site));

        return new JsonResponse($this->document($site));
    }

    #[Route('/sites/{site}', name: self::ROUTE_PREFIX.'save', requirements: ['site' => '[A-Za-z0-9_\-]+'], methods: ['PUT'])]
    public function save(Request $request, #[MapSite(function: 'manage')] Site $site): JsonResponse
    {
        $this->denyAccessUnlessGranted(new Attribute('masilia_consent', 'manage'));
        $body = json_decode($request->getContent(), true);
        if (!is_array($body)) {
            return $this->error('invalid_body', 'The body must be a JSON document.', Response::HTTP_BAD_REQUEST);
        }
        $problems = $this->validator->validate($body);
        if ($problems !== []) {
            return $this->error('invalid', 'The policy has problems.', Response::HTTP_UNPROCESSABLE_ENTITY, $problems);
        }
        if (!$this->editor->read($site)['exists']) {
            return $this->error('no_policy', 'This site has no policy yet: create it first.', Response::HTTP_CONFLICT);
        }
        $this->editor->save($site, $body);

        return new JsonResponse($this->document($site));
    }

    #[Route('/sites/{site}/publish', name: self::ROUTE_PREFIX.'publish', requirements: ['site' => '[A-Za-z0-9_\-]+'], methods: ['POST'])]
    public function publish(#[MapSite(function: 'manage')] Site $site): JsonResponse
    {
        $this->denyAccessUnlessGranted(new Attribute('masilia_consent', 'manage'));
        if (!$this->editor->read($site)['exists']) {
            return $this->error('no_policy', 'This site has no policy yet: create it first.', Response::HTTP_CONFLICT);
        }
        $problems = $this->publisher->publish($site);
        if ($problems !== []) {
            return $this->error('cannot_publish', 'The policy is not ready to be published.', Response::HTTP_UNPROCESSABLE_ENTITY, $problems);
        }

        return new JsonResponse($this->document($site));
    }

    /** Takes back the changes made since the latest publication: the working copy becomes what is live. */
    #[Route('/sites/{site}/discard', name: self::ROUTE_PREFIX.'discard', requirements: ['site' => '[A-Za-z0-9_\-]+'], methods: ['POST'])]
    public function discard(#[MapSite(function: 'manage')] Site $site): JsonResponse
    {
        $this->denyAccessUnlessGranted(new Attribute('masilia_consent', 'manage'));
        if (!$this->publisher->discard($site)) {
            return $this->error('never_published', 'There is nothing published to go back to.', Response::HTTP_CONFLICT);
        }

        return new JsonResponse($this->document($site));
    }

    #[Route('/sites/{site}/log', name: self::ROUTE_PREFIX.'log', requirements: ['site' => '[A-Za-z0-9_\-]+'], methods: ['GET'])]
    public function log(Request $request, #[MapSite] Site $site): JsonResponse
    {
        return new JsonResponse(['entries' => $this->log->recent($site->identifier, $request->query->getInt('limit', 100))]);
    }

    /** The counts of the choices over the last days (30 by default), per category and per day. */
    #[Route('/sites/{site}/stats', name: self::ROUTE_PREFIX.'stats', requirements: ['site' => '[A-Za-z0-9_\-]+'], methods: ['GET'])]
    public function stats(Request $request, #[MapSite] Site $site): JsonResponse
    {
        $days = max(1, min($request->query->getInt('days', 30), 365));
        $to = new DateTimeImmutable('today', new DateTimeZone('UTC'));
        $from = $to->modify(sprintf('-%d days', $days - 1));

        return new JsonResponse(StatsSummary::of($this->stats->between($site->identifier, $from, $to), $from, $to));
    }

    /** The working copy as a file the editor keeps or imports on another site or environment. */
    #[Route('/sites/{site}/export', name: self::ROUTE_PREFIX.'export', requirements: ['site' => '[A-Za-z0-9_\-]+'], methods: ['GET'])]
    public function export(#[MapSite] Site $site): JsonResponse
    {
        $payload = $this->porter->export($site);
        if ($payload === null) {
            return $this->error('no_policy', 'This site has no policy to export.', Response::HTTP_CONFLICT);
        }
        $response = new JsonResponse($payload, Response::HTTP_OK, [], false);
        $response->setEncodingOptions(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $response->headers->set('Content-Disposition', sprintf('attachment; filename="consent-%s.json"', $site->identifier));

        return $response;
    }

    #[Route('/sites/{site}/import', name: self::ROUTE_PREFIX.'import', requirements: ['site' => '[A-Za-z0-9_\-]+'], methods: ['POST'])]
    public function import(Request $request, #[MapSite(function: 'manage')] Site $site): JsonResponse
    {
        $this->denyAccessUnlessGranted(new Attribute('masilia_consent', 'manage'));
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            return $this->error('invalid_body', 'The body must be an exported document.', Response::HTTP_BAD_REQUEST);
        }
        $problems = $this->porter->import($site, $payload);
        if ($problems !== []) {
            return $this->error('invalid', 'The document cannot be used as it is.', Response::HTTP_UNPROCESSABLE_ENTITY, $problems);
        }

        return new JsonResponse($this->document($site));
    }

    /**
     * The policy of a site as the editor of the page reads it, with what the user may do on it.
     *
     * @return array<string, mixed>
     */
    private function document(Site $site): array
    {
        return $this->editor->read($site) + ['canManage' => $this->scope->can($site, 'manage')];
    }

    /** @param list<array{path: string, message: string}> $problems */
    private function error(string $code, string $message, int $status, array $problems = []): JsonResponse
    {
        return new JsonResponse(['error' => ['code' => $code, 'message' => $message], 'problems' => $problems], $status);
    }
}
