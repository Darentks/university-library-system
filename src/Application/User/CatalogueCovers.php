<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Entity\Book\Edition;
use App\File\Store\LocalFileStore;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\ORM\EntityManagerInterface;

final readonly class CatalogueCovers
{
    public function __construct(
        private EntityManagerInterface $em,
        private LocalFileStore $files,
    ) {
    }

    /**
     * @param list<int> $editionIds
     * @return array<int, ?string>
     */
    public function forEditions(array $editionIds): array
    {
        if ($editionIds === []) {
            return [];
        }

        $uploads = $this->em->createQueryBuilder()
            ->select('edition.id AS editionId', 'coverFile.path AS storedPath')
            ->from(Edition::class, 'edition')
            ->join('edition.imageSet', 'imageSet')
            ->join('imageSet.files', 'coverFile')
            ->where('edition.id IN (:editionIds)')
            ->andWhere('coverFile.mimetype IN (:imageTypes)')
            ->setParameter('editionIds', $editionIds, ArrayParameterType::INTEGER)
            ->setParameter('imageTypes', ['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif', 'jpg', 'jpeg', 'png', 'webp', 'avif', 'gif'], ArrayParameterType::STRING)
            ->orderBy('coverFile.id', 'ASC')
            ->getQuery()->getArrayResult();

        $covers = [];
        foreach ($uploads as ['editionId' => $editionId, 'storedPath' => $path]) {
            if (preg_match('~^local:(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-][a-zA-Z0-9_.-]*$~D', $path)) {
                $covers[$editionId] ??= $this->files->Resolve($path);
            }
        }

        $editionIds = array_values(array_diff($editionIds, array_keys($covers)));
        foreach ($this->isbnsForEditions($editionIds) as $editionId => $isbn) {
            $covers[$editionId] = 'https://covers.openlibrary.org/b/isbn/'.$isbn.'-M.jpg?default=false';
        }

        return $covers;
    }

    /**
     * @param list<int> $editionIds
     * @return array<int, string>
     */
    public function isbnsForEditions(array $editionIds): array
    {
        if ($editionIds === []) {
            return [];
        }

        $identifiers = $this->em->createQueryBuilder()
            ->select('edition.id AS editionId', 'bookIdentifier.value AS isbn')
            ->from(Edition::class, 'edition')
            ->join('edition.identifierSet', 'identifierSet')
            ->join('identifierSet.identifiers', 'bookIdentifier')
            ->join('bookIdentifier.type', 'identifierType')
            ->where('edition.id IN (:editionIds)')
            ->andWhere('identifierType.label IN (:isbnTypes)')
            ->setParameter('editionIds', $editionIds, ArrayParameterType::INTEGER)
            ->setParameter('isbnTypes', ['ISBN-13', 'ISBN-10'], ArrayParameterType::STRING)
            ->orderBy('identifierType.label', 'DESC')
            ->addOrderBy('bookIdentifier.id', 'ASC')
            ->getQuery()->getArrayResult();

        $isbns = [];
        foreach ($identifiers as ['editionId' => $editionId, 'isbn' => $value]) {
            $isbn = strtoupper(str_replace(['-', ' '], '', $value));
            if (preg_match('/^(?:97[89]\d{10}|\d{9}[\dX])$/D', $isbn)) {
                $isbns[$editionId] ??= $isbn;
            }
        }

        return $isbns;
    }
}
