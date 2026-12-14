<?php

declare(strict_types=1);

namespace App\Application\Admin\Book;

use App\Entity\Book\Edition\EditionFormat;
use App\Entity\Book\Edition\EditionStatus;
use App\Entity\Book\Identifier\EditionIdentifierType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class CatalogueDraft
{
    public function __construct(
        private EntityManagerInterface $em,
        private FormFactoryInterface $forms,
    ) {
    }

    /** @return array{formats: list<EditionFormat>, statuses: list<EditionStatus>, identifierTypes: list<EditionIdentifierType>} */
    public function choices(): array
    {
        return [
            'formats' => $this->em->getRepository(EditionFormat::class)->findBy([], ['label' => 'ASC']),
            'statuses' => $this->em->getRepository(EditionStatus::class)->findBy([], ['label' => 'ASC']),
            'identifierTypes' => $this->em->getRepository(EditionIdentifierType::class)->findBy([], ['label' => 'ASC']),
        ];
    }

    /** @return FormInterface<mixed> */
    public function entryForm(): FormInterface
    {
        return $this->forms->createBuilder(options: ['csrf_token_id' => 'book_catalogue_entry'])
            ->add('name', TextType::class, [
                'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 255)],
                'attr' => ['maxlength' => 255, 'autofocus' => true],
            ])
            ->getForm();
    }
}
