<?php

namespace App\Services\User;

use Illuminate\Support\Facades\Cache;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;
use function App\Services\base_path;
use function App\Services\env;
use function App\Services\now;

class LunarCalendarService
{
    private string $pythonScript;
    private ?string $pythonPath;

    public function __construct()
    {
        $this->pythonScript = base_path('scripts/lunar_calendar.py');
        $this->pythonPath = env('PYTHON_PATH', 'python3'); // 기본값으로 'python' 설정
    }

    /**
     * Python 스크립트 실행
     */
    private function executePythonScript(string $date): array
    {
        $cacheKey = "lunar_calendar_{$date}";

        return Cache::remember($cacheKey, now()->addDays(30), function () use ($date) {
            // Python 경로가 없으면 기본 'python' 명령어 사용
            $pythonCommand = $this->pythonPath ?: 'python';

            $process = new Process([
                $pythonCommand,
                $this->pythonScript,
                $date,
            ]);

            try {
                $process->run();

                if (!$process->isSuccessful()) {
                    throw new ProcessFailedException($process);
                }

                $result = json_decode($process->getOutput(), true);

                if (isset($result['error'])) {
                    throw new \Exception($result['error']);
                }

                return $result;

            } catch (\Exception $e) {
                \Log::error('음력 변환 실패', [
                    'date' => $date,
                    'error' => $e->getMessage()
                ]);
                throw $e;
            }
        });
    }

    /**
     * 양력을 음력으로 변환
     */
    public function solarToLunar(string $date): array
    {
        $formattedDate = str_replace(['-', ' '], '', $date);
        return $this->executePythonScript($formattedDate);
    }

    /**
     * 생년월일 정보 조회
     */
    public function getBirthInfo(string $birthDate): array
    {
        try {
            $dateInfo = $this->solarToLunar($birthDate);
            return [
                'lunar_date' => sprintf(
                    '%04d%02d%02d',
                    $dateInfo['lunar']['year'],
                    $dateInfo['lunar']['month'],
                    $dateInfo['lunar']['day']
                ),
                'is_leap_month' => $dateInfo['lunar']['is_leap_month'],
            ];
        } catch (\Exception $e) {
            throw new \Exception('생년월일 변환 중 오류가 발생했습니다: ' . $e->getMessage());
        }
    }
}
