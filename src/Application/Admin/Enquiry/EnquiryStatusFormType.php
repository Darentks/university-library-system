<?php

declare(strict_types=1);

namespace App\Application\Admin\Enquiry;

use App\Entity\Enquiry;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @template-extends AbstractType<Enquiry>
 */
final class EnquiryStatusFormType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('status', ChoiceType::class, [
            'choices' => [
                'New' => 'new',
                'In progress' => 'in progress',
                'Resolved' => 'resolved',
            ],
            'label' => 'Status',
            'attr' => ['class' => 'form-select'],
        ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Enquiry::class,
        ]);
    }
}
