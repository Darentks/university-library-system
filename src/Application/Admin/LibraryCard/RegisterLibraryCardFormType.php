<?php

declare(strict_types=1);

namespace App\Application\Admin\LibraryCard;

use App\Entity\User;
use Override;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * @template-extends AbstractType<array{user: User, cardHolderName: string}>
 */
final class RegisterLibraryCardFormType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('user', EntityType::class, [
                'class' => User::class,
                'choices' => $options['users'],
                'choice_label' => static fn (User $user): string => sprintf('#%d · %s (%s)', $user->id, $user->username, $user->email),
                'placeholder' => 'Select a user without a library card',
                'constraints' => [new NotBlank()],
                'attr' => ['class' => 'form-select'],
            ])
            ->add('cardHolderName', TextType::class, [
                'label' => 'Cardholder full name',
                'constraints' => [new NotBlank(), new Length(max: 255)],
                'attr' => ['class' => 'form-control', 'maxlength' => 255, 'autocomplete' => 'name'],
            ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_token_id' => 'register_library_card',
            'users' => [],
        ]);
        $resolver->setAllowedTypes('users', 'array');
    }
}
