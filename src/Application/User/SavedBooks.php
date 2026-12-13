<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Entity\Book;
use App\Entity\User;
use App\Entity\Wishlist;
use App\Entity\WishlistItem;
use Doctrine\DBAL\LockMode;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;

final readonly class SavedBooks
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /** @return list<int> */
    public function editionIds(?User $member): array
    {
        if ($member === null) {
            return [];
        }

        return array_values(array_unique(array_map(
            static fn (array $item): int => (int) $item['edition_id'],
            $this->items($member),
        )));
    }

    public function update(User $member, int $editionId, bool $save): bool
    {
        return $this->em->wrapInTransaction(function () use ($member, $editionId, $save): bool {
            // Serialize changes to a member's wishlist, including its first creation.
            $this->em->lock($member, LockMode::PESSIMISTIC_WRITE);
            $items = $this->items($member, $editionId);

            if (!$save) {
                foreach ($items as $item) {
                    $reference = $this->em->getReference(WishlistItem::class, (int) $item['id']);
                    assert($reference instanceof WishlistItem);
                    $this->em->remove($reference);
                }

                return true;
            }

            if ($items !== []) {
                return true;
            }

            $copy = $this->em->createQueryBuilder()
                ->select('bookCopy')
                ->from(Book::class, 'bookCopy')
                ->join('bookCopy.edition', 'edition')
                ->where('edition.id = :edition')
                ->andWhere('bookCopy.deletedAt IS NULL AND edition.deletedAt IS NULL')
                ->setParameter('edition', $editionId, Types::INTEGER)
                ->orderBy('bookCopy.id', 'ASC')
                ->setMaxResults(1)
                ->getQuery()->getOneOrNullResult();

            if (!$copy instanceof Book) {
                return false;
            }

            $wishlist = $this->em->getRepository(Wishlist::class)->findOneBy(['member' => $member]);
            if ($wishlist === null) {
                $wishlist = new Wishlist();
                $wishlist->member = $member;
                $member->wishlist = $wishlist;
                $this->em->persist($wishlist);
            }

            $item = new WishlistItem();
            $item->book = $copy;
            $wishlist->addItem($item);
            $this->em->persist($item);

            return true;
        });
    }

    /** @return list<array{id: int|string, edition_id: int|string}> */
    private function items(User $member, ?int $editionId = null): array
    {
        // A saved edition can still be identified when its original copy is soft-deleted.
        $query = $this->em->getConnection()->createQueryBuilder()
            ->select('item.id', 'copy.edition_id')
            ->from('wishlist_item', 'item')
            ->innerJoin('item', 'wishlist', 'wishlist', 'wishlist.id = item.wishlist_id')
            ->innerJoin('item', 'book', 'copy', 'copy.id = item.book_id')
            ->where('wishlist.member_id = :member')
            ->setParameter('member', $member->id, Types::INTEGER);

        if ($editionId !== null) {
            $query->andWhere('copy.edition_id = :edition')
                ->setParameter('edition', $editionId, Types::INTEGER);
        }

        return $query->fetchAllAssociative();
    }
}
