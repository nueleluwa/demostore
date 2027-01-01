<?php

namespace App\Controller\Admin;

use App\Entity\Product;
use App\Form\ProductType;
use App\Repository\ProductRepository;
use App\Service\SlugService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/product')]
#[IsGranted('ROLE_ADMIN')]
class ProductController extends AbstractController
{
    private const PRODUCTS_PER_PAGE = 10;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProductRepository $productRepository,
        private SlugService $slugService,
    ) {
    }

    #[Route('', name: 'app_admin_product_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $products = $this->productRepository->findPage(null, '', $page, self::PRODUCTS_PER_PAGE);

        return $this->render('admin/product/index.html.twig', [
            'products' => $products,
            'page' => $page,
            'pageCount' => (int) ceil(count($products) / self::PRODUCTS_PER_PAGE),
        ]);
    }

    #[Route('/new', name: 'app_admin_product_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        return $this->handleForm($request, new Product(), 'admin/product/new.html.twig');
    }

    #[Route('/{id}/edit', name: 'app_admin_product_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Product $product): Response
    {
        return $this->handleForm($request, $product, 'admin/product/edit.html.twig');
    }

    #[Route('/{id}/delete', name: 'app_admin_product_delete', methods: ['POST'])]
    public function delete(Request $request, Product $product): Response
    {
        if ($this->isCsrfTokenValid('delete' . $product->getId(), $request->request->getString('_token'))) {
            $this->entityManager->remove($product);
            $this->entityManager->flush();
            $this->addFlash('success', 'Product deleted.');
        }

        return $this->redirectToRoute('app_admin_product_index');
    }

    private function handleForm(Request $request, Product $product, string $template): Response
    {
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $product->setSlug($this->slugService->createUniqueSlug($product->getName(), $this->productRepository, $product->getId()));
            $this->entityManager->persist($product);
            $this->entityManager->flush();
            $this->addFlash('success', 'Product saved.');

            return $this->redirectToRoute('app_admin_product_index');
        }

        return $this->render($template, [
            'product' => $product,
            'form' => $form,
        ]);
    }
}
