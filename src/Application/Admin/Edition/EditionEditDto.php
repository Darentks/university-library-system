<?php

declare(strict_types=1);

namespace App\Application\Admin\Edition;

use App\Entity\Book\Edition;
use App\Entity\Book\Edition\EditionGroup;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/** @extends AbstractType<Edition> */
final class EditionEditDto extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('name', TextType::class, [
            'property_path' => 'aliasSet.primaryAlias.name',
            'empty_data' => '',
            'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 255)],
            'attr' => ['maxlength' => 255, 'autofocus' => true],
        ]);
        $builder->add('group', EntityType::class, [
            'class' => EditionGroup::class,
            'choice_label' => 'aliasSet.primaryAlias.name',
            'choice_lazy' => true,
            'placeholder' => 'Select an edition group',
            'query_builder' => static fn (EntityRepository $repository): QueryBuilder => $repository
                ->createQueryBuilder('editionGroup')
                ->where('editionGroup.deletedAt IS NULL'),
            'setter' => static function (Edition $edition, ?EditionGroup $group): void {
                if (null !== $group) {
                    $edition->group = $group;
                }
            },
            'invalid_message' => 'Choose an existing edition group.',
            'constraints' => [new Assert\NotNull(message: 'Choose an existing edition group.')],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Edition::class,
            'csrf_token_id' => 'catalogue_edition',
        ]);
    }
}
