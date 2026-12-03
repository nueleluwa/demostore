<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
use App\Service\SlugService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/category')]
#[IsGranted('ROLE_ADMIN')]
class CategoryController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CategoryRepository $categoryRepository,
        private SlugService $slugService,
    ) {
    }

    #[Route('', name: 'app_admin_category_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/category/index.html.twig', [
            'categories' => $this->categoryRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'app_admin_category_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        return $this->handleForm($request, new Category(), 'admin/category/new.html.twig');
    }

    #[Route('/{id}/edit', name: 'app_admin_category_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Category $category): Response
    {
        return $this->handleForm($request, $category, 'admin/category/edit.html.twig');
    }

    #[Route('/{id}/delete', name: 'app_admin_category_delete', methods: ['POST'])]
    public function delete(Request $request, Category $category): Response
    {
        if ($this->isCsrfTokenValid('delete' . $category->getId(), $request->request->getString('_token'))) {
            if (!$category->getProducts()->isEmpty()) {
                $this->addFlash('danger', 'Move or delete the products in this category first.');

                return $this->redirectToRoute('app_admin_category_index');
            }

            $this->entityManager->remove($category);
            $this->entityManager->flush();
            $this->addFlash('success', 'Category deleted.');
        }

        return $this->redirectToRoute('app_admin_category_index');
    }

    private function handleForm(Request $request, Category $category, string $template): Response
    {
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $category->setSlug($this->slugService->createUniqueSlug($category->getName(), $this->categoryRepository, $category->getId()));
            $this->entityManager->persist($category);
            $this->entityManager->flush();
            $this->addFlash('success', 'Category saved.');

            return $this->redirectToRoute('app_admin_category_index');
        }

        return $this->render($template, [
            'category' => $category,
            'form' => $form,
        ]);
    }
}
