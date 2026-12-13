<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, User|null>
 */
final class UserManagementVoter extends Voter
{
    public const string ADMIN_AREA_ACCESS = 'ADMIN_AREA_ACCESS';
    public const string USER_LIST = 'USER_LIST';
    public const string USER_ADMIN = 'USER_ADMIN';
    public const string USER_VIEW = 'USER_VIEW';
    public const string USER_CREATE = 'USER_CREATE';
    public const string USER_EDIT = 'USER_EDIT';
    public const string USER_CHANGE_ROLE = 'USER_CHANGE_ROLE';
    public const string USER_BLOCK = 'USER_BLOCK';
    public const string USER_RESTORE = 'USER_RESTORE';
    public const string USER_DELETE = 'USER_DELETE';

    /** @return array<string, string> */
    public static function visibleRoleChoices(bool $admin): array
    {
        $choices = ['Student' => User::ROLE_STUDENT, 'Lecturer' => User::ROLE_LECTURER, 'Staff' => User::ROLE_STAFF];
        if ($admin) {
            $choices['Admin'] = User::ROLE_ADMIN;
        }

        return $choices;
    }

    #[\Override]
    protected function supports(string $attribute, mixed $subject): bool
    {
        return match ($attribute) {
            self::ADMIN_AREA_ACCESS, self::USER_LIST, self::USER_ADMIN, self::USER_CREATE => $subject === null,
            self::USER_VIEW, self::USER_EDIT, self::USER_CHANGE_ROLE, self::USER_BLOCK, self::USER_RESTORE, self::USER_DELETE => $subject instanceof User,
            default => false,
        };
    }

    #[\Override]
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $actor = $token->getUser();
        if (!$actor instanceof User || $actor->getDeletedAt() !== null) {
            return false;
        }

        if ($subject instanceof User && !$this->allowsTarget($attribute, $actor, $subject)) {
            return false;
        }

        $roles = $actor->getRoles();
        $isStaff = in_array(User::ROLE_STAFF, $roles, true);
        if (in_array(User::ROLE_ADMIN, $roles, true)) {
            return !$isStaff;
        }

        if (!$isStaff) {
            return false;
        }

        return in_array($attribute, [self::ADMIN_AREA_ACCESS, self::USER_LIST, self::USER_CREATE], true)
            || ($subject instanceof User && $attribute !== self::USER_DELETE && !in_array(User::ROLE_ADMIN, $subject->getRoles(), true));
    }

    /** Limits that apply to every operator, whatever their role. */
    private function allowsTarget(string $attribute, User $actor, User $target): bool
    {
        $isSelf = $actor === $target || ($actor->id !== null && $actor->id === $target->id);

        return match ($attribute) {
            self::USER_EDIT => !$target->isDeleted(),
            // An Admin's role is fixed, including their own. Other Admins may still be blocked or deleted.
            self::USER_CHANGE_ROLE => !$target->isDeleted() && !in_array(User::ROLE_ADMIN, $target->getRoles(), true),
            self::USER_BLOCK => !$target->isDeleted() && !$isSelf,
            self::USER_RESTORE => $target->isDeleted(),
            self::USER_DELETE => !$isSelf,
            default => true,
        };
    }
}
