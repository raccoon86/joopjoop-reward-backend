<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fortune\FortuneRequest;
use App\Http\Responses\ApiResponse;
use App\Services\Fortune\FortuneService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FortuneController extends Controller
{
    protected FortuneService $fortuneService;

    public function __construct(FortuneService $fortuneService)
    {
        $this->fortuneService = $fortuneService;
    }

    /**
     * @OA\Get(
     *     path="/api/fortune/init",
     *     summary="운세 기본정보",
     *     tags={"Fortune"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="운세 기본정보 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="user_id", type="integer"),
     *                 @OA\Property(property="nickname", type="string"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="birthdate", type="string"),
     *                 @OA\Property(property="lunar_birthdate", type="string"),
     *                 @OA\Property(property="is_leap_month", type="boolean"),
     *                 @OA\Property(property="gender", type="string"),
     *                 @OA\Property(property="profile_image", type="string"),
     *                 @OA\Property(property="created_at", type="string"),
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="points", type="integer"),
     *                 @OA\Property(property="remaining_points", type="integer")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="인증 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Unauthorized")
     *         )
     *     )
     * )
     */
    public function initFortune(Request $request): JsonResponse
    {
        $user = auth()->user();

        return ApiResponse::success([
            'nickname' => $user->nickname,
            'name' => $user->name,
            'birthdate' => $user->birth_date,
            'lunar_birthdate' => $user->lunar_birth_date,
            'is_leap_month' => $user->is_leap_month,
            'gender' => $user->gender,
            'profile_image' => $user->profile_photo_url,
            'created_at' => $user->created_at,
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/fortune/saju",
     *     summary="사주 운세 조회",
     *     tags={"Fortune"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="user_name", type="string", example="홍길동"),
     *             @OA\Property(property="birthdate", type="string", format="date", example="19900101"),
     *             @OA\Property(property="lunar_birthdate", type="string", format="date", example="19900101"),
     *             @OA\Property(property="birth_time", type="string", format="time", example="12:00"),
     *             @OA\Property(property="is_leap_month", type="integer", example=1),
     *             @OA\Property(property="gender", type="string", enum={"male", "female"}, example="male")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="사주 운세 조회 성공",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="totalFortune", type="string", description="종합 운세"),
     *                 @OA\Property(property="loveFortune", type="string", description="연애 운세"),
     *                 @OA\Property(property="healthFortune", type="string", description="건강 운세"),
     *                 @OA\Property(property="wealthFortune", type="string", description="재물 운세"),
     *                 @OA\Property(property="familyFortune", type="string", description="가족 운세")
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="timestamp", type="string", format="date-time", example="2025-01-06T12:00:30Z"),
     *                 @OA\Property(property="processing_time", type="integer", example=35)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="인증 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Unauthorized")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="유효성 검사 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="포인트가 부족합니다.")
     *         )
     *     )
     * )
     */
    public function getSajuReading(Request $request): JsonResponse
    {
        $fortune = $this->fortuneService->getSajuReadingByUserId($request->user()->id);
        if ($fortune) {
            return ApiResponse::success([
                'totalFortune' => $fortune->total_fortune,
                'loveFortune' => $fortune->love_fortune,
                'healthFortune' => $fortune->health_fortune,
                'wealthFortune' => $fortune->wealth_fortune,
                'familyFortune' => $fortune->family_fortune,
            ]);
        }

        $user = auth()->user();
        if($user->currency->points < 30) {
            return ApiResponse::error(null,'포인트가 부족합니다.');
        }

        $result = $this->fortuneService->getSajuReading(
            $request->input('user_name'),
            $request->input('birthdate'),
            $request->input('lunar_birthdate'),
            $request->input('birth_time'),
            $request->input('gender'),
            (int) $request->input('is_leap_month')
        );

        return ApiResponse::success([
            'totalFortune' => $result['totalFortune'],
            'loveFortune' => $result['loveFortune'],
            'healthFortune' => $result['healthFortune'],
            'wealthFortune' => $result['wealthFortune'],
            'familyFortune' => $result['familyFortune'],
        ]);
    }
}
