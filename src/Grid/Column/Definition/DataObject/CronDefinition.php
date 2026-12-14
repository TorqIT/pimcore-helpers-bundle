<?php

declare(strict_types=1);

namespace Torq\PimcoreHelpersBundle\Grid\Column\Definition\DataObject;

use Pimcore\Bundle\StudioBackendBundle\Grid\Column\Definition\DataObject\AbstractDefinition;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(name: 'pimcore.studio_backend.grid_column_definition')]
final readonly class CronDefinition extends AbstractDefinition
{
    public function getType(): string
    {
        return 'data-object.cron';
    }

    public function getFrontendType(): string
    {
        return 'cron';
    }
}
