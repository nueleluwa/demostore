<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\Review;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
        private SluggerInterface $slugger,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $users = $this->loadUsers($manager);
        $products = $this->loadProducts($manager);
        $this->loadReviews($manager, $users, $products);

        $manager->flush();
    }

    private function loadUsers(ObjectManager $manager): array
    {
        $users = [
            'admin@demo.test' => ['Store Admin', ['ROLE_ADMIN']],
            'user@demo.test' => ['Tolu', []],
            'ada@demo.test' => ['Ada', []],
        ];

        $created = [];

        foreach ($users as $email => [$displayName, $roles]) {
            $user = new User();
            $user->setEmail($email);
            $user->setDisplayName($displayName);
            $user->setRoles($roles);
            $user->setPassword($this->passwordHasher->hashPassword($user, 'password'));
            $manager->persist($user);
            $created[$email] = $user;
        }

        return $created;
    }

    private function loadProducts(ObjectManager $manager): array
    {
        $catalog = [
            'Electronics' => [
                ['Wireless Headphones', 'Soft ear cups and a battery that lasts all day.', 2500000, 15],
                ['Bluetooth Speaker', 'Small speaker with a big sound for your room.', 1800000, 20],
                ['Smart Watch', 'Track your steps and read messages on your wrist.', 4200000, 8],
            ],
            'Clothing' => [
                ['Cotton Shirt', 'A light shirt made from pure cotton.', 750000, 40],
                ['Denim Jacket', 'A classic blue jacket for cool evenings.', 1950000, 12],
                ['Running Sneakers', 'Comfortable shoes for walking and running.', 3100000, 18],
            ],
            'Books' => [
                ['Learning PHP', 'A friendly first book about PHP.', 550000, 30],
                ['The Art of Cooking', 'Simple recipes for busy people.', 480000, 25],
                ['African Folk Tales', 'Short stories to read with your family.', 390000, 35],
            ],
            'Home' => [
                ['Ceramic Mug', 'A strong mug for your morning tea.', 250000, 60],
                ['Table Lamp', 'Warm light for your desk or bedside.', 900000, 14],
                ['Throw Pillow', 'A soft pillow that brightens any chair.', 420000, 22],
            ],
        ];

        $created = [];

        foreach ($catalog as $categoryName => $products) {
            $category = new Category();
            $category->setName($categoryName);
            $category->setSlug($this->slugger->slug($categoryName)->lower());
            $manager->persist($category);

            foreach ($products as [$name, $description, $price, $stock]) {
                $slug = $this->slugger->slug($name)->lower();

                $product = new Product();
                $product->setName($name);
                $product->setSlug($slug);
                $product->setDescription($description);
                $product->setPrice($price);
                $product->setStock($stock);
                $product->setImageUrl('/images/products/' . $slug . '.svg');
                $product->setCategory($category);
                $manager->persist($product);
                $created[$name] = $product;
            }
        }

        return $created;
    }

    private function loadReviews(ObjectManager $manager, array $users, array $products): void
    {
        $reviews = [
            ['ada@demo.test', 'Ceramic Mug', 5, 'Keeps my tea warm and feels solid in the hand.'],
            ['user@demo.test', 'Wireless Headphones', 4, 'Clear sound. The ear cups get a little warm.'],
            ['ada@demo.test', 'Wireless Headphones', 5, 'The battery easily lasts my whole day.'],
        ];

        foreach ($reviews as [$email, $productName, $rating, $comment]) {
            $review = new Review($products[$productName], $users[$email]);
            $review->setRating($rating);
            $review->setComment($comment);
            $manager->persist($review);
        }
    }
}
