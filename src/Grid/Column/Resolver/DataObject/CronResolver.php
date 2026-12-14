<?php

declare(strict_types=1);

namespace Torq\PimcoreHelpersBundle\Grid\Column\Resolver\DataObject;

use Pimcore\Bundle\StudioBackendBundle\Exception\Api\InvalidArgumentException;
use Pimcore\Bundle\StudioBackendBundle\Grid\Column\ColumnResolverInterface;
use Pimcore\Bundle\StudioBackendBundle\Grid\Column\CoreElementColumnResolverInterface;
use Pimcore\Bundle\StudioBackendBundle\Grid\Column\ExportResolverInterface;
use Pimcore\Bundle\StudioBackendBundle\Grid\Schema\Column;
use Pimcore\Bundle\StudioBackendBundle\Grid\Schema\ColumnData;
use Pimcore\Bundle\StudioBackendBundle\Grid\Util\Trait\ColumnDataTrait;
use Pimcore\Bundle\StudioBackendBundle\Grid\Util\Trait\FieldDefinitionTrait;
use Pimcore\Bundle\StudioBackendBundle\Grid\Util\Trait\LocalizedValueTrait;
use Pimcore\Bundle\StudioBackendBundle\Util\Constant\ElementTypes;
use Pimcore\Model\DataObject\Concrete;
use Pimcore\Model\Element\ElementInterface;
use Pimcore\Model\UserInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Torq\PimcoreHelpersBundle\Model\DataObject\ClassDefinition\Data\Cron;

#[AutoconfigureTag(name: 'pimcore.studio_backend.grid_column_resolver')]
final class CronResolver implements ColumnResolverInterface, CoreElementColumnResolverInterface, ExportResolverInterface
{
    use ColumnDataTrait;
    use LocalizedValueTrait;
    use FieldDefinitionTrait;

    public function resolveForExport(Column $column, ElementInterface $element, ?UserInterface $user = null): ColumnData
    {
        $fieldDefinition = $this->getCronDefinition($column, $element);

        return $this->getColumnData(
            $column,
            $fieldDefinition->getForCsvExport($element),
            $fieldDefinition->getFieldType(),
            null,
        );
    }

    public function resolveForCoreElement(Column $column, ElementInterface $element): ColumnData
    {
        $fieldDefinition = $this->getCronDefinition($column, $element);

        return $this->getColumnData(
            $column,
            $this->getLocalizedValue($column, $element),
            $fieldDefinition->getFieldType(),
            null,
        );
    }

    public function getType(): string
    {
        return 'data-object.cron';
    }

    public function supportedElementTypes(): array
    {
        return [ElementTypes::TYPE_OBJECT];
    }

    private function getCronDefinition(Column $column, ElementInterface $element): Cron
    {
        if (!$element instanceof Concrete) {
            throw new InvalidArgumentException('Element must be a concrete object');
        }

        $fieldDefinition = $this->getFieldDefinition($column->getKey(), $element->getClass());

        if (!$fieldDefinition instanceof Cron) {
            throw new InvalidArgumentException('Field definition must be a Cron instance');
        }

        return $fieldDefinition;
    }
}
