<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Survey;
use App\Services\Survey\SurveyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SurveyController extends Controller
{
    public function __construct(
        private readonly SurveyService $surveyService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/admin/surveys",
     *     summary="설문조사 목록 조회",
     *     tags={"Admin Surveys"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer"),
     *                         @OA\Property(property="title", type="string"),
     *                         @OA\Property(property="description", type="string"),
     *                         @OA\Property(property="created_at", type="string", format="date-time"),
     *                         @OA\Property(property="updated_at", type="string", format="date-time")
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer", example=1),
     *                         @OA\Property(property="total_pages", type="integer", example=10),
     *                         @OA\Property(property="total_items", type="integer", example=100),
     *                         @OA\Property(property="per_page", type="integer", example=10)
     *                     ),
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $surveys = $this->surveyService->paginateSurveys($request->get('per_page', 15));

        return ApiResponse::success($surveys);
    }

    public function store(Request $request): JsonResponse
    {
        $survey = $this->surveyService->createSurvey($request->all());

        return ApiResponse::success('생성되었습니다.');
    }

    public function show(int $id): JsonResponse
    {
        $survey = $this->surveyService->findSurvey($id);

        if (!$survey) {
            return ApiResponse::error(null, '설문조사를 찾을 수 없습니다.');
        }

        return ApiResponse::success($survey);
    }

    public function update(Request $request, Survey $survey): JsonResponse
    {
        $updated = $this->surveyService->updateSurvey($survey, $request->all());

        if (!$updated) {
            return ApiResponse::error(null, '설문조사 수정에 실패했습니다.');
        }

        return ApiResponse::success('설문조사가 성공적으로 수정되었습니다.');
    }

    public function destroy(Survey $survey): JsonResponse
    {
        $deleted = $this->surveyService->deleteSurvey($survey);

        if (!$deleted) {
            return ApiResponse::error(null, '설문조사 삭제에 실패했습니다.');
        }

        return ApiResponse::success('설문조사가 성공적으로 삭제되었습니다.');
    }
}
