<?php

namespace App\Services\Version;

use App\Models\AppVersion;
use App\Repositories\Version\VersionRepository;

class VersionService
{
    protected VersionRepository $versionRepository;

    public function __construct(VersionRepository $versionRepository)
    {
        $this->versionRepository = $versionRepository;
    }

    public function getCurrentVersion(): ?AppVersion
    {
        return $this->versionRepository->getFirst();
    }

    public function updateVersion(array $data): AppVersion
    {
        return $this->versionRepository->update($data);
    }
}
