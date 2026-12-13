<?php

declare(strict_types=1);

namespace App\Infrastructure\DataFixtures;

use App\Entity\Book\Work\WorkType;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Persistence\ObjectManager;
use Override;

/**
 * @api
 */
final class WorkTypeDataLoader extends Fixture
{
    #[Override]
    public function load(ObjectManager $manager): void
    {
        $workTypeRepository = $manager->getRepository(WorkType::class);
        foreach ($this->types() as $type) {
            if ($workTypeRepository->findBy(['label' => $type->label])) {
                continue;
            }

            $manager->persist($type);
        }
        $manager->flush();
    }

    /**
     * @return array<WorkType>
     */
    private function types(): array
    {
        $a = json_decode(<<<'EOD'
        [
          {
            "id": 13,
            "label": "Fiction",
            "description": "Literary work portraying individuals or events that are imaginary, though it may be based on a true story or situation.",
            "parent_id": null
          },
          {
            "id": 8,
            "label": "Non-fiction",
            "description": "Prose work that is not fiction.",
            "parent_id": null
          },
          {
            "id": 4,
            "label": "Poem",
            "description": "A work of poetry; a non-prosaic composition that uses stylistic and rhythmic qualities of language to evoke meanings in addition to, or in place of, ostensible meaning. Poetry is very variable and particularly difficult to define; generally any work described as poetry should be considered of the poem work type.",
            "parent_id": null
          },
          {
            "id": 3,
            "label": "Epic",
            "description": "Long narrative poem in which a heroic protagonist engages in an action of great mythic or historical significance.",
            "parent_id": 4
          },
          {
            "id": 27,
            "label": "Sonnet",
            "description": "A 14-line poem with a variable rhyme scheme originating in Italy, and originally consisting of two quatrains and two tercets. Traditionally, a volta occurs between the eighth and ninth lines (or before the final couplet in the Shakespearean sonnet).",
            "parent_id": 4
          },
          {
            "id": 28,
            "label": "Ballad",
            "description": "Short narrative poem in rhythmic verse suitable for singing, often in quatrains and rhyming the second and fourth lines.",
            "parent_id": 4
          },
          {
            "id": 29,
            "label": "Haiku",
            "description": "Originally, a traditional short Japanese poetic form with a 5-7-5 phonetic units pattern, now adapted in different ways in other languages.",
            "parent_id": 4
          },
          {
            "id": 30,
            "label": "Villanelle",
            "description": "Poetic composition consisting of nineteen lines: five tercets followed by a quatrain, with the first and third lines of the first stanza repeating alternately in the following stanzas, forming refrains, and as the final two lines of the final quatrain.",
            "parent_id": 4
          },
          {
            "id": 61,
            "label": "Lyrics",
            "description": "Lyrics are the words that make up a song (or other vocal music).",
            "parent_id": 4
          },
          {
            "id": 31,
            "label": "Stage play",
            "description": "Work in prose or verse consisting mostly of dialogue and intended to be performed by actors on a stage.",
            "parent_id": 5
          },
          {
            "id": 32,
            "label": "Screenplay",
            "description": "Text that provides the basis for a film production. Besides the dialogue spoken by the characters, screenplays usually also include a shot-by-shot outline of the film’s action.",
            "parent_id": 5
          },
          {
            "id": 43,
            "label": "Opinion piece",
            "description": "Alias: op-ed. Article expressing the author’s opinion about a subject.",
            "parent_id": 6
          },
          {
            "id": 44,
            "label": "Editorial",
            "description": "Article, often unsigned, expressing the opinion of the editors or publishers.",
            "parent_id": 6
          },
          {
            "id": 45,
            "label": "News article",
            "description": "Article relating current or recent news.",
            "parent_id": 6
          },
          {
            "id": 46,
            "label": "Review",
            "description": "Critical evaluation of an artistic work, performance, or product.",
            "parent_id": 6
          },
          {
            "id": 47,
            "label": "Interview",
            "description": "The reproduction of a series of questions posed by a member of the press and the answers given by the person being interviewed.",
            "parent_id": 6
          },
          {
            "id": 17,
            "label": "Introductory text",
            "description": "Text that precedes the main work and offers some sort of introduction to it.",
            "parent_id": 8
          },
          {
            "id": 18,
            "label": "Conclusion",
            "description": "Text placed after the main work and offering a conclusion to the book.",
            "parent_id": 8
          },
          {
            "id": 19,
            "label": "Letter",
            "description": "Written message addressed to a person or organization. This work type should be used for real (not fictional) letters only. (Epistolary novels are novels and should not be split into individual letters.)",
            "parent_id": 8
          },
          {
            "id": 20,
            "label": "Essay",
            "description": "Piece of writing in which the author develops their own argument on some subject.",
            "parent_id": 8
          },
          {
            "id": 21,
            "label": "Speech",
            "description": "Address delivered to an audience (the written work being the text meant to read or the transcript of such as address).",
            "parent_id": 8
          },
          {
            "id": 22,
            "label": "Scientific literature",
            "description": "Scholarly work containing firsthand reports of research, often reviewed by experts (primary literature), or synthesizing and condensing what is known on specific topics (secondary literature).",
            "parent_id": 8
          },
          {
            "id": 6,
            "label": "Periodical article",
            "description": "Article typically published in periodical publications, such as newspapers and magazines.",
            "parent_id": 8
          },
          {
            "id": 23,
            "label": "Biographical literature",
            "description": "Work describing a real person’s life.",
            "parent_id": 8
          },
          {
            "id": 24,
            "label": "Reference work",
            "description": "Informative work intended for consultation rather than consecutive reading.",
            "parent_id": 8
          },
          {
            "id": 25,
            "label": "Legal instrument",
            "description": "A formal written legal document.",
            "parent_id": 8
          },
          {
            "id": 26,
            "label": "Recipe",
            "description": "A set of instructions for making a dish of prepared food. Recipes are generally preceded by the list of necessary ingredients.",
            "parent_id": 8
          },
          {
            "id": 14,
            "label": "Short-form fiction",
            "description": "Prose narrative of limited complexity and length, too short to be considered a novel.",
            "parent_id": 13
          },
          {
            "id": 1,
            "label": "Novel",
            "description": "Prose narrative of considerable length and a certain complexity.",
            "parent_id": 13
          },
          {
            "id": 5,
            "label": "Play",
            "description": "Work consisting mostly of dialogue and intended to be performed by actors.",
            "parent_id": 13
          },
          {
            "id": 15,
            "label": "Comics/manga/sequential art",
            "description": "Sequence of panels of images, usually including textual devices such as speech balloons, captions, and onomatopoeia to indicate dialogue, narration, and sound effects.",
            "parent_id": 13
          },
          {
            "id": 16,
            "label": "Picture book story",
            "description": "A story, generally for young children, with many pictures and a simple narrative. Books consisting of such stories are called picture books.",
            "parent_id": 13
          },
          {
            "id": 2,
            "label": "Short Story",
            "description": "Prose narrative that is shorter than a novel or novella and that usually deals with only a few characters.",
            "parent_id": 14
          },
          {
            "id": 12,
            "label": "Novella",
            "description": "Prose narrative whose length is shorter and less complex than most novels, but longer and more complex than most short stories.",
            "parent_id": 14
          },
          {
            "id": 33,
            "label": "Comic strip",
            "description": "A series of comics panels designed in a narrative or chronological order.",
            "parent_id": 15
          },
          {
            "id": 34,
            "label": "Yonkoma",
            "description": "Alias: 4-koma. Comic strip consisting of four panels of the same size arranged vertically.",
            "parent_id": 15
          },
          {
            "id": 35,
            "label": "Comics story",
            "description": "Multiple-page work consisting of comics panels, usually in chronological order, that tells a story. Comics stories are typically published in comic books, which can contain multiple stories.",
            "parent_id": 15
          },
          {
            "id": 36,
            "label": "Graphic novel",
            "description": "Long-form, generally book-length, comics story.",
            "parent_id": 15
          },
          {
            "id": 11,
            "label": "Introduction",
            "description": "Preliminary explanation preceding the main work.",
            "parent_id": 17
          },
          {
            "id": 37,
            "label": "Foreword",
            "description": "Preliminary text, generally written someone other than the author, introducing the work or the author.",
            "parent_id": 17
          },
          {
            "id": 38,
            "label": "Preface",
            "description": "Introductory text, generally written by the author of the main work.",
            "parent_id": 17
          },
          {
            "id": 39,
            "label": "Afterword",
            "description": "Text placed after the main work providing enriching comment, such as how the book came into being or the work’s historical or cultural context.",
            "parent_id": 18
          },
          {
            "id": 40,
            "label": "Postface",
            "description": "Brief article or explanatory information placed at the end of a book.",
            "parent_id": 18
          },
          {
            "id": 41,
            "label": "Epistle",
            "description": "Letter, generally didactic and elegant in style, often addressed to a group of people.",
            "parent_id": 19
          },
          {
            "id": 42,
            "label": "Sermon",
            "description": "A religious discourse delivered by a preacher, generally based on a text of scripture and as part of a worship service.",
            "parent_id": 21
          },
          {
            "id": 7,
            "label": "Scientific Paper",
            "description": "Aliases: research paper, research article. Original full-length manuscript the results of scholarly research in a scientific discipline.",
            "parent_id": 22
          },
          {
            "id": 48,
            "label": "Biography",
            "description": "Work describing a real person’s life in detail.",
            "parent_id": 23
          },
          {
            "id": 49,
            "label": "Autobiography",
            "description": "Biography written by the subject themselves.",
            "parent_id": 23
          },
          {
            "id": 50,
            "label": "Memoir",
            "description": "Autobiographical work distinguished from autobiography by its narrow focus, generally retelling only a specific part of a person’s life.",
            "parent_id": 23
          },
          {
            "id": 51,
            "label": "Diary",
            "description": "A record of events in one’s life, consisting of daily autobiographical entries. Although there are exceptions, diaries are generally written as personal records with no intention of publication, but notable diaries are sometimes published.",
            "parent_id": 23
          },
          {
            "id": 52,
            "label": "Dictionary",
            "description": "Lists lexemes and their meanings in the same or in a different language. A dictionary may also provide additional information about the lexemes, such as their pronunciation, grammatical forms and functions, etymologies, and variant spellings.",
            "parent_id": 24
          },
          {
            "id": 53,
            "label": "Encyclopedia",
            "description": "Aliases: encyclopædia, encyclopaedia. Work providing extensive information on all branches of knowledge arranged into articles or entries.",
            "parent_id": 24
          },
          {
            "id": 54,
            "label": "Thesaurus",
            "description": "Work that arranges works according to their meaning, or simply lists their synonyms.",
            "parent_id": 24
          },
          {
            "id": 55,
            "label": "Petrarchan sonnet",
            "description": "Alias: Italian sonnet. Original form of the sonnet with two quatrains and two tercets, which can be joined in an octave and a sextet.",
            "parent_id": 27
          },
          {
            "id": 56,
            "label": "Shakespearean sonnet",
            "description": "Alias: English sonnet. English variant, with three quatrains followed by a final couplet. The three quatrains can be joined into a stanza.",
            "parent_id": 27
          },
          {
            "id": 57,
            "label": "Blank verse",
            "description": "Poetic composition that does not rhyme but follows a regular meter. In English, this is almost always iambic pentameter.",
            "parent_id": 28
          },
          {
            "id": 58,
            "label": "Limerick",
            "description": "Poetic composition consisting of five lines of chiefly anapestic verse, the third and fourth lines of two metrical feet and in the others of three feet, rhyming aabba. Limericks are often humorous, nonsensical, and sometimes lewd.",
            "parent_id": 28
          },
          {
            "id": 59,
            "label": "Japanese haiku",
            "description": "Traditional Japanese poetic form consisting of three phrases composed of seventeen on (phonetic units) in a 5-7-5 pattern which include a kireji (“cutting word”), and a kigo (seasonal reference).",
            "parent_id": 29
          },
          {
            "id": 60,
            "label": "Non-Japanese haiku",
            "description": "Adaptation of the haiku form into other languages, sometimes the 5-7-5 on pattern is interpreted as three lines of five, seven and five syllables, although this is not required. Short, concise and impressionistic wording is generally seen as an essential feature, and other haiku characteristics may be ignored or adapted in different ways.",
            "parent_id": 29
          }
        ]
        EOD
        );

        /** @var array<int, WorkType> $types */
        $types = [];
        foreach ($a as $obj) {
            $type = new WorkType();
            $type->label = $obj->label;
            $type->description = $obj->description;
            $type->children = new ArrayCollection();
            $types[$obj->id] = $type;
        }

        $top = [];
        foreach ($a as $obj) {
            $id = $obj->id;
            $parentId = $obj->parent_id;

            if ($parentId === null) {
                $top[] = $types[$id];
            } else {
                $types[$id]->parent = $types[$parentId];
                $types[$parentId]->children->add($types[$id]);
            }
        }

        return $top;
    }
}
