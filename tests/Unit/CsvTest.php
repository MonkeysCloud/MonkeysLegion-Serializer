<?php

declare(strict_types=1);

namespace MonkeysLegion\Serializer\Tests\Unit;

use DateTimeImmutable;
use InvalidArgumentException;
use MonkeysLegion\Serializer\Attribute\DateFormat;
use MonkeysLegion\Serializer\Attribute\Discriminator;
use MonkeysLegion\Serializer\Attribute\Groups;
use MonkeysLegion\Serializer\Attribute\Type;
use MonkeysLegion\Serializer\DTO\SerializationContext;
use MonkeysLegion\Serializer\Encoder\CsvEncoder;
use MonkeysLegion\Serializer\Exception\DeserializationException;
use MonkeysLegion\Serializer\Exception\SerializationException;
use MonkeysLegion\Serializer\Provider\SerializerProvider;
use MonkeysLegion\Serializer\Serializer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CsvTest extends TestCase
{
    public function testObjectsSurviveTheRoundTripWithTheirTypes(): void
    {
        $rows = [
            new CsvRow(1, "Zoë, \"the\"\nfirst", 0.1 + 0.2, true, CsvLevel::High, new DateTimeImmutable('2027-01-02'), 'x', ['a' => [1, 2]], [new CsvTag('t')]),
            new CsvRow(-7, '', 2.0, false, CsvLevel::Low, new DateTimeImmutable('2027-01-03'), null, [], []),
        ];
        $serializer = Serializer::create();
        $csv = $serializer->toCsv($rows);

        self::assertStringStartsWith("id,name,price,active,level,made_on,note,data,tags\n", $csv);
        $read = $serializer->fromCsv($csv, CsvRow::class);
        // The time of day is not in the file.
        self::assertSame($serializer->serializeList($rows), $serializer->serializeList($read));
        self::assertSame(1, $read[0]->id);
        self::assertSame(0.1 + 0.2, $read[0]->price);
        self::assertTrue($read[0]->active);
        self::assertFalse($read[1]->active);
        self::assertSame(CsvLevel::High, $read[0]->level);
        self::assertSame('', $read[1]->name);
        self::assertNull($read[1]->note);
        self::assertInstanceOf(CsvTag::class, $read[0]->tags[0]);
    }

    /** Null values are left out of a row, so the first row does not know all columns. */
    public function testAColumnThatOnlyALaterRowHasIsKept(): void
    {
        $encoder = new CsvEncoder();
        self::assertSame("a,b\n1,\n,2\n", $encoder->encode([['a' => 1], ['b' => 2]]));
    }

    public function testTypedPropertiesOutsideTheConstructorAreConverted(): void
    {
        $read = Serializer::create()->fromCsv("count,ratio,flag\n007,1e3,no\n,,\n", CsvPlain::class);

        self::assertSame([7, 1000.0, false], [$read[0]->count, $read[0]->ratio, $read[0]->flag]);
        // An empty cell leaves the default.
        self::assertSame([5, 0.5, true], [$read[1]->count, $read[1]->ratio, $read[1]->flag]);
    }

    public function testAnEmptyCellForARequiredValueIsRefused(): void
    {
        $this->expectException(DeserializationException::class);
        $this->expectExceptionMessage('$id: expected int, got ""');
        Serializer::create()->fromCsv("id,name\n,x\n", CsvRow::class);
    }

    public function testGroupsChooseTheColumns(): void
    {
        $csv = Serializer::create()->toCsv([new CsvGrouped()], new SerializationContext(groups: ['public']));
        self::assertSame("name\nAda\n", $csv);
    }

    public function testADiscriminatorChoosesTheClass(): void
    {
        $pets = Serializer::create()->fromCsv("type,lives\ncat,7\n", CsvPet::class);
        self::assertInstanceOf(CsvCat::class, $pets[0]);
        self::assertSame(7, $pets[0]->lives);
    }

    public function testOneObject(): void
    {
        $serializer = Serializer::create();
        $csv = $serializer->serialize(new CsvTag('a;b'), 'csv');
        self::assertSame("name\na;b\n", $csv);
        self::assertEquals(new CsvTag('a;b'), $serializer->deserialize($csv, CsvTag::class, 'csv'));

        $this->expectException(DeserializationException::class);
        $this->expectExceptionMessage('expected one CSV row, got 2');
        $serializer->deserialize("name\na\nb\n", CsvTag::class, 'csv');
    }

    public function testEmptyInputAndOutput(): void
    {
        $serializer = Serializer::create();
        self::assertSame('', $serializer->toCsv([]));
        foreach (['', "\r\n", "\u{FEFF}", "name\n"] as $csv) {
            self::assertSame([], $serializer->fromCsv($csv, CsvTag::class));
        }
    }

    /**
     * @param list<array<string, string>> $rows
     */
    #[DataProvider('texts')]
    public function testTextSurvives(array $rows): void
    {
        foreach ([new CsvEncoder(), new CsvEncoder(';', "'", "\r\n", true)] as $encoder) {
            self::assertSame($rows, $encoder->decode($encoder->encode($rows)));
        }
    }

    /**
     * @return iterable<array{list<array<string, string>>}>
     */
    public static function texts(): iterable
    {
        yield 'one empty cell' => [[['a' => ''], ['a' => 'x'], ['a' => '']]];
        yield 'backslashes' => [[['a' => '\\', 'b' => '\\"'], ['a' => '"\\', 'b' => 'c:\\d\\']]];
        yield 'quotes and lines' => [[['a' => "\"a\",;'\r\nb\n", 'b' => "'"], ['a' => '""', 'b' => "''"]]];
        yield 'spaces' => [[['a' => '  x ', 'b' => "\t"]]];
        yield 'other scripts' => [[['ключ' => '猴子 🐒', 'b' => 'é']]];
    }

    public function testFilesFromOtherProgramsAreRead(): void
    {
        $encoder = new CsvEncoder();
        self::assertSame(
            [['id' => '1', 'name' => 'a "b"'], ['id' => '2', 'name' => '']],
            $encoder->decode("\u{FEFF}\"id\", name\r\n1,\"a \"\"b\"\"\"\r\n\r\n2,"),
        );
    }

    #[DataProvider('brokenFiles')]
    public function testABrokenFileIsRefused(string $csv, string $message): void
    {
        $this->expectException(DeserializationException::class);
        $this->expectExceptionMessage($message);
        Serializer::create()->fromCsv($csv, CsvPlain::class);
    }

    /**
     * @return iterable<array{string, string}>
     */
    public static function brokenFiles(): iterable
    {
        yield ["count\n\"1\n2\n", 'a quote that is not closed'];
        yield ["count,ratio\n1,2\n1,2,3\n", 'row 3 has 3 cells, but the header has 2'];
        yield ["count,ratio\n1\n", 'row 2 has 1 cells'];
        yield ["count,count\n1,2\n", 'uses a name twice'];
        yield ["count\n1.5\n", '$count: expected int, got "1.5"'];
        yield ["count\n99999999999999999999\n", 'expected int'];
        yield ["ratio\nabc\n", 'expected float'];
        yield ["flag\nmaybe\n", 'expected bool'];
    }

    public function testFormulasAreOnlyEscapedOnRequest(): void
    {
        $row = ['a' => '=1+1', 'b' => '@x', 'c' => -5, 'd' => '-5', 'e' => 'a=b'];
        self::assertSame("a,b,c,d,e\n=1+1,@x,-5,-5,a=b\n", new CsvEncoder()->encode($row));
        self::assertSame("a,b,c,d,e\n'=1+1,'@x,-5,'-5,a=b\n", new CsvEncoder(escapeFormulas: true)->encode($row));
    }

    public function testAValueThatIsNotARowIsRefused(): void
    {
        $this->expectException(SerializationException::class);
        new CsvEncoder()->encode([[1, 2]]);
    }

    public function testInfinityIsRefused(): void
    {
        $this->expectException(SerializationException::class);
        new CsvEncoder()->encode(['a' => INF]);
    }

    public function testBadSettingsAreRefused(): void
    {
        foreach ([[',,'], [''], ["\n"], ['"', '"'], [',', '"', 'x']] as $settings) {
            try {
                new CsvEncoder(...$settings);
                self::fail('Accepted ' . json_encode($settings));
            } catch (InvalidArgumentException $e) {
                self::assertStringStartsWith('The CSV', $e->getMessage());
            }
        }
    }

    public function testTheProviderReadsTheSettings(): void
    {
        $serializer = SerializerProvider::register(['csv' => [
            'delimiter' => '\t',
            'bom' => 'true',
            'escape_formulas' => 'true',
        ]]);
        $csv = $serializer->toCsv([new CsvPlain()]);
        self::assertSame("\u{FEFF}count\tratio\tflag\n5\t0.5\ttrue\n", $csv);
        self::assertSame("name\n=1\n", SerializerProvider::register()->toCsv([new CsvTag('=1')]));
    }
}

enum CsvLevel: int
{
    case Low = 1;
    case High = 2;
}

final class CsvTag
{
    public function __construct(public readonly string $name) {}
}

final class CsvRow
{
    /**
     * @param array<string, mixed> $data
     * @param list<CsvTag>         $tags
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly float $price,
        public readonly bool $active,
        public readonly CsvLevel $level,
        #[DateFormat('Y-m-d')]
        public readonly DateTimeImmutable $madeOn,
        public readonly ?string $note = null,
        public readonly array $data = [],
        #[Type('list<' . CsvTag::class . '>')]
        public readonly array $tags = [],
    ) {}
}

final class CsvPlain
{
    public int $count = 5;
    public float $ratio = 0.5;
    public bool $flag = true;
}

final class CsvGrouped
{
    public string $name = 'Ada';

    #[Groups(['admin'])]
    public string $salary = '1';
}

#[Discriminator(field: 'type', map: ['cat' => CsvCat::class])]
abstract class CsvPet {}

final class CsvCat extends CsvPet
{
    public int $lives = 9;
}
