<?php

declare(strict_types=1);

namespace App\Application\Login\Auth\PasswordReset;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Attribute\AsFormType;
use Symfony\Component\Form\Attribute\FormField;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @template-extends AbstractType<ResetPasswordRequestDto>
 */
#[AsFormType]
final class ResetPasswordRequestDto extends AbstractType
{
    #[FormField(EmailType::class, [
        'attr' => ['autocomplete' => 'email']
    ])]
    #[Assert\NotBlank(message: 'Please enter your email')]
    #[Assert\Email]
    #[Assert\Length(max: 254)]
    public string $email = '';
}
