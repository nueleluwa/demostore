<?php

namespace App\Controller;

use App\Entity\Review;
use App\Form\ReviewType;
use App\Security\Voter\ReviewVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/review/{id}')]
class ReviewController extends AbstractController
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    #[Route('/edit', name: 'app_review_edit', methods: ['GET', 'POST'])]
    #[IsGranted(ReviewVoter::EDIT, subject: 'review')]
    public function edit(Review $review, Request $request): Response
    {
        $form = $this->createForm(ReviewType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->addFlash('success', 'Your review was updated.');

            return $this->redirectToProduct($review);
        }

        return $this->render('review/edit.html.twig', [
            'review' => $review,
            'form' => $form,
        ]);
    }

    #[Route('/delete', name: 'app_review_delete', methods: ['POST'])]
    #[IsGranted(ReviewVoter::DELETE, subject: 'review')]
    #[IsCsrfTokenValid('review')]
    public function delete(Review $review): Response
    {
        $this->entityManager->remove($review);
        $this->entityManager->flush();
        $this->addFlash('success', 'The review was deleted.');

        return $this->redirectToProduct($review);
    }

    private function redirectToProduct(Review $review): Response
    {
        return $this->redirectToRoute('app_product_show', ['slug' => $review->getProduct()->getSlug()]);
    }
}
