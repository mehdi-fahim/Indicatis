<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\AdminDirectoryRepositoryInterface;
use App\Admin\AdminFilter;
use App\Admin\AdminPaginator;
use App\Form\Admin\ServiceAdminFilterType;
use App\Security\Scope\ScopeResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/administration')]
#[IsGranted('ROLE_ADMIN')]
final class ServiceController extends AbstractController
{
    public function __construct(
        #[Autowire('%app.admin.page_size%')]
        private readonly int $pageSize,
    ) {
    }

    #[Route('/services', name: 'app_admin_services', methods: ['GET'])]
    public function index(
        Request $request,
        AdminDirectoryRepositoryInterface $directory,
        ScopeResolver $scopeResolver,
    ): Response {
        $filter = new AdminFilter();
        $form = $this->createForm(ServiceAdminFilterType::class, $filter, [
            'service_choices' => $directory->serviceChoices(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->get('reset')->isClicked()) {
            return $this->redirectToRoute('app_admin_services');
        }

        $page = AdminPaginator::paginate(
            $directory->findServices($filter),
            $request->query->getInt('page', 1),
            $this->pageSize,
        );

        return $this->render('admin/services/index.html.twig', [
            'page_title' => 'Services',
            'scope' => $scopeResolver->resolve(),
            'filterForm' => $form,
            'pagination' => $page,
        ]);
    }
}
