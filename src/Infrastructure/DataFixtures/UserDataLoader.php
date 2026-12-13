<?php

declare(strict_types=1);

namespace App\Infrastructure\DataFixtures;

use App\Entity\CardRenewal;
use App\Entity\LibraryCard;
use App\Entity\User;
use DateTimeImmutable;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Persistence\ObjectManager;
use Override;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * @api
 */
final class UserDataLoader extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $hasher
    )
    {
    }

    #[Override]
    public function load(ObjectManager $manager): void
    {
        $users = [
            (function () {
                $user = new User();
                $user->username = 'admin';
                $user->email = 'admin@example.com';
                $user->emailVerified = false;
                $user->password = $this->hasher->hashPassword($user, 'password');
                $user->roles = ['ROLE_ADMIN'];
                $user->libraryCard = (function () use ($user) {
                    $card = new LibraryCard();
                    $card->user = $user;
                    $card->cardHolderName = '';
                    $card->renewals = new ArrayCollection([
                        (function() use ($card) {
                            $renewal = new CardRenewal();
                            $renewal->libraryCard = $card;
                            $renewal->expiresAt = new DateTimeImmutable('now +30 day');
                            return $renewal;
                        })()
                    ]);
                    return $card;
                })();
                return $user;
            })()
        ];

        $userRepository = $manager->getRepository(User::class);

        foreach ($users as $user) {
            if ($userRepository->findOneBy(['email' => $user->email]) != null) {
                continue;
            }

            $manager->persist($user);
        }
        $manager->flush();
    }
}
