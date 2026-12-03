<?php

namespace App\Service;

use Doctrine\Persistence\ObjectRepository;
use Symfony\Component\String\Slugger\SluggerInterface;

class SlugService
{
    public function __construct(private SluggerInterface $slugger)
    {
    }

    public function createUniqueSlug(string $name, ObjectRepository $repository, ?int $currentId = null): string
    {
        $base = $this->slugger->slug($name)->lower()->toString();
        $slug = $base;
        $number = 2;

        while (($found = $repository->findOneBy(['slug' => $slug])) && $found->getId() !== $currentId) {
            $slug = $base . $number;
            $number++;
        }

        return $slug;
    }
}
