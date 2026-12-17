<?php

declare(strict_types=1);

namespace MonkeysLegion\Serializer\Tests\Unit;

use DateTimeImmutable;
use InvalidArgumentException;
use JsonException;
use MonkeysLegion\Serializer\Attribute\DateFormat;
use MonkeysLegion\Serializer\Attribute\Groups;
use MonkeysLegion\Serializer\Attribute\Ignore;
use MonkeysLegion\Serializer\Attribute\SerializedName;
use MonkeysLegion\Serializer\Attribute\Type;
use MonkeysLegion\Serializer\Attribute\XmlRoot;
use MonkeysLegion\Serializer\DTO\SerializationContext;
use MonkeysLegion\Serializer\Enum\NamingStrategy;
use MonkeysLegion\Serializer\Serializer;
use PHPUnit\Framework\TestCase;

final class SerializerTest extends TestCase
{
    public function testNormalizesReadonlyDtoUsingConfiguredNames(): void
    {
        $serializer = Serializer::create(NamingStrategy::KebabCase);
        $book = new BookDto('The Little Prince', 'B-12');

        $data = $serializer->normalize($book);
        ksort($data);
        self::assertSame(['book-code' => 'B-12', 'display_title' => 'The Little Prince'], $data);

        self::assertEquals($book, $serializer->denormalize($data, BookDto::class));
    }

    public function testSerializationGroupsKeepUntaggedFieldsAndOmitOtherGroups(): void
    {
        $serializer = Serializer::create();
        $card = new CatalogCardDto();

        $allFields = $serializer->normalize($card);
        self::assertSame('Updated edition', $allFields['editor_note']);

        $publicFields = $serializer->normalize($card, new SerializationContext(groups: ['catalog']));
        ksort($publicFields);
        self::assertSame(['description' => 'Illustrated', 'title' => 'Field Guide'], $publicFields);
    }

    public function testNullFieldsAreExcludedByDefaultAndCanBeIncluded(): void
    {
        $serializer = Serializer::create();
        $card = new CatalogCardDto();

        self::assertArrayNotHasKey('subtitle', $serializer->normalize($card));

        $data = $serializer->normalize($card, new SerializationContext(serializeNulls: true));
        self::assertArrayHasKey('subtitle', $data);
        self::assertNull($data['subtitle']);
        self::assertArrayNotHasKey('draft_label', $data);
    }

    public function testJsonRoundTripRestoresNestedDtoTypedCollectionEnumAndDate(): void
    {
        $serializer = Serializer::create();
        $shelf = new ShelfDto(
            featuredBook: new BookDto('The Little Prince', 'B-12'),
            books: [new BookDto('The Hobbit', 'B-23'), new BookDto('The Secret Garden', 'B-34')],
            state: ShelfState::Open,
            openedAt: new DateTimeImmutable('2026-03-14T09:15:00+02:00'),
        );

        $expectedJson = <<<'JSON'
            {
                "featured_book": {"display_title": "The Little Prince", "book_code": "B-12"},
                "books": [
                    {"display_title": "The Hobbit", "book_code": "B-23"},
                    {"display_title": "The Secret Garden", "book_code": "B-34"}
                ],
                "state": "open",
                "opened_at": "2026/03/14 09:15:00 +02:00"
            }
            JSON;
        $json = $serializer->toJson($shelf);
        self::assertJsonStringEqualsJsonString($expectedJson, $json);

        $restored = $serializer->fromJson($json, ShelfDto::class);
        self::assertEquals($shelf, $restored);
    }

    public function testJsonListPreservesOrderAndRestoresDtoInstances(): void
    {
        $serializer = Serializer::create();
        $books = [new BookDto('The Hobbit', 'B-23'), new BookDto('The Little Prince', 'B-12')];
        $expectedJson = <<<'JSON'
            [
                {"display_title": "The Hobbit", "book_code": "B-23"},
                {"display_title": "The Little Prince", "book_code": "B-12"}
            ]
            JSON;

        $json = $serializer->serializeList($books);
        self::assertJsonStringEqualsJsonString($expectedJson, $json);
        self::assertEquals($books, $serializer->deserializeList($json, BookDto::class));
    }

    public function testXmlRoundTripHonorsRootNameAndPreservesText(): void
    {
        $serializer = new Serializer(xmlRootTag: 'record');
        $book = new BookDto('Wildflowers & Ferns', 'B-45');
        $xml = $serializer->toXml($book);

        self::assertXmlStringEqualsXmlString(
            '<book><display_title>Wildflowers &amp; Ferns</display_title><book_code>B-45</book_code></book>',
            $xml,
        );
        self::assertEquals($book, $serializer->fromXml($xml, BookDto::class));
    }

    public function testIncompleteJsonThrowsAJsonException(): void
    {
        $this->expectException(JsonException::class);

        Serializer::create()->fromJson('{"display_title":', BookDto::class);
    }

    public function testUnsupportedFormatThrowsAnInvalidArgumentException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported format: yaml');

        Serializer::create()->serialize(new BookDto('The Hobbit', 'B-23'), 'yaml');
    }
}

#[XmlRoot('book')]
final readonly class BookDto
{
    public function __construct(
        #[SerializedName('display_title')]
        public string $title,
        public string $bookCode,
    ) {}
}

final class CatalogCardDto
{
    public string $title = 'Field Guide';

    #[Groups(['catalog'])]
    public string $description = 'Illustrated';

    #[Groups(['editorial'])]
    public string $editorNote = 'Updated edition';

    #[Ignore]
    public string $draftLabel = 'First draft';

    public ?string $subtitle = null;
}

enum ShelfState: string
{
    case Open = 'open';
}

final readonly class ShelfDto
{
    /** @param list<BookDto> $books */
    public function __construct(
        public BookDto $featuredBook,
        #[Type(BookDto::class)]
        public array $books,
        public ShelfState $state,
        #[DateFormat('Y/m/d H:i:s P')]
        public DateTimeImmutable $openedAt,
    ) {}
}
