<?php

declare(strict_types=1);

namespace App\Application\Enquiry;

use App\Entity\EnquiryReply;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @template-extends AbstractType<EnquiryReply>
 */
final class EnquiryReplyFormType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('content', TextareaType::class, [
                'label' => 'Message',
                'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 10000)],
                'attr' => ['class' => 'form-control', 'rows' => 4, 'maxlength' => 10000],
            ])
            ->add('image', FileType::class, [
                'label' => 'Supporting image (optional, max 20 MB)',
                'mapped' => false,
                'required' => false,
                'constraints' => [new Assert\Image(
                    maxSize: '20M',
                    mimeTypes: ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp', 'image/avif'],
                )],
                'attr' => [
                    'class' => 'form-control',
                    'accept' => 'image/jpeg,image/png,image/gif,image/webp,image/bmp,image/avif',
                ],
            ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => EnquiryReply::class,
        ]);
    }
}
