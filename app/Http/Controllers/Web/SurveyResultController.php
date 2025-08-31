<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Survey;
use App\Models\UserSurvey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use function App\Http\Controllers\response;
use function App\Http\Controllers\view;

class SurveyResultController extends Controller
{
    /**
     * 설문조사 목록을 표시합니다.
     *
     * @return \Illuminate\View\View
     */
    public function index(): View
    {
        $surveys = Survey::orderBy('created_at', 'desc')->get();

        return view('survey.results.index', compact('surveys'));
    }

    /**
     * 특정 설문조사의 결과를 표시합니다.
     *
     * @param int $id 설문조사 ID
     * @return \Illuminate\View\View
     */
    public function show(int $id): View
    {
        $survey = Survey::with('questions.options')->findOrFail($id);

        // 설문에 참여한 총 사용자 수 계산
        $participantCount = UserSurvey::where('survey_id', $id)
            ->select('user_id')
            ->distinct()
            ->count();

        // 각 질문별 응답 결과 계산
        $questionResults = [];

        foreach ($survey->questions as $question) {
            $optionResults = [];

            // 각 옵션별 응답 수 계산
            foreach ($question->options as $option) {
                $optionCount = UserSurvey::where('question_id', $question->id)
                    ->where('option_id', $option->id)
                    ->count();

                $percentage = $participantCount > 0 ? round(($optionCount / $participantCount) * 100, 1) : 0;

                $optionResults[] = [
                    'option' => $option,
                    'count' => $optionCount,
                    'percentage' => $percentage
                ];
            }

            $questionResults[] = [
                'question' => $question,
                'optionResults' => $optionResults
            ];
        }

        return view('survey.results.show', compact('survey', 'questionResults', 'participantCount'));
    }

    /**
     * 설문조사 결과 데이터를 JSON 형식으로 반환합니다. (차트 데이터용)
     *
     * @param int $id 설문조사 ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function getChartData(int $id)
    {
        $survey = Survey::with('questions.options')->findOrFail($id);

        // 설문에 참여한 총 사용자 수 계산
        $participantCount = UserSurvey::where('survey_id', $id)
            ->select('user_id')
            ->distinct()
            ->count();

        $chartData = [];

        foreach ($survey->questions as $question) {
            $labels = [];
            $data = [];
            $backgroundColor = [];

            foreach ($question->options as $option) {
                $optionCount = UserSurvey::where('question_id', $question->id)
                    ->where('option_id', $option->id)
                    ->count();

                $labels[] = $option->option_text;
                $data[] = $optionCount;

                // 차트 색상 랜덤 생성
                $backgroundColor[] = 'rgba(' . rand(0, 200) . ',' . rand(0, 200) . ',' . rand(0, 200) . ', 0.7)';
            }

            $chartData[] = [
                'questionId' => $question->id,
                'question' => $question->question,
                'labels' => $labels,
                'data' => $data,
                'backgroundColor' => $backgroundColor
            ];
        }

        return response()->json([
            'survey' => $survey->title,
            'participantCount' => $participantCount,
            'chartData' => $chartData
        ]);
    }
}
