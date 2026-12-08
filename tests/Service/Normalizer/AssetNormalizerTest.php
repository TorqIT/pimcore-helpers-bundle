<?php

declare(strict_types=1);

namespace Torq\PimcoreHelpersBundle\Tests\Service\Normalizer;

use PHPUnit\Framework\TestCase;
use Pimcore\Model\Asset;
use Pimcore\Model\Asset\Image;
use Pimcore\Model\Asset\Image\ThumbnailInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Torq\PimcoreHelpersBundle\Model\Common\HelperContextBuilder;
use Torq\PimcoreHelpersBundle\Repository\AssetMetadataRepository;
use Torq\PimcoreHelpersBundle\Service\Describer\PimcoreModelDescriber;
use Torq\PimcoreHelpersBundle\Service\Normalizer\AssetNormalizer;
use Torq\PimcoreHelpersBundle\Service\Normalizer\ImageNormalizer;
use Torq\PimcoreHelpersBundle\Service\Utility\ArrayUtils;

class AssetNormalizerTest extends TestCase
{
    private const string FULL_PATH = '/documents/report.pdf';
    private const string THUMBNAIL_PATH = '/documents/image-thumb__1__preview/photo.jpg';

    public function testAssetIsNormalizedToItsFullPathWhenAssetsAreUrls()
    {
        $context = HelperContextBuilder::create()->assetsAsUrls()->toArray();

        $normalized = $this->createNormalizer(AssetNormalizer::class)->normalize($this->createAsset(), 'json', $context);

        $this->assertSame(self::FULL_PATH, $normalized);
    }

    public function testAssetIsNormalizedToItsFileDetailsByDefault()
    {
        $normalized = $this->createNormalizer(AssetNormalizer::class)->normalize($this->createAsset(), 'json');

        $this->assertSame(
            [
                'id' => 7,
                'fullPath' => self::FULL_PATH,
                'fileName' => 'report.pdf',
                'mimeType' => 'application/pdf',
                'fileType' => 'document',
                'fileSize' => '12 KB',
                'metadata' => null,
            ],
            $normalized,
        );
    }

    public function testAssetIsNormalizedToItsFileDetailsWhenAssetsAsUrlsIsDisabled()
    {
        $context = HelperContextBuilder::create()->assetsAsUrls(false)->toArray();

        $normalized = $this->createNormalizer(AssetNormalizer::class)->normalize($this->createAsset(), 'json', $context);

        $this->assertSame(self::FULL_PATH, $normalized['fullPath']);
    }

    public function testImageIsNormalizedToItsThumbnailPathWhenAssetsAreUrls()
    {
        $context = HelperContextBuilder::create()->assetsAsUrls()->useThumbnail('preview')->toArray();

        $normalized = $this->createNormalizer(ImageNormalizer::class)->normalize($this->createImage(), 'json', $context);

        $this->assertSame(self::THUMBNAIL_PATH, $normalized);
    }

    /**
     * @template T of AssetNormalizer
     * @param class-string<T> $class
     * @return T
     */
    private function createNormalizer(string $class): AssetNormalizer
    {
        $objectNormalizer = $this->createStub(NormalizerInterface::class);
        $objectNormalizer->method('normalize')->willReturnCallback(fn(object $output) => (array) $output);

        return new $class(
            $objectNormalizer,
            new ArrayUtils(),
            $this->createConfiguredStub(AssetMetadataRepository::class, ['getForAssetId' => []]),
            new RequestStack(),
            $this->createStub(PimcoreModelDescriber::class),
        );
    }

    private function createAsset(): Asset
    {
        return $this->createConfiguredStub(Asset::class, [
            'getId' => 7,
            'getFullPath' => self::FULL_PATH,
            'getKey' => 'report.pdf',
            'getMimeType' => 'application/pdf',
            'getType' => 'document',
            'getFileSize' => '12 KB',
        ]);
    }

    private function createImage(): Image
    {
        $thumbnail = $this->createConfiguredStub(ThumbnailInterface::class, [
            'getFrontendPath' => self::THUMBNAIL_PATH,
        ]);

        return $this->createConfiguredStub(Image::class, [
            'getFullPath' => '/documents/photo.jpg',
            'getThumbnail' => $thumbnail,
        ]);
    }
}
