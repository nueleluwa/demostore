<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\Review;
use App\Form\ReviewType;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ProductController extends AbstractController
{
    private const PRODUCTS_PER_PAGE = 6;

    public function __construct(
        private ReviewRepository $reviewRepository,
        private ProductRepository $productRepository,
    ) {
    }

    #[Route('/products', name: 'app_products', methods: ['GET'])]
    public function index(Request $request, CategoryRepository $categoryRepository): Response
    {
        $category = null;
        $categorySlug = $request->query->getString('category');

        if ($categorySlug !== '') {
            $category = $categoryRepository->findOneBy(['slug' => $categorySlug]);

            if (!$category) {
                throw $this->createNotFoundException('Category not found.');
            }
        }

        $page = max(1, $request->query->getInt('page', 1));
        $search = trim($request->query->getString('q'));
        $products = $this->productRepository->findPage($category, $search, $page, self::PRODUCTS_PER_PAGE);

        return $this->render('product/index.html.twig', [
            'products' => $products,
            'currentCategory' => $category,
            'search' => $search,
            'page' => $page,
            'pageCount' => (int) ceil(count($products) / self::PRODUCTS_PER_PAGE),
        ]);
    }

    #[Route('/product/{slug}', name: 'app_product_show', methods: ['GET'])]
    public function show(#[MapEntity(mapping: ['slug' => 'slug'])] Product $product): Response
    {
        $form = null;
        $user = $this->getUser();

        if ($user && !$this->reviewRepository->findOneBy(['product' => $product, 'author' => $user])) {
            $form = $this->createReviewForm($product, new Review($product, $user));
        }

        return $this->renderProduct($product, $form);
    }

    #[Route('/product/{slug}/review', name: 'app_review_new', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function review(#[MapEntity(mapping: ['slug' => 'slug'])] Product $product, Request $request, EntityManagerInterface $entityManager): Response
    {
        $review = new Review($product, $this->getUser());
        $form = $this->createReviewForm($product, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($review);
            $entityManager->flush();
            $this->addFlash('success', 'Thank you. Your review was posted.');

            return $this->redirectToRoute('app_product_show', ['slug' => $product->getSlug()]);
        }

        return $this->renderProduct($product, $form);
    }

    private function createReviewForm(Product $product, Review $review): FormInterface
    {
        return $this->createForm(ReviewType::class, $review, [
            'action' => $this->generateUrl('app_review_new', ['slug' => $product->getSlug()]),
        ]);
    }

    private function renderProduct(Product $product, ?FormInterface $form): Response
    {
        $reviews = $this->reviewRepository->findForProduct($product);
        $ratings = array_map(fn (Review $review) => $review->getRating(), $reviews);

        return $this->render('product/show.html.twig', [
            'product' => $product,
            'related' => $this->productRepository->findRelated($product, 4),
            'reviews' => $reviews,
            'averageRating' => $ratings ? array_sum($ratings) / count($ratings) : null,
            'reviewForm' => $form,
        ]);
    }
}
