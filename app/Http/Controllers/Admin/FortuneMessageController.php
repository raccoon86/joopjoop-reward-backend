<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Imports\FortuneMessageImport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Responses\ApiResponse;

class FortuneMessageController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/admin/fortune-messages/import",
     *     summary="포춘 메시지 Excel 파일 가져오기",
     *     description="Excel 파일을 업로드하여 포춘 메시지를 저장합니다.",
     *     tags={"Admin Fortune Messages"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(type="object",
     *                 required={"file"},
     *                 @OA\Property(property="file", type="file", description="Excel 파일", format="binary")
     *             ),
     *         ),
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="포춘 메시지 저장 성공",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="string", example="포춘 메시지가 성공적으로 저장되었습니다."),
     *             ),
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="유효하지 않은 파일 형식",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="유효하지 않은 파일 형식입니다.")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="서버 오류",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="fail"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="result", type="null"),
     *                 @OA\Property(property="error", type="string", example="서버 오류가 발생했습니다.")
     *             )
     *         )
     *     )
     * )
     */
    public function import(Request $request)
    {
        try {
            // 파일 유효성 검사
            $request->validate([
                'file' => 'required|file|mimes:xlsx,csv,xls',
            ]);

            // Excel 파일 가져오기
            Excel::import(new FortuneMessageImport, $request->file('file'));
            return ApiResponse::success(null, ['message' => '포춘 메시지가 성공적으로 저장되었습니다.']);
        } catch (\Exception $e) {
            \Log::error('포춘 메시지 Excel 파일 가져오기 중 오류 발생: ' . $e->getMessage());
            return ApiResponse::error(500, '서버 오류가 발생했습니다.');
        }
    }
} 