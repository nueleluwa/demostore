<?php

namespace App\Tests;

use App\DataFixtures\AppFixtures;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

class StoreTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();

        $entityManager->getConfiguration()->setUseSchemaEditorApi(true);
        $connection = $entityManager->getConnection();
        $schemaTool = new SchemaTool($entityManager);
        $connection->executeStatement('PRAGMA foreign_keys = OFF');
        $schemaTool->dropDatabase();
        $schemaTool->createSchema($metadata);
        $connection->executeStatement('PRAGMA foreign_keys = ON');

        $fixtures = new AppFixtures(
            $container->get(UserPasswordHasherInterface::class),
            $container->get(SluggerInterface::class),
        );
        $fixtures->load($entityManager);
    }

    public function testHomePageLoads(): void
    {
        $this->client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'All products');
        $this->assertSelectorCount(6, '.card');
    }

    public function testProductCanBeAddedToCart(): void
    {
        $this->client->request('GET', '/product/ceramic-mug');
        $this->client->submitForm('Add to cart', ['quantity' => 2]);
        $this->client->followRedirect();

        $this->assertSelectorTextContains('.alert-success', 'Ceramic Mug was added to your cart.');
        $this->assertSelectorTextContains('tbody', 'Ceramic Mug');
        $this->assertSelectorTextContains('.navbar .badge', '2');
    }

    public function testNormalUserCannotOpenAdmin(): void
    {
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'user@demo.test']);
        $this->client->loginUser($user);

        $this->client->request('GET', '/admin/product');

        $this->assertResponseStatusCodeSame(403);
    }
}
