<?php

declare(strict_types=1);

namespace Torq\PimcoreHelpersBundle\Tests\Service\Normalizer;

use PHPUnit\Framework\TestCase;
use Pimcore\Model\DataObject\Concrete;
use Pimcore\Model\DataObject\Listing;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Torq\PimcoreHelpersBundle\Model\Common\HelperContextBuilder;
use Torq\PimcoreHelpersBundle\Service\Common\FieldFetcher;
use Torq\PimcoreHelpersBundle\Service\Normalizer\DataObjectNormalizer;
use Torq\PimcoreHelpersBundle\Service\Utility\ArrayUtils;
use Torq\PimcoreHelpersBundle\Tests\Support\DescriberTestTrait;

class ObjectNormalizerContextTest extends TestCase
{
    use DescriberTestTrait;

    /** @var array{includeId: bool, includeProperties: bool, excludedFields: string[], excludedFieldTypes: string[]} */
    private array $requestedFields;

    /** The context handed to the normalizer of nested values */
    private array $passedDown;

    protected function setUp(): void
    {
        $this->createDescriber();
    }

    public function testFieldsUseFallbacksWhenNothingIsPassed()
    {
        $this->createNormalizer()->normalize($this->createStub(Concrete::class), 'json');

        $this->assertTrue($this->requestedFields['includeId']);
        $this->assertFalse($this->requestedFields['includeProperties']);
        $this->assertSame([], $this->requestedFields['excludedFields']);
    }

    public function testPassedContextWinsOverFallbacks()
    {
        $passed = HelperContextBuilder::create()->includeId(false)->includeProperties()->toArray();

        $this->createNormalizer()->normalize($this->createStub(Concrete::class), 'json', $passed);

        $this->assertFalse($this->requestedFields['includeId']);
        $this->assertTrue($this->requestedFields['includeProperties']);
    }

    public function testRequiredContextWinsOverPassedContext()
    {
        $passed = HelperContextBuilder::create()->includeId()->excludeFields(['name'])->toArray();

        $this->createNormalizerWhichRequiresNoId()->normalize($this->createStub(Concrete::class), 'json', $passed);

        $this->assertFalse($this->requestedFields['includeId']);
        $this->assertSame(['name'], $this->requestedFields['excludedFields']);
    }

    public function testReverseRelationsAreExcludedUnlessRelationsAreIds()
    {
        $asIds = HelperContextBuilder::create()->relationsAsIds()->toArray();
        $normalizer = $this->createNormalizer();

        $normalizer->normalize($this->createStub(Concrete::class), 'json');
        $excludedByDefault = $this->requestedFields['excludedFieldTypes'];
        $normalizer->normalize($this->createStub(Concrete::class), 'json', $asIds);
        $excludedAsIds = $this->requestedFields['excludedFieldTypes'];

        $this->assertSame(['reverseObjectRelation'], $excludedByDefault);
        $this->assertSame([], $excludedAsIds);
    }

    public function testNestedNormalizersReceiveThePassedContextUnchanged()
    {
        $passed = HelperContextBuilder::create()->withLanguage('en')->toArray();

        $this->createNormalizer()->normalize($this->createStub(Concrete::class), 'json', $passed);

        $this->assertSame($passed, $this->passedDown);
    }

    public function testNestedNormalizersAlsoReceiveTheRequiredContext()
    {
        $passed = HelperContextBuilder::create()->withLanguage('en')->toArray();

        $this->createNormalizerWhichRequiresNoId()->normalize($this->createStub(Concrete::class), 'json', $passed);

        $this->assertSame(
            [HelperContextBuilder::LANGUAGE => 'en', HelperContextBuilder::INCLUDE_ID => false],
            $this->passedDown,
        );
    }

    public function testRequiredContextReachesTheWholeNormalizer()
    {
        $normalizer = new class (...$this->createDependencies()) extends DataObjectNormalizer {
            protected function addRequiredContext(array $context): array
            {
                return HelperContextBuilder::create()->withContext($context)->includeChildren()->toArray();
            }
        };
        $children = $this->createConfiguredStub(Listing::class, ['getData' => []]);
        $object = $this->createConfiguredStub(Concrete::class, ['getChildren' => $children]);

        $normalized = $normalizer->normalize($object, 'json');

        $this->assertArrayHasKey('children', $normalized);
    }

    public function testSubclassCallingToStandardObjectWithItsOwnContextStillGetsTheFallbacks()
    {
        $normalizer = new class (...$this->createDependencies()) extends DataObjectNormalizer {
            public function normalize(mixed $data, ?string $format = null, array $context = []): array
            {
                $ownContext = HelperContextBuilder::create()->excludeFields(['secret'])->toArray();

                return (array) $this->toStandardObject($data, $format, $ownContext);
            }
        };

        $normalizer->normalize($this->createStub(Concrete::class), 'json');

        $this->assertTrue($this->requestedFields['includeId']);
        $this->assertFalse($this->requestedFields['includeProperties']);
        $this->assertSame(['secret'], $this->requestedFields['excludedFields']);
    }

    private function createNormalizer(): DataObjectNormalizer
    {
        return new DataObjectNormalizer(...$this->createDependencies());
    }

    private function createNormalizerWhichRequiresNoId(): DataObjectNormalizer
    {
        return new class (...$this->createDependencies()) extends DataObjectNormalizer {
            protected function addRequiredContext(array $context): array
            {
                return HelperContextBuilder::create()->withContext($context)->includeId(false)->toArray();
            }
        };
    }

    /** Dependencies which record which fields were asked for and what was handed to nested normalizers */
    private function createDependencies(): array
    {
        $objectNormalizer = $this->createStub(NormalizerInterface::class);
        $objectNormalizer->method('normalize')->willReturnCallback(
            function (object $output, ?string $format, array $context) {
                $this->passedDown = $context;
                return (array) $output;
            },
        );
        $fieldFetcher = $this->createStub(FieldFetcher::class);
        $fieldFetcher->method('getFields')->willReturnCallback(
            function (
                object $object,
                bool $includeId,
                bool $includeProperties,
                array $excludedFields,
                ?array $includedFieldTypes,
                array $excludedFieldTypes,
            ) {
                $this->requestedFields = compact(
                    'includeId',
                    'includeProperties',
                    'excludedFields',
                    'excludedFieldTypes',
                );
                return [];
            },
        );

        return [$objectNormalizer, new ArrayUtils(), $fieldFetcher, $this->describer];
    }
}
