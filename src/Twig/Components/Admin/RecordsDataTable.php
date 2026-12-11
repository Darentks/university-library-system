<?php

declare(strict_types=1);

namespace App\Twig\Components\Admin;

use Omines\DataTablesBundle\DataTable;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent]
class RecordsDataTable
{
    public string $id = 'table';
    public DataTable $datatable;
    public ?string $createUrl = null;
    public string $createLabel = 'Create';
}
