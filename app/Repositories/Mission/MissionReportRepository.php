<?php

namespace App\Repositories\Mission;

use App\Models\MissionReport;
use Illuminate\Http\Request;


class MissionReportRepository
{
    public function createReport(Request $request): void
    {
        MissionReport::create([
            'user_id' => $request->user()->id,
            'mission_id' => $request->mission_id ?? 0,
        ]);
    }

}
