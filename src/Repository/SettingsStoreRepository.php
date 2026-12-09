<?php declare(strict_types=1);

namespace Torq\PimcoreHelpersBundle\Repository;

use Pimcore\Model\Tool\SettingsStore;

class SettingsStoreRepository
{
    public function get(string $id, ?string $scope = null): ?SettingsStore
    {
        return SettingsStore::get($id, $scope);
    }

    public function set(
        string $id,
        float|bool|int|string $data,
        string $type = SettingsStore::TYPE_STRING,
        ?string $scope = null,
    ): bool {
        return SettingsStore::set($id, $data, $type, $scope);
    }

    public function delete(string $id, ?string $scope = null): void
    {
        SettingsStore::delete($id, $scope);
    }
}
