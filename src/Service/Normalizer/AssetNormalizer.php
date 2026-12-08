<?php

namespace Torq\PimcoreHelpersBundle\Service\Normalizer;

use ArrayObject;
use Nelmio\ApiDocBundle\Model\Model;
use Nelmio\ApiDocBundle\OpenApiPhp\Util;
use OpenApi\Annotations\Schema;
use Pimcore\Model\Asset;
use stdClass;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Torq\PimcoreHelpersBundle\Model\Asset\AssetMetadata;
use Torq\PimcoreHelpersBundle\Model\Common\HelperContextBuilder;
use Torq\PimcoreHelpersBundle\Repository\AssetMetadataRepository;
use Torq\PimcoreHelpersBundle\Service\Describer\PimcoreModelDescriber;
use Torq\PimcoreHelpersBundle\Service\Utility\ArrayUtils;

#[AsAlias('torq.normalizer.asset', public: true)]
#[Autoconfigure(tags: [['name' => 'serializer.normalizer', 'priority' => -2]])]
class AssetNormalizer implements DescribingNormalizerInterface
{
    use PimcoreModelSupportTrait;

    public function __construct(
        #[Autowire(service: 'serializer.normalizer.object')] protected NormalizerInterface $normalizer,
        protected ArrayUtils $utils,
        protected AssetMetadataRepository $metadataRepository,
        protected RequestStack $requestStack,
        protected PimcoreModelDescriber $describer,
    ) {}

    /** @param Asset $data */
    public function normalize(
        mixed $data,
        ?string $format = null,
        array $context = [],
    ): array|string|int|float|bool|ArrayObject|null {
        $asUrls = $context[HelperContextBuilder::ASSETS_AS_URLS] ?? false;
        if ($asUrls) {
            return $this->getFullPath($data, $format, $context);
        }

        $output = new stdClass();
        $output->id = $data->getId();
        $output->fullPath = $this->getFullPath($data, $format, $context);
        $output->fileName = $data->getKey();
        $output->mimeType = $data->getMimeType();
        $output->fileType = $data->getType();
        $output->fileSize = $data->getFileSize(formatted: true);
        $metadata = $this->metadataRepository->getForAssetId($data->getId());
        $output->metadata = count($metadata) > 0 ? $this->convertAssetMetadataToObject($metadata) : null;
        return $this->normalizer->normalize($output, $format, $context);
    }

    public function describe(Model $model, Schema $schema): void
    {
        $asUrls = $model->getSerializationContext()[HelperContextBuilder::ASSETS_AS_URLS] ?? false;
        if ($asUrls) {
            $schema->type = 'string';
            return;
        }

        $this->describer->describeObject(
            [
                'id' => 'integer',
                'fullPath' => 'string',
                'fileName' => 'string',
                'mimeType' => 'string',
                'fileType' => 'string',
                'fileSize' => 'string',
            ],
            $schema,
            nullable: false,
        );

        $metadata = Util::getProperty($schema, 'metadata');
        $metadata->type = 'object';
        $metadata->nullable = true;
        $metadata->additionalProperties = true;
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof Asset;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [Asset::class => false];
    }

    protected function getFullPath(Asset $data, ?string $format, array $context)
    {
        return $data->getFullPath();
    }

    /** @param AssetMetadata[] $metadata */
    protected function convertAssetMetadataToObject(array $metadata): ?object
    {
        $output = new stdClass();
        foreach ($metadata as $metadatum) {
            $fieldName = $metadatum->getName();
            $output->$fieldName = $metadatum->getData();
        }
        return $output;
    }
}
