<?php

declare(strict_types=1);

namespace App\Application\Admin\Facility;

use App\Entity\FacilityType;
use DateTimeImmutable;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Attribute\AsFormType;
use Symfony\Component\Form\Attribute\FormField;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * @template-extends FormType<CreateFacilityDto>
 */
#[AsFormType]
class CreateFacilityDto extends FormType
{
    private const array DATE_OPTIONS = [
        'widget' => 'single_text',
        'input' => 'datetime_immutable',
    ];

    #[FormField(TextType::class)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public ?string $name = null;

    #[FormField(IntegerType::class)]
    #[Assert\NotNull]
    #[Assert\Positive]
    public ?int $capacity = null;

    #[FormField(EntityType::class, [
        'class' => FacilityType::class,
        'choice_label' => 'name',
        'placeholder' => 'Select a facility type',
    ])]
    #[Assert\NotNull]
    public ?FacilityType $type = null;

    #[FormField(TextareaType::class, ['required' => false])]
    #[Assert\Length(max: 255)]
    public ?string $description = null;

    #[FormField(DateType::class, self::DATE_OPTIONS + ['label' => 'Week start (Monday)'])]
    #[Assert\NotNull]
    public ?DateTimeImmutable $weekStart = null;

    #[FormField(IntegerType::class)]
    #[Assert\NotNull]
    #[Assert\Positive]
    public ?int $repeatWeeks = 1;

    /** @var array<string, array{opensAt: ?DateTimeImmutable, closesAt: ?DateTimeImmutable}> */
    #[FormField(CollectionType::class, [
        'entry_type' => CollectionType::class,
        'help' => 'Leave both times blank for a closed day.',
        'entry_options' => [
            'entry_type' => TimeType::class,
            'entry_options' => ['widget' => 'single_text', 'input' => 'datetime_immutable', 'required' => false],
        ],
    ])]
    public array $operatingHours = [];

    /** @var list<DateTimeImmutable> */
    #[FormField(CollectionType::class, [
        'entry_type' => DateType::class,
        'entry_options' => self::DATE_OPTIONS + ['required' => false, 'label' => false],
        'allow_add' => true,
        'allow_delete' => true,
        'delete_empty' => true,
        'keep_as_list' => true,
    ])]
    public array $excludedDates = [];

    public function __construct()
    {
        $this->operatingHours = array_fill_keys(
            ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
            ['opensAt' => null, 'closesAt' => null],
        );
    }

    #[Assert\Callback]
    public function validateHours(ExecutionContextInterface $context): void
    {
        if ($this->weekStart !== null && $this->weekStart->format('N') !== '1') {
            $context->buildViolation('Select a Monday.')
                ->atPath('weekStart')
                ->addViolation();
        }

        foreach ($this->operatingHours as $day => ['opensAt' => $open, 'closesAt' => $close]) {
            if (($open === null) !== ($close === null)
                || ($open !== null && $close !== null && $close <= $open)) {
                $context->buildViolation('Enter both times, with closing after opening.')
                    ->atPath("operatingHours[$day][closesAt]")
                    ->addViolation();
            }
        }
    }

}
