<?php

namespace App\Controller;

use App\Entity\Product;
use App\Service\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route('/cart')]
class CartController extends AbstractController
{
    public function __construct(private CartService $cartService)
    {
    }

    #[Route('', name: 'app_cart', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('cart/index.html.twig', [
            'items' => $this->cartService->getItems(),
            'total' => $this->cartService->getTotal(),
        ]);
    }

    #[Route('/add/{id}', name: 'app_cart_add', methods: ['POST'])]
    #[IsCsrfTokenValid('cart')]
    public function add(Product $product, Request $request): Response
    {
        if ($this->cartService->add($product, $request->request->getInt('quantity', 1))) {
            $this->addFlash('success', $product->getName() . ' was added to your cart.');
        } else {
            $this->addFlash('warning', 'There is no more stock for ' . $product->getName() . '.');
        }

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/update/{id}', name: 'app_cart_update', methods: ['POST'])]
    #[IsCsrfTokenValid('cart')]
    public function update(Product $product, Request $request): Response
    {
        $this->cartService->update($product, $request->request->getInt('quantity'));
        $this->addFlash('success', 'Your cart was updated.');

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/remove/{id}', name: 'app_cart_remove', methods: ['POST'])]
    #[IsCsrfTokenValid('cart')]
    public function remove(Product $product): Response
    {
        $this->cartService->remove($product->getId());
        $this->addFlash('success', 'The item was removed.');

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/clear', name: 'app_cart_clear', methods: ['POST'])]
    #[IsCsrfTokenValid('cart')]
    public function clear(): Response
    {
        $this->cartService->clear();
        $this->addFlash('success', 'Your cart is now empty.');

        return $this->redirectToRoute('app_cart');
    }
}
