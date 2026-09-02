<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\AccessFilter;
use App\Admin\AdminPaginator;
use App\Form\Admin\AccessAdminFilterType;
use App\Form\Admin\AccessEditType;
use App\Security\Access\AgencyMapper;
use App\Security\Access\UserAccessRecord;
use App\Security\Access\UserAccessRepositoryInterface;
use App\Security\Scope\ScopeResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/administration')]
#[IsGranted('ROLE_ADMIN')]
final class AccessController extends AbstractController
{
    public function __construct(
        #[Autowire('%app.admin.page_size%')]
        private readonly int $pageSize,
    ) {
    }

    #[Route('/acces', name: 'app_admin_access', methods: ['GET'])]
    public function index(
        Request $request,
        UserAccessRepositoryInterface $accessRepository,
        AgencyMapper $agencyMapper,
        ScopeResolver $scopeResolver,
    ): Response {
        $filter = new AccessFilter();
        $form = $this->createForm(AccessAdminFilterType::class, $filter, [
            'agency_choices' => $agencyMapper->agencyChoices(),
            'service_choices' => $accessRepository->serviceChoices(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->get('reset')->isClicked()) {
            return $this->redirectToRoute('app_admin_access');
        }

        $page = AdminPaginator::paginate(
            $accessRepository->findAll($filter),
            $request->query->getInt('page', 1),
            $this->pageSize,
        );

        return $this->render('admin/access/index.html.twig', [
            'page_title' => 'Acces Indicatis',
            'scope' => $scopeResolver->resolve(),
            'filterForm' => $form,
            'pagination' => $page,
        ]);
    }

    #[Route('/acces/{code}', name: 'app_admin_access_edit', methods: ['GET', 'POST'])]
    public function edit(
        string $code,
        Request $request,
        UserAccessRepositoryInterface $accessRepository,
        AgencyMapper $agencyMapper,
        ScopeResolver $scopeResolver,
    ): Response {
        $record = $accessRepository->findByCode($code);

        if (null === $record) {
            throw $this->createNotFoundException('Utilisateur introuvable dans ACCESS_USER_INDICATIS.');
        }

        $form = $this->createForm(AccessEditType::class, $record, [
            'agency_choices' => $agencyMapper->agencyChoices(),
            'service_choices' => $accessRepository->serviceChoices(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UserAccessRecord $updated */
            $updated = $form->getData();

            $accessRepository->update(
                $updated->code,
                $updated->agency,
                $updated->service,
                $updated->isAdmin,
                $updated->isActive,
            );

            $this->addFlash('success', \sprintf('Acces mis a jour pour %s.', $updated->code));

            return $this->redirectToRoute('app_admin_access');
        }

        return $this->render('admin/access/edit.html.twig', [
            'page_title' => 'Modifier acces',
            'scope' => $scopeResolver->resolve(),
            'record' => $record,
            'form' => $form,
        ]);
    }

    #[Route('/acces/{code}/toggle', name: 'app_admin_access_toggle', methods: ['POST'])]
    public function toggle(
        string $code,
        Request $request,
        UserAccessRepositoryInterface $accessRepository,
    ): Response {
        if (!$this->isCsrfTokenValid('access_toggle_'.strtoupper($code), (string) $request->request->get('_token'))) {
            return new JsonResponse(['error' => 'Token invalide.'], Response::HTTP_FORBIDDEN);
        }

        $record = $accessRepository->findByCode($code);

        if (null === $record) {
            return new JsonResponse(['error' => 'Utilisateur introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $field = (string) $request->request->get('field');
        $value = '1' === (string) $request->request->get('value');

        [$isAdmin, $isActive] = [$record->isAdmin, $record->isActive];

        if ('is_admin' === $field) {
            $isAdmin = $value;
        } elseif ('is_active' === $field) {
            $isActive = $value;
        } else {
            return new JsonResponse(['error' => 'Champ invalide.'], Response::HTTP_BAD_REQUEST);
        }

        $accessRepository->update(
            $record->code,
            $record->agency,
            $record->service,
            $isAdmin,
            $isActive,
        );

        if ($request->isXmlHttpRequest()) {
            return new JsonResponse(['ok' => true]);
        }

        $this->addFlash('success', \sprintf('Acces mis a jour pour %s.', $record->code));

        return $this->redirectToRoute('app_admin_access');
    }

    #[Route('/utilisateurs', name: 'app_admin_users', methods: ['GET'])]
    #[Route('/services', name: 'app_admin_services', methods: ['GET'])]
    public function legacyRedirect(): Response
    {
        return $this->redirectToRoute('app_admin_access');
    }
}
