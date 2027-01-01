<?php

namespace App\Controller;

use App\Entity\Order;
use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/account/orders')]
#[IsGranted('ROLE_USER')]
class AccountController extends AbstractController
{
    private const ORDERS_PER_PAGE = 10;

    #[Route('', name: 'app_account_orders', methods: ['GET'])]
    public function orders(Request $request, OrderRepository $orderRepository): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $orders = $orderRepository->findPage($this->getUser(), $page, self::ORDERS_PER_PAGE);

        return $this->render('account/orders.html.twig', [
            'orders' => $orders,
            'page' => $page,
            'pageCount' => (int) ceil(count($orders) / self::ORDERS_PER_PAGE),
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
