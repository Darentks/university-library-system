<?php

declare(strict_types=1);

namespace App\Twig\Components\User;

use App\Application\User\CartItems;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class CartButton
{
    use DefaultActionTrait;

    #[LiveProp]
    public int $editionId;

    #[LiveProp]
    public string $title;

    #[LiveProp]
    public string $buttonClass = 'btn-outline btn-sm theme-success';

    public bool $unavailable = false;

    public function __construct(private readonly CartItems $cart)
    {
    }

    public function isInCart(): bool
    {
        return $this->cart->contains($this->editionId);
    }

    #[LiveAction]
    public function toggle(#[LiveArg] bool $add): void
    {
        $this->unavailable = !$this->cart->update($this->editionId, $add);
    }
}
