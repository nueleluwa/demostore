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
                [
                    'Wireless Headphones',
                    'Soft ear cups and a battery that lasts all day. They fold flat, so they slip into a bag without a case.',
                    ['Up to 30 hours on one charge', 'Folds flat for travel', 'Built-in microphone for calls'],
                    2500000,
                    15,
                    'Álvaro Bernal',
                    'https://stocksnap.io/photo/headphones-audio-WM2HLLDW0K',
                ],
                [
                    'Bluetooth Speaker',
                    'A small speaker with a big sound for your room. Pair it with your phone once and it remembers you.',
                    ['Up to 12 hours on one charge', 'Splash resistant', 'Pairs with two phones'],
                    1800000,
                    20,
                    'Matthew Henry',
                    'https://stocksnap.io/photo/pink-bluetooth-ITH1A9090C',
                ],
                [
                    'Smart Watch',
                    'Track your steps and read messages on your wrist. The screen stays clear in bright sun.',
                    ['Step and sleep tracking', 'Shows calls and messages', 'Up to 5 days on one charge'],
                    4200000,
                    8,
                    'One Idea LLC',
                    'https://stocksnap.io/photo/apple-watch-6EMBFCXU0J',
                ],
            ],
            'Clothing' => [
                [
                    'Cotton Shirt',
                    'A light shirt made from pure cotton. It breathes well on hot days and gets softer with each wash.',
                    ['100% cotton', 'Regular fit', 'Machine washable'],
                    750000,
                    40,
                    'Beauty and Fashion',
                    'https://stocksnap.io/photo/glasses-elegant-QAVOAYHX8D',
                ],
                [
                    'Denim Jacket',
                    'A classic blue jacket for cool evenings. The stitching is doubled where jackets usually wear out.',
                    ['Heavy cotton denim', 'Two chest pockets', 'Double-stitched seams'],
                    1950000,
                    12,
                    'Benjamin Voros',
                    'https://stocksnap.io/photo/blue-denim-UMLWILXWPK',
                ],
                [
                    'Running Sneakers',
                    'Comfortable shoes for walking and running. The upper lets air through and the sole grips wet ground.',
                    ['Cushioned sole', 'Breathable upper', 'Grips on wet ground'],
                    3100000,
                    18,
                    'Healthy Living',
                    'https://stocksnap.io/photo/woman-stretch-WPBAJMIYIC',
                ],
            ],
            'Books' => [
                [
                    'Learning PHP',
                    'A friendly first book about PHP. Short chapters take you from your first line of code to a small website.',
                    ['For complete beginners', 'An exercise in every chapter', 'Paperback, 320 pages'],
                    550000,
                    30,
                    'Luca Bravo',
                    'https://stocksnap.io/photo/computer-keyboard-A28WZDTYEY',
                ],
                [
                    'The Art of Cooking',
                    'Simple recipes for busy people. Most use ingredients you can find at any market.',
                    ['80 recipes', 'Most ready in 30 minutes', 'Paperback, 210 pages'],
                    480000,
                    25,
                    'Healthy Living',
                    'https://stocksnap.io/photo/cooking-ingredients-X5CYVCDCDD',
                ],
                [
                    'African Folk Tales',
                    'Short stories to read with your family. Each one is about the right length for bedtime.',
                    ['24 short stories', 'Good for reading aloud', 'Hardback, 160 pages'],
                    390000,
                    35,
                    'Suzy Hazelwood',
                    'https://stocksnap.io/photo/teacup-teacups-TTOEJQHHZ1',
                ],
            ],
            'Homeware' => [
                [
                    'Ceramic Mug',
                    'A strong mug for your morning tea. The wide handle fits a whole hand, even a big one.',
                    ['Holds 350 ml', 'Microwave safe', 'Dishwasher safe'],
                    250000,
                    60,
                    'Healthy Living',
                    'https://stocksnap.io/photo/coffee-pen-2XLHY4WPE8',
                ],
                [
                    'Table Lamp',
                    'Warm light for your desk or bedside. The heavy base keeps it steady on a crowded table.',
                    ['Warm white bulb included', '1.5 metre cable', 'Steady, weighted base'],
                    900000,
                    14,
                    'Eneida Nieves',
                    'https://stocksnap.io/photo/black-lamp-G8H5ZG3PAN',
                ],
                [
                    'Throw Pillow',
                    'A soft pillow that brightens any chair. The cover zips off when it needs a wash.',
                    ['45 by 45 cm', 'Removable, washable cover', 'Inner pillow included'],
                    420000,
                    22,
                    'Kristin Hardwick',
                    'https://stocksnap.io/photo/couch-furniture-TQNWBTLHLY',
                ],
            ],
        ];

        $icons = ['Electronics' => 'headphones', 'Clothing' => 'handbag', 'Books' => 'book', 'Homeware' => 'house-door'];
        $created = [];

        foreach ($catalog as $categoryName => $products) {
            $category = new Category();
            $category->setName($categoryName);
            $category->setSlug($this->slugger->slug($categoryName)->lower());
            $category->setIcon($icons[$categoryName]);
            $manager->persist($category);

            foreach ($products as [$name, $description, $features, $price, $stock, $photographer, $photoUrl]) {
                $slug = $this->slugger->slug($name)->lower();

                $product = new Product();
                $product->setName($name);
                $product->setSlug($slug);
                $product->setDescription($description);
                $product->setFeatures(implode("\n", $features));
                $product->setPrice($price);
                $product->setStock($stock);
                $product->setImageUrl('/images/products/' . $slug . '.webp');
                $product->setPhotographer($photographer);
                $product->setPhotoUrl($photoUrl);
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
