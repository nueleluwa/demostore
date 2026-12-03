<?php

namespace App\Controller;

use App\Entity\Order;
use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/account/orders')]
#[IsGranted('ROLE_USER')]
class AccountController extends AbstractController
{
    #[Route('', name: 'app_account_orders', methods: ['GET'])]
    public function orders(OrderRepository $orderRepository): Response
    {
        return $this->render('account/orders.html.twig', [
            'orders' => $orderRepository->findBy(['user' => $this->getUser()], ['id' => 'DESC']),
        ]);
    }

    #[Route('/{id}', name: 'app_account_order', methods: ['GET'])]
    public function order(Order $order): Response
    {
        if ($order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('account/order.html.twig', [
            'order' => $order,
        ]);
    }
}
