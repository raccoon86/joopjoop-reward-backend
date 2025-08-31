<?php

namespace App\Services\Mission;

use App\Repositories\Mission\MissionReportRepository;
use Illuminate\Http\Request;

class MissionReportService
{
    protected MissionReportRepository $missionReportRepository;

    public function __construct(MissionReportRepository $missionReportRepository)
    {
        $this->missionReportRepository = $missionReportRepository;
    }

    public function logIssue(Request $request): void
    {
        $this->missionReportRepository->createReport($request);
    }
}
