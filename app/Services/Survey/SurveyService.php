<?php

declare(strict_types=1);

namespace App\Services\Survey;

use App\Models\Survey;
use App\Repositories\Mission\MissionRepository;
use App\Repositories\Survey\SurveyRepository;
use App\Services\Currency\CurrencyLogService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use function App\Services\auth;
use function App\Services\now;

class SurveyService
{
    public function __construct(
        private readonly SurveyRepository $surveyRepository,
        private readonly CurrencyLogService $currencyLogService,
        private readonly MissionRepository $missionRepository
    ) {}

    public function getSurveys(): Collection
    {
        return $this->surveyRepository->getSurveyList();
    }

    public function getSurvey(int $survey_id): Survey
    {
        return $this->surveyRepository->find($survey_id);
    }

    public function createSurvey(array $data): Survey
    {
        return DB::transaction(function () use ($data) {
            $survey = $this->surveyRepository->create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            if (isset($data['questions'])) {
                foreach ($data['questions'] as $questionData) {
                    $question = $survey->questions()->create([
                        'question' => $questionData['question'],
                        'type' => $questionData['type'],
                        'is_required' => $questionData['is_required'] ?? false,
                        'order' => $questionData['order'] ?? 0,
                    ]);

                    if (isset($questionData['options'])) {
                        foreach ($questionData['options'] as $optionData) {
                            $question->options()->create([
                                'option_text' => $optionData['option_text'],
                                'order' => $optionData['order'] ?? 0,
                            ]);
                        }
                    }
                }
            }

            return $survey->load('questions.options');
        });
    }

    public function updateSurvey(Survey $survey, array $data): bool
    {
        return DB::transaction(function () use ($survey, $data) {
            $updated = $this->surveyRepository->update($survey, [
                'title' => $data['title'],
                'description' => $data['description'] ?? $survey->description,
                'start_date' => $data['start_date'] ?? $survey->start_date,
                'end_date' => $data['end_date'] ?? $survey->end_date,
                'is_active' => $data['is_active'] ?? $survey->is_active,
            ]);

            if (isset($data['questions'])) {
                // Delete existing questions and options
                $survey->questions()->delete();

                foreach ($data['questions'] as $questionData) {
                    $question = $survey->questions()->create([
                        'question' => $questionData['question'],
                        'type' => $questionData['type'],
                        'is_required' => $questionData['is_required'] ?? false,
                        'order' => $questionData['order'] ?? 0,
                    ]);

                    if (isset($questionData['options'])) {
                        foreach ($questionData['options'] as $optionData) {
                            $question->options()->create([
                                'option_text' => $optionData['option_text'],
                                'order' => $optionData['order'] ?? 0,
                            ]);
                        }
                    }
                }
            }

            return $updated;
        });
    }

    public function deleteSurvey(Survey $survey): bool
    {
        return $this->surveyRepository->delete($survey);
    }

    public function findSurvey(int $id): ?Survey
    {
        return $this->surveyRepository->find($id);
    }

    public function paginateSurveys(int $perPage = 15): LengthAwarePaginator
    {
        return $this->surveyRepository->paginate($perPage);
    }

    public function getActiveSurveys(): Collection
    {
        return $this->surveyRepository->getActive();
    }

    public function submitSurvey(int $surveyId, array $data): array
    {
        $user = auth()->user();
        if ($this->surveyRepository->hasUserSubmitted($surveyId, $user->id)) {
            throw new \Exception('이미 제출한 설문조사입니다.');
        }

        $survey = $this->findSurvey($surveyId);
        if (!$survey) {
            throw new \Exception('설문조사를 찾을 수 없습니다.');
        }

        if (!$survey->is_active) {
            throw new \Exception('비활성화된 설문조사입니다.');
        }

        $now = now();
        if ($survey->start_date && $survey->start_date->gt($now)) {
            throw new \Exception('아직 시작되지 않은 설문조사입니다.');
        }
        if ($survey->end_date && $survey->end_date->lt($now)) {
            throw new \Exception('이미 종료된 설문조사입니다.');
        }

        $answers = [];
        if(empty($data['answers'])) {
            throw new \Exception('설문조사 답변이 없습니다.');
        }

        foreach ($data['answers'] as $answer) {
            $answers[] = [
                'survey_id' => $surveyId,
                'question_id' => $answer['question_id'],
                'option_id' => $answer['option_id'] ?? null,
                'answer' => $answer['answer'] ?? null,
            ];
        }

        $this->surveyRepository->submitSurvey($answers);
        $todayReward = $this->missionRepository->getTotalTodayAcquiredReward($user->id);
        $surveyReward = $this->surveyRepository->getSurveyReward($surveyId);

        $user->currency->increment('points', $surveyReward);

        $this->currencyLogService->createCurrencyLog(
            $user->id,
            'earn',
            $surveyReward,
            $user->currency->points,
            '설문조사 참여'
        );

        return [
            'today_reward' => $todayReward,
            'survey_reward' => $surveyReward,
        ];
    }
}
