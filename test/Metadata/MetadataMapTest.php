<?php

declare(strict_types=1);

namespace MezzioTest\Hal\Metadata;

use Generator;
use Mezzio\Hal\Metadata;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @see MockObject
 */
final class MetadataMapTest extends TestCase
{
    /** @var non-empty-list<class-string<Metadata\AbstractMetadata>> */
    private const METADATA_CLASSES = [
        Metadata\AbstractMetadata::class,
        Metadata\AbstractCollectionMetadata::class,
        Metadata\AbstractResourceMetadata::class,
        Metadata\RouteBasedCollectionMetadata::class,
        Metadata\RouteBasedResourceMetadata::class,
        Metadata\UrlBasedCollectionMetadata::class,
        Metadata\UrlBasedResourceMetadata::class,
    ];

    /** @var Metadata\MetadataMap */
    private $map;

    public function setUp(): void
    {
        $this->map = new Metadata\MetadataMap();
    }

    /**
     * @psalm-return Generator<class-string<Metadata\AbstractMetadata>, array{
     *  0: class-string<Metadata\AbstractMetadata>
     * }>
     */
    public static function validMetadataTypes(): Generator
    {
        foreach (self::METADATA_CLASSES as $class) {
            yield $class => [$class];
        }
    }

    /**
     * @param class-string<Metadata\AbstractMetadata> $class
     * @dataProvider validMetadataTypes
     */
    public function testCanAggregateAnyMetadataType(string $class): void
    {
        $metadata = $this->createMock($class);
        $metadata
            ->method('getClass')
            ->willReturn($class);

        self::assertFalse($this->map->has($class));
        $this->map->add($metadata);
        self::assertTrue($this->map->has($class));
        self::assertSame($metadata, $this->map->get($class));
    }

    public function testAddWillRaiseUndefinedClassExceptionIfClassDoesNotExist(): void
    {
        $metadata = $this->createMock(Metadata\AbstractMetadata::class);
        $metadata
            ->method('getClass')
            ->willReturn('undefined-class');

        $this->expectException(Metadata\Exception\UndefinedClassException::class);
        $this->expectExceptionMessage('undefined-class');
        $this->map->add($metadata);
    }

    public function testAddWillRaiseDuplicateMetadataExceptionWhenDuplicateMetadataEncountered(): void
    {
        $first = $this->createMock(Metadata\AbstractMetadata::class);
        $first
            ->method('getClass')
            ->willReturn(self::class);

        $this->map->add($first);
        self::assertSame($first, $this->map->get(self::class));

        $second = $this->createMock(Metadata\AbstractMetadata::class);
        $second
            ->method('getClass')
            ->willReturn(self::class);

        $this->expectException(Metadata\Exception\DuplicateMetadataException::class);
        $this->expectExceptionMessage(self::class);
        $this->map->add($second);
    }

    public function testGetWilRaiseUndefinedMetadataExceptionIfClassNotPresentInMap(): void
    {
        $this->expectException(Metadata\Exception\UndefinedMetadataException::class);
        $this->expectExceptionMessage(self::class);
        $this->map->get(self::class);
    }
}
