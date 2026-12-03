<?php

namespace App\Twig;

use Twig\Attribute\AsTwigFilter;

class MoneyExtension
{
    #[AsTwigFilter('money')]
    public function formatMoney(int $kobo): string
    {
        return '₦' . number_format($kobo / 100, 2);
    }
}
