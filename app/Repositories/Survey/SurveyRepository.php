<?php

declare(strict_types=1);

namespace App\Repositories\Survey;

use App\Models\Survey;
use App\Models\UserSurvey;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use function App\Repositories\auth;
use function App\Repositories\now;

class SurveyRepository
{
    public function __construct(
        private readonly Survey $survey,
        private readonly UserSurvey $userSurvey
    ) {}

    public function create(array $data): Survey
    {
        return $this->survey->create($data);
    }

    public function update(Survey $survey, array $data): bool
    {
        return $survey->update($data);
    }

    public function delete(Survey $survey): bool
    {
        return $survey->delete();
    }

    public function find(int $id): ?Survey
    {
        return $this->survey->with(['questions.options'])->find($id);
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->survey->latest()->paginate($perPage);
    }

    public function getActive(): Collection
    {
        return $this->survey
            ->where('is_active', true)
            ->whereDate('start_date', '<=', now())
            ->whereDate('end_date', '>=', now())
            ->get();
    }

    public function getUserSurveyReward(int $userId): int
    {
        return (int) $this->userSurvey
            ->where('user_id', $userId)
            ->whereDate('user_surveys.created_at', now())
            ->join('surveys', 'user_surveys.survey_id', '=', 'surveys.id')
            ->sum('surveys.reward');
    }

    public function getSurveyList(): Collection
    {
        $userSurvey = UserSurvey::where('user_id', auth()->user()->id)->get();
        $surveyIds = $userSurvey->pluck('survey_id');
        return $this->survey->whereNotIn('id', $surveyIds)->get();
    }

    public function submitSurvey(array $answers): void
    {
        foreach ($answers as $answer) {
            $this->userSurvey->create([
                'user_id' => auth()->id(),
                'survey_id' => $answer['survey_id'],
                'question_id' => $answer['question_id'],
                'option_id' => $answer['option_id'] ?? null,
                'answer' => $answer['answer'] ?? null,
            ]);
        }
    }

    public function getSurveyReward(int $surveyId): int
    {
        $userSurvey = Survey::find($surveyId);
        return (int) $userSurvey->reward;
    }

    public function hasUserSubmitted(int $surveyId, int $userId): bool
    {
        return $this->userSurvey
            ->where('survey_id', $surveyId)
            ->where('user_id', $userId)
            ->exists();
    }
}
