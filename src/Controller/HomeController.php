<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    private const PRODUCTS_PER_PAGE = 6;

    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(Request $request, ProductRepository $productRepository, CategoryRepository $categoryRepository): Response
    {
        $category = null;
        $categorySlug = $request->query->getString('category');

        if ($categorySlug !== '') {
            $category = $categoryRepository->findOneBy(['slug' => $categorySlug]);

            if (!$category) {
                throw $this->createNotFoundException('Category not found.');
            }
        }

        $page = max(1, $request->query->getInt('page', 1));
        $search = trim($request->query->getString('q'));
        $products = $productRepository->findPage($category, $search, $page, self::PRODUCTS_PER_PAGE);

        return $this->render('home/index.html.twig', [
            'products' => $products,
            'categories' => $categoryRepository->findBy([], ['name' => 'ASC']),
            'currentCategory' => $category,
            'search' => $search,
            'page' => $page,
            'pageCount' => (int) ceil(count($products) / self::PRODUCTS_PER_PAGE),
        ]);
    }
}
