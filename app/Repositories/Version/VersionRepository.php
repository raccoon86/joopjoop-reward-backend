<?php

namespace App\Repositories\Version;

use App\Models\AppVersion;

class VersionRepository
{
    public function getFirst(): ?AppVersion
    {
        return AppVersion::first();
    }

    public function update(array $data): AppVersion
    {
        $version = $this->getFirst();
        $version->update([
            'app_version' => $data['app_version'],
            'web_version' => $data['web_version'],
        ]);
        return $version;
    }
}
