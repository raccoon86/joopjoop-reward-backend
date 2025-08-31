<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Quiz\QuizService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QuizController extends Controller
{
    public function __construct(private QuizService $quizService)
    {
        $this->quizService = $quizService;
    }

    /**
     * @OA\Get(
     *     path="/api/quiz/list",
     *     summary="퀴즈 목록 조회",
     *     tags={"Quiz"},
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="페이지당 퀴즈 수",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="페이지 번호",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="퀴즈 목록 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="category", type="string", example="퀴즈 카테고리"),
     *                         @OA\Property(property="question", type="string", example="퀴즈 질문"),
     *                     )
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="pagination", type="object",
     *                         @OA\Property(property="current_page", type="integer"),
     *                         @OA\Property(property="total_pages", type="integer"),
     *                         @OA\Property(property="total_items", type="integer"),
     *                         @OA\Property(property="per_page", type="integer")
     *                     ),
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     *
     * 퀴즈 목록을 페이지네이션하여 조회합니다.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $page = $request->input('page', 1);
        $quizzes = $this->quizService->getAllQuizzes($perPage, $page);

        $meta = ApiResponse::getPaginationMeta($quizzes);

        $quizzes = $quizzes->map(function ($quiz) {
            return [
                'id' => $quiz->id,
                'category' => $quiz->category->name,
                'question' => $quiz->question,
            ];
        });

        return ApiResponse::success($quizzes, $meta);
    }

    /**
     * @OA\Get(
     *     path="/api/quiz/{id}",
     *     summary="퀴즈 상세 조회",
     *     tags={"Quiz"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="퀴즈 ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="퀴즈 상세 조회 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="category", type="string", example="퀴즈 카테고리"),
     *                     @OA\Property(property="level", type="string", example="쉬움"),
     *                     @OA\Property(property="question", type="string", example="퀴즈 질문"),
     *                     @OA\Property(property="description", type="string", example="퀴즈 설명"),
     *                     @OA\Property(property="correct_answer", type="string", example="정답"),
     *                     @OA\Property(property="created_at", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="updated_at", type="string", example="2025-01-06T12:00:30Z")
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 ),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     *
     * 퀴즈 상세 정보를 조회합니다.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $quiz = $this->quizService->getQuizById($id);
        return ApiResponse::success(
            [
                'id' => $quiz->id,
                'category' => $quiz->category->name,
                'level' => $quiz->level,
                'question' => $quiz->question,
                'description' => $quiz->description,
                'correct_answer' => $quiz->correct_answer,
                'created_at' => $quiz->created_at,
                'updated_at' => $quiz->updated_at,
            ]
        );
    }

    /**
     * @OA\Get(
     *     path="/api/quiz/start",
     *     summary="퀴즈 시작",
     *     tags={"Quiz"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="퀴즈 시작 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                      @OA\Property(property="is_quiz", type="boolean", example=true),
     *                      @OA\Property(property="remaining_time", type="integer", example=5),
     *                      @OA\Property(property="quiz", type="object",
     *                          @OA\Property(property="id", type="integer", example=1),
     *                          @OA\Property(property="level", type="integer", example=1),
     *                          @OA\Property(property="category", type="string", example="퀴즈 카테고리"),
     *                          @OA\Property(property="question", type="string", example="퀴즈 질문"),
     *                      ),
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="티켓 부족 또는 다른 오류",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="사용 가능한 티켓이 없습니다. 티켓을 충전해주세요.")
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     *
     * 퀴즈를 시작합니다. 티켓을 사용하여 랜덤 퀴즈를 부여받습니다.
     * 진행 중인 퀴즈가 있으면 해당 퀴즈를 반환합니다.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function startQuiz(Request $request)
    {
        try {
            $user = Auth::user();
            $isQuiz = $this->quizService->availableQuiz($user, $request);
            if($isQuiz['is_available']) {
                $quiz = $this->quizService->getRandomQuiz($user);
                $quizData = [
                    'id' => $quiz->id,
                    'category' => $quiz->quiz->category->name,
                    'level' => $quiz->quiz->level,
                    'question' => $quiz->quiz->question,
                ];
            } else {
                $quizData = null;
            }

            return ApiResponse::success([
                'is_quiz' => $isQuiz['is_available'],
                'remaining_time' => $isQuiz['remaining_time'],
                'quiz' => $quizData
            ]);

        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), 400);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/quiz/answer",
     *     summary="퀴즈 정답 제출",
     *     tags={"Quiz"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"quiz_id", "correct_answer", "watched_ad"},
     *             @OA\Property(property="quiz_id", type="integer", example=1),
     *             @OA\Property(property="correct_answer", type="boolean", example=true),
     *             @OA\Property(property="watched_ad", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="퀴즈 정답 제출 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="object",
     *                     @OA\Property(property="is_correct", type="boolean", example=true),
     *                     @OA\Property(property="correct_answer", type="boolean", example=true),
     *                     @OA\Property(property="question", type="string", example="퀴즈 질문"),
     *                     @OA\Property(property="description", type="string", example="퀴즈 설명"),
     *                     @OA\Property(property="points_earned", type="integer", example=15),
     *                 ),
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="timestamp", type="string", example="2025-01-06T12:00:30Z"),
     *                     @OA\Property(property="processing_time", type="integer", example=35)
     *                 ),
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="광고 미시청 또는 다른 오류",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="광고를 시청해야 정답을 제출할 수 있습니다.")
     *         )
     *     ),
     *     @OA\Response(response=401, description="인증 실패"),
     *     @OA\Response(response=500, description="서버 오류")
     * )
     *
     * 퀴즈 정답을 제출합니다. 광고 시청 여부를 확인하고 정답 여부와 상관없이 포인트를 지급합니다.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function answerQuiz(Request $request)
    {
        try {
            $user = Auth::user();
            $quizId = $request->input('quiz_id');
            $correctAnswer = $request->input('correct_answer');
            $watchedAd = $request->input('watched_ad');

            $result = $this->quizService->submitQuizAnswer($user, $quizId, $correctAnswer, $watchedAd);

            if (!$result['success']) {
                return ApiResponse::error($result['message']);
            }

            return ApiResponse::success([
                'is_correct' => $result['is_correct'],
                'correct_answer' => $result['correct_answer'],
                'question' => $result['question'],
                'description' => $result['description'],
                'points_earned' => $result['points_earned'],
            ]);
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage());
        }
    }
}

