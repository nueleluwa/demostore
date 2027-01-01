<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\Review;
use App\Form\ReviewType;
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
    public function __construct(private ReviewRepository $reviewRepository)
    {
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
            'reviews' => $reviews,
            'averageRating' => $ratings ? array_sum($ratings) / count($ratings) : null,
            'reviewForm' => $form,
        ]);
    }
}
