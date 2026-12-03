<?php

namespace App\Controller\Admin;

use App\Entity\Order;
use App\Form\OrderStatusType;
use App\Repository\OrderRepository;
use App\Service\OrderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/order')]
#[IsGranted('ROLE_ADMIN')]
class OrderController extends AbstractController
{
    #[Route('', name: 'app_admin_order_index', methods: ['GET'])]
    public function index(OrderRepository $orderRepository): Response
    {
        return $this->render('admin/order/index.html.twig', [
            'orders' => $orderRepository->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/{id}', name: 'app_admin_order_show', methods: ['GET', 'POST'])]
    public function show(Order $order, Request $request, OrderService $orderService): Response
    {
        $form = $this->createForm(OrderStatusType::class, ['status' => $order->getStatus()]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $orderService->changeStatus($order, $form->get('status')->getData());
            $this->addFlash('success', 'Order status updated.');

            return $this->redirectToRoute('app_admin_order_show', ['id' => $order->getId()]);
        }

        return $this->render('admin/order/show.html.twig', [
            'order' => $order,
            'form' => $form,
        ]);
    }
}
