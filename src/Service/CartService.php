<?php

namespace App\Service;

use App\Entity\Product;
use App\Repository\ProductRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

class CartService
{
    private const SESSION_KEY = 'cart';

    public function __construct(
        private RequestStack $requestStack,
        private ProductRepository $productRepository,
    ) {
    }

    public function add(Product $product, int $quantity = 1): bool
    {
        $current = $this->getQuantities()[$product->getId()] ?? 0;
        $wanted = min($current + max(1, $quantity), $product->getStock());

        if ($wanted <= $current) {
            return false;
        }

        $this->setQuantity($product->getId(), $wanted);

        return true;
    }

    public function update(Product $product, int $quantity): void
    {
        $this->setQuantity($product->getId(), min($quantity, $product->getStock()));
    }

    public function remove(int $productId): void
    {
        $this->setQuantity($productId, 0);
    }

    public function getItems(): array
    {
        $items = [];

        foreach ($this->getQuantities() as $productId => $quantity) {
            $product = $this->productRepository->find($productId);

            if (!$product) {
                $this->remove($productId);
                continue;
            }

            $items[] = [
                'product' => $product,
                'quantity' => $quantity,
                'subtotal' => $product->getPrice() * $quantity,
            ];
        }

        return $items;
    }

    public function getTotal(): int
    {
        return array_sum(array_column($this->getItems(), 'subtotal'));
    }

    public function getCount(): int
    {
        return array_sum($this->getQuantities());
    }

    public function clear(): void
    {
        $this->getSession()->remove(self::SESSION_KEY);
    }

    private function setQuantity(int $productId, int $quantity): void
    {
        $quantities = $this->getQuantities();

        if ($quantity > 0) {
            $quantities[$productId] = $quantity;
        } else {
            unset($quantities[$productId]);
        }

        $this->getSession()->set(self::SESSION_KEY, $quantities);
    }

    private function getQuantities(): array
    {
        return $this->getSession()->get(self::SESSION_KEY, []);
    }

    private function getSession(): SessionInterface
    {
        return $this->requestStack->getSession();
    }
}
