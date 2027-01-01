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

abstract class StoreTestCase extends WebTestCase
{
    protected KernelBrowser $client;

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

    protected function logInAs(string $email): void
    {
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => $email]);
        $this->client->loginUser($user);
    }
}
