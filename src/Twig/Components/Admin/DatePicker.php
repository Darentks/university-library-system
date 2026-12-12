<?php

declare(strict_types=1);

namespace App\Twig\Components\Admin;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent]
class DatePicker
{
    public string $id;
    public string $value;
    public bool $mondayOnly = false;
}
