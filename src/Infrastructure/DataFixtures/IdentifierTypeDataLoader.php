<?php

declare(strict_types=1);

namespace App\Infrastructure\DataFixtures;

use App\Entity\Book\Identifier\AuthorIdentifierType;
use App\Entity\Book\Identifier\EditionIdentifierType;
use App\Entity\Book\Identifier\IdentifierType;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Override;

/**
 * @api
 */
final class IdentifierTypeDataLoader extends Fixture
{
    #[Override]
    public function load(ObjectManager $manager): void
    {
        $identifierTypeRepository = $manager->getRepository(IdentifierType::class);
        foreach (array_merge($this->authorIdentifierTypes(), $this->editionIdentifierType()) as $identifierType) {
            if ($identifierTypeRepository->findOneBy(['label' => $identifierType->label])) {
                continue;
            }
            $manager->persist($identifierType);
        }
        $manager->flush();
    }

    /**
     * @return array<AuthorIdentifierType>
     */
    private function authorIdentifierTypes(): array
    {
        $a = json_decode(<<<'EOD'
        [
          {
            "id": 12,
            "label": "VIAF",
            "description": "The VIAF ID corresponding to an Author.",
            "detection_regex": "viaf\\.org/viaf/(\\d+)",
            "validation_regex": "^(\\d+)$",
            "display_template": "https://viaf.org/viaf/{value}",
            "entity_type": "Author"
          },
          {
            "id": 13,
            "label": "ISNI",
            "description": "The ISNI ID corresponding to an Author.",
            "detection_regex": "isni\\.org\\/(?:isni\\/)?((?:\\d ?){15}[X\\d])",
            "validation_regex": "^((?:\\d ?){15}[X\\d])$",
            "display_template": "http://www.isni.org/{value}",
            "entity_type": "Author"
          },
          {
            "id": 15,
            "label": "LibraryThing Author",
            "description": "The LibraryThing author ID corresponding to an Author.",
            "detection_regex": "librarything\\.com\\/author\\/(\\S+)",
            "validation_regex": "(\\S+)$",
            "display_template": "https://www.librarything.com/author/{value}",
            "entity_type": "Author"
          },
          {
            "id": 18,
            "label": "Wikidata ID",
            "description": "The ID for the Wikidata page corresponding to an Author.",
            "detection_regex": "wikidata\\.org/wiki/(?:Special:\\w*\\/)?(Q\\d+)",
            "validation_regex": "^Q\\d+$",
            "display_template": "https://www.wikidata.org/wiki/{value}",
            "entity_type": "Author"
          },
          {
            "id": 23,
            "label": "OpenLibrary Author ID",
            "description": "The ID for an OpenLibrary Author corresponding to an Author.",
            "detection_regex": "openlibrary\\.org\\/(?:authors|works)\\/(OL\\d+?A)",
            "validation_regex": "OL\\d+?A$",
            "display_template": "https://www.openlibrary.org/authors/{value}",
            "entity_type": "Author"
          },
          {
            "id": 25,
            "label": "ORCID",
            "description": "Open Researcher and Contributor ID corresponding to an Author",
            "detection_regex": "(?:ORCID:\\s?|(?:https?:\\/\\/)?orcid\\.org\\/)?((?:\\d{4}-){3}\\d{3}[\\dX])",
            "validation_regex": "^(?:\\d{4}-){3}\\d{3}[\\dX]$",
            "display_template": "https://www.orcid.org/{value}",
            "entity_type": "Author"
          },
          {
            "id": 27,
            "label": "Goodreads Author ID",
            "description": "Goodreads author ID that corresponds to an Author",
            "detection_regex": "goodreads\\.com\\/author\\/show\\/(\\d+)(?:[-.]\\w+)?",
            "validation_regex": "^[1-9]\\d*$",
            "display_template": "https://www.goodreads.com/author/show/{value}",
            "entity_type": "Author"
          }
        ]
        EOD
        );
        return array_map(function ($obj): AuthorIdentifierType {
            $type = new AuthorIdentifierType();
            $type->label = $obj->label;
            $type->description = $obj->description;
            $type->detectionRegex = $obj->detection_regex;
            $type->validationRegex = $obj->validation_regex;
            $type->partialLink = $obj->display_template;
            return $type;
        }, $a);
    }

