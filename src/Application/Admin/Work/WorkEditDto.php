<?php

declare(strict_types=1);

namespace App\Application\Admin\Work;

use App\Entity\Book\Work;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/** @extends AbstractType<Work> */
final class WorkEditDto extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('name', TextType::class, [
            'property_path' => 'aliasSet.primaryAlias.name',
            'empty_data' => '',
            'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 255)],
            'attr' => ['maxlength' => 255, 'autofocus' => true],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Work::class,
            'csrf_token_id' => 'catalogue_work',
        ]);
    }
}
