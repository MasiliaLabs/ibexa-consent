<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Controller;

use Ibexa\Contracts\AdminUi\Controller\Controller;
use Masilia\Bundle\IbexaConsent\Consent\PreviewAssets;
use Ibexa\Core\MVC\Symfony\Security\Authorization\Attribute;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** The cookies page of the admin: a shell that loads a React application, which reads and writes through ConsentApiController. */
final class ConsentController extends Controller
{
    public function __construct(private readonly PreviewAssets $previewAssets)
    {
    }

    public function performAccessCheck(): void
    {
        parent::performAccessCheck();
        $this->denyAccessUnlessGranted(new Attribute('masilia_consent', 'view'));
    }

    #[Route('/consent', name: 'masilia.ibexa_consent.page', methods: ['GET'])]
    public function page(): Response
    {
        return $this->render('@ibexadesign/consent/page.html.twig', ['previewHead' => $this->previewAssets->stylesheets()]);
    }
}
