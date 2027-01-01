<?php

namespace App\Twig;

use App\Repository\CategoryRepository;
use Twig\Attribute\AsTwigFunction;

class CategoryExtension
{
    private ?array $categories = null;

    public function __construct(private CategoryRepository $categoryRepository)
    {
    }

    #[AsTwigFunction('shop_categories')]
    public function getCategories(): array
    {
        return $this->categories ??= $this->categoryRepository->findBy([], ['name' => 'ASC']);
    }
}