    /**
     * @return array<EditionIdentifierType>
     */
    private function editionIdentifierType(): array
    {
        $a = json_decode(<<<'EOD'
        [
          {
            "id": 4,
            "label": "Wikidata Edition ID",
            "description": "The Wikidata ID for a specific edition, corresponding to an Edition.",
            "detection_regex": "wikidata\\.org/wiki/(?:Special:\\w*\\/)?(Q\\d+)",
            "validation_regex": "^Q\\d+$",
            "display_template": "https://www.wikidata.org/wiki/{value}",
            "entity_type": "Edition"
          },
          {
            "id": 5,
            "label": "Amazon ASIN",
            "description": "The Amazon ASIN corresponding to an Edition.",
            "detection_regex": "amazon\\..*?/(?:\\..*?/)*?(B\\d{2}\\w{7}|\\d{9}[X\\d])",
            "validation_regex": "^(?:B\\d{2}\\w{7}|\\d{9}[X\\d])$",
            "display_template": "https://www.amazon.com/dp/{value}",
            "entity_type": "Edition"
          },
          {
            "id": 6,
            "label": "OpenLibrary Book ID",
            "description": "The ID for an OpenLibrary Book corresponding to an Edition.",
            "detection_regex": "openlibrary\\.org/books/(OL\\d+?M)",
            "validation_regex": "^OL\\d+?M$",
            "display_template": "https://openlibrary.org/books/{value}",
            "entity_type": "Edition"
          },
          {
            "id": 9,
            "label": "ISBN-13",
            "description": "The ISBN-13 for an Edition.",
            "detection_regex": "^(?:ISBN(?:-13)?:? )?((?=[0-9]{13}$|(?=(?:[0-9]+[- ]){1,4})[- 0-9]{14,17}$)97[89][- ]?[0-9]{1,5}[- ]?[0-9]+[- ]?[0-9]+[- ]?[0-9])$",
            "validation_regex": "^(?=[0-9]{13}$|(?=(?:[0-9]+[- ]){1,4})[- 0-9]{14,17}$)97[89][- ]?[0-9]{1,5}[- ]?[0-9]+[- ]?[0-9]+[- ]?[0-9]$",
            "display_template": "https://isbnsearch.org/isbn/{value}",
            "entity_type": "Edition"
          },
          {
            "id": 10,
            "label": "ISBN-10",
            "description": "The ISBN-10 for an Edition.",
            "detection_regex": "^(?:ISBN(?:-10)?:? )?((?=[0-9X]{10}$|(?=(?:[0-9]+[- ]){3})[- 0-9X]{13}$)[0-9]{1,5}[- ]?[0-9]+[- ]?[0-9]+[- ]?[0-9X])$",
            "validation_regex": "^(?=[0-9X]{10}$|(?=(?:[0-9]+[- ]){3})[- 0-9X]{13}$)[0-9]{1,5}[- ]?[0-9]+[- ]?[0-9]+[- ]?[0-9X]$",
            "display_template": "https://isbnsearch.org/isbn/{value}",
            "entity_type": "Edition"
          },
          {
            "id": 11,
            "label": "Barcode",
            "description": "The barcode for an Edition.",
            "detection_regex": null,
            "validation_regex": "^((?:\\d-?){11,12}[X\\d])$",
            "display_template": "https://www.barcodelookup.com/{value}",
            "entity_type": "Edition"
          },
          {
            "id": 22,
            "label": "Archive.org ID",
            "description": "The ID for an archive.org text corresponding to an Edition",
            "detection_regex": "archive\\.org\\/details\\/(\\S+)",
            "validation_regex": "\\S+$",
            "display_template": "https://www.archive.org/details/{value}",
            "entity_type": "Edition"
          },
          {
            "id": 24,
            "label": "LCCN (Library of Congress Control Number)",
            "description": "The Library of Congress Control Number corresponding to an Edition",
            "detection_regex": "lccn\\.loc\\.gov\\/([a-zA-Z]{0,3}\\d{6,10})",
            "validation_regex": "^[a-zA-Z]{0,3}\\d{6,10}$",
            "display_template": "https://lccn.loc.gov/{value}",
            "entity_type": "Edition"
          },
          {
            "id": 26,
            "label": "OCN/Worldcat ID",
            "description": "OCLC Control Number corresponding to an Edition",
            "detection_regex": "worldcat\\.org\\/title\\/.+\\/oclc\\/(\\d+)",
            "validation_regex": "^[1-9]\\d*$",
            "display_template": "https://www.worldcat.org/oclc/{value}",
            "entity_type": "Edition"
          },
          {
            "id": 28,
            "label": "Goodreads Book ID",
            "description": "Goodreads book ID that corresponds to an Edition",
            "detection_regex": "goodreads\\.com\\/book\\/show\\/(\\d+)(?:[-.]\\S+)?",
            "validation_regex": "^[1-9]\\d*$",
            "display_template": "https://www.goodreads.com/book/show/{value}",
            "entity_type": "Edition"
          }
        ]
        EOD
        );
        return array_map(function ($obj): EditionIdentifierType {
            $type = new EditionIdentifierType();
            $type->label = $obj->label;
            $type->description = $obj->description;
            $type->detectionRegex = $obj->detection_regex;
            $type->validationRegex = $obj->validation_regex;
            $type->partialLink = $obj->display_template;
            return $type;
        }, $a);
    }
}
