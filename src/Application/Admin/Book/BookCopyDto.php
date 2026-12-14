<?php

declare(strict_types=1);

namespace App\Application\Admin\Book;

use App\Entity\Book\BookCondition;
use App\Entity\Book\Edition;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Attribute\AsFormType;
use Symfony\Component\Form\Attribute\FormField;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints as Assert;

/** @extends AbstractType<BookCopyDto> */
#[AsFormType]
final class BookCopyDto extends AbstractType
{
    #[FormField(EntityType::class, [
        'class' => Edition::class,
        'label' => 'Edition',
        'choice_label' => 'aliasSet.primaryAlias.name',
        'choice_lazy' => true,
        'placeholder' => 'Select an edition',
        'invalid_message' => 'Choose an existing edition from the catalogue.',
    ], name: 'editionId')]
    #[Assert\NotNull]
    public ?Edition $edition = null;

    #[FormField(EntityType::class, [
        'class' => BookCondition::class,
        'choice_label' => 'label',
        'placeholder' => 'Select a condition',
    ])]
    #[Assert\NotNull]
    public ?BookCondition $condition = null;

    #[FormField(TextType::class, ['required' => false, 'attr' => ['maxlength' => 255]])]
    #[Assert\Length(max: 255)]
    public ?string $shelfLocation = null;

    #[FormField(TextareaType::class, ['label' => 'Copy notes', 'required' => false, 'attr' => ['rows' => 3, 'maxlength' => 255]])]
    #[Assert\Length(max: 255)]
    public ?string $comment = null;
}
