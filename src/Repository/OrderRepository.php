<?php

namespace App\Repository;

use App\Entity\Order;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    public function findPage(?User $user, int $page, int $perPage): Paginator
    {
        $queryBuilder = $this->createQueryBuilder('o')
            ->addSelect('u')
            ->join('o.user', 'u')
            ->orderBy('o.id', 'DESC')
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);

        if ($user) {
            $queryBuilder
                ->andWhere('o.user = :user')
                ->setParameter('user', $user);
        }

        return new Paginator($queryBuilder);
    }
}
