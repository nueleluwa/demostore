<?php

namespace App\Twig;

use App\Service\CartService;
use Twig\Attribute\AsTwigFunction;

class CartExtension
{
    public function __construct(private CartService $cartService)
    {
    }

    #[AsTwigFunction('cart_count')]
    public function getCartCount(): int
    {
        return $this->cartService->getCount();
    }
}
