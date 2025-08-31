<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Survey\SurveyResource;
use App\Http\Responses\ApiResponse;
use App\Services\Survey\SurveyService;
use Illuminate\Http\Request;

class SurveyController extends Controller
{
    protected $surveyService;

    public function __construct(SurveyService $surveyService)
    {
        $this->surveyService = $surveyService;
    }

    /**
     * 설문조사 목록 조회
     *
     * @OA\Get(
     *     path="/api/survey/list",
     *     summary="설문조사 목록 조회",
     *     description="사용자가 참여할 수 있는 설문조사 목록을 조회합니다",
     *     operationId="getSurveyList",
     *     tags={"Survey"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="성공적으로 설문조사 목록을 조회했습니다",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="title", type="string", example="고객 만족도 조사"),
     *                     @OA\Property(property="description", type="string", example="서비스 개선을 위한 고객 만족도 조사입니다"),
     *                     @OA\Property(property="questions", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="question_text", type="string", example="어떠한 유입경로로 줍줍앱에 가입하셨나요?"),
     *                             @OA\Property(property="options", type="array",
     *                                 @OA\Items(
     *                                     @OA\Property(property="id", type="integer", example=1),
     *                                     @OA\Property(property="text", type="string", example="카카오톡 친구 추천")
     *                                 )
     *                             )
     *                         )
     *                     )
     *                 )
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="인증되지 않은 사용자",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $surveys = $this->surveyService->getSurveys();
        return ApiResponse::success(SurveyResource::collection($surveys));
    }

    /**
     * 설문조사 상세 조회
     *
     * @OA\Get(
     *     path="/api/survey/{survey_id}",
     *     summary="설문조사 상세 조회",
     *     description="특정 설문조사의 상세 정보를 조회합니다",
     *     operationId="getSurveyDetail",
     *     tags={"Survey"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="survey_id",
     *         in="path",
     *         required=true,
     *         description="조회할 설문조사 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="성공적으로 설문조사 상세 정보를 조회했습니다",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="title", type="string", example="고객 만족도 조사"),
     *                 @OA\Property(property="description", type="string", example="서비스 개선을 위한 고객 만족도 조사입니다"),
     *                 @OA\Property(property="time_limit", type="integer", example=10),
     *                 @OA\Property(property="question_count", type="integer", example=10),
     *                 @OA\Property(property="reward", type="integer", example=100),
     *                 @OA\Property(property="start_date", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="end_date", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="questions", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="question_text", type="string", example="어떠한 유입경로로 줍줍앱에 가입하셨나요?"),
     *                         @OA\Property(property="options", type="array",
     *                             @OA\Items(
     *                                 @OA\Property(property="id", type="integer", example=1),
     *                                 @OA\Property(property="text", type="string", example="카카오톡 친구 추천"),
     *                             )
     *                         )
     *                     )
     *                 )
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=400, description="설문조사를 찾을 수 없음"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     *
     * @param Request $request
     * @param int $survey_id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Request $request, $survey_id)
    {
        $survey = $this->surveyService->getSurvey($survey_id);
        return ApiResponse::success(new SurveyResource($survey));
    }

    /**
     * 설문조사 제출
     *
     * @OA\Post(
     *     path="/api/survey/{survey_id}/submit",
     *     summary="설문조사 제출",
     *     description="설문조사 답변을 제출합니다",
     *     operationId="submitSurvey",
     *     tags={"Survey"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="survey_id",
     *         in="path",
     *         required=true,
     *         description="제출할 설문조사 ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"answers"},
     *             @OA\Property(property="answers", type="array",
     *                 @OA\Items(
     *                     required={"question_id"},
     *                     @OA\Property(property="question_id", type="integer", example=1),
     *                     @OA\Property(property="option_id", type="integer", example=1, nullable=true),
     *                     @OA\Property(property="answer", type="string", example="답변 내용", nullable=true)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="설문조사 제출 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="today_reward", type="integer", example=100),
     *                     @OA\Property(property="mission_reward", type="integer", example=100),
     *                 ),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(response=400, description="잘못된 요청"),
     *     @OA\Response(response=401, description="인증되지 않은 사용자"),
     *     @OA\Response(response=403, description="이미 제출한 설문조사"),
     *     @OA\Response(response=404, description="설문조사를 찾을 수 없음")
     * )
     */
    public function submit(Request $request, int $survey_id)
    {
        try {
            $result = $this->surveyService->submitSurvey($survey_id, $request->all());
            return ApiResponse::success($result);
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage());
        }
    }
}
