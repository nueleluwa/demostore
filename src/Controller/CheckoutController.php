<?php

namespace App\Controller;

use App\Entity\Order;
use App\Exception\CheckoutException;
use App\Form\CheckoutType;
use App\Service\CartService;
use App\Service\OrderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/checkout')]
#[IsGranted('ROLE_USER')]
class CheckoutController extends AbstractController
{
    public function __construct(private OrderService $orderService)
    {
    }

    #[Route('', name: 'app_checkout', methods: ['GET', 'POST'])]
    public function index(Request $request, CartService $cartService): Response
    {
        if ($cartService->getCount() === 0) {
            $this->addFlash('warning', 'Your cart is empty.');

            return $this->redirectToRoute('app_cart');
        }

        $order = new Order();
        $form = $this->createForm(CheckoutType::class, $order);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->orderService->placeOrder($order, $this->getUser());
            } catch (CheckoutException $exception) {
                $this->addFlash('danger', $exception->getMessage());

                return $this->redirectToRoute('app_cart');
            }

            return $this->redirectToRoute('app_checkout_pay', ['id' => $order->getId()]);
        }

        return $this->render('checkout/index.html.twig', [
            'form' => $form,
            'items' => $cartService->getItems(),
            'total' => $cartService->getTotal(),
        ]);
    }

    #[Route('/pay/{id}', name: 'app_checkout_pay', methods: ['GET'])]
    public function payment(Order $order): Response
    {
        $this->denyUnlessOwner($order);

        return $this->render('checkout/pay.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/pay/{id}', name: 'app_checkout_confirm', methods: ['POST'])]
    #[IsCsrfTokenValid('pay')]
    public function confirmPayment(Order $order): Response
    {
        $this->denyUnlessOwner($order);

        try {
            $this->orderService->markAsPaid($order);
            $this->addFlash('success', 'Payment received. Thank you!');
        } catch (CheckoutException $exception) {
            $this->addFlash('warning', $exception->getMessage());
        }

        return $this->redirectToRoute('app_checkout_pay', ['id' => $order->getId()]);
    }

    private function denyUnlessOwner(Order $order): void
    {
        if ($order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }
    }
}
