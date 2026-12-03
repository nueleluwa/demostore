<?php

namespace App\Service;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\User;
use App\Enum\OrderStatus;
use App\Exception\CheckoutException;
use Doctrine\ORM\EntityManagerInterface;

class OrderService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CartService $cartService,
    ) {
    }

    public function placeOrder(Order $order, User $user): void
    {
        $items = $this->cartService->getItems();

        if (!$items) {
            throw new CheckoutException('Your cart is empty.');
        }

        $this->entityManager->wrapInTransaction(function () use ($order, $user, $items) {
            $order->setUser($user);

            foreach ($items as $item) {
                $product = $item['product'];
                $this->entityManager->refresh($product);

                if ($product->getStock() < $item['quantity']) {
                    throw new CheckoutException('Sorry, there is not enough stock for ' . $product->getName() . '.');
                }

                $product->setStock($product->getStock() - $item['quantity']);
                $order->addItem(new OrderItem($product, $item['quantity']));
            }

            $this->entityManager->persist($order);
        });

        $this->cartService->clear();
    }

    public function markAsPaid(Order $order): void
    {
        if ($order->getStatus() !== OrderStatus::Pending) {
            throw new CheckoutException('Only pending orders can be paid.');
        }

        $order->setStatus(OrderStatus::Paid);
        $this->entityManager->flush();
    }

    public function changeStatus(Order $order, OrderStatus $status): void
    {
        $order->setStatus($status);
        $this->entityManager->flush();
    }
}
