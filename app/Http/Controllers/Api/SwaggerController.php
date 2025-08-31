<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="줍줍 API 문서",
 *     description="줍줍 API 문서",
 *     @OA\Contact(
 *         email="admin@example.com"
 *     )
 * )
 *
 * @OA\Server(
 *     url="http://localhost:8000",
 *     description="로컬 API 서버"
 * )
 * @OA\Server(
 *      url="https://dev.api.joopjoop.co.kr",
 *      description="Dev API 서버"
 * )
 * @OA\Server(
 *     url="https://api.joopjoop.co.kr",
 *     description="Prod API 서버"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="cookieAuth",
 *     type="apiKey",
 *     in="cookie",
 *     name="refresh_token"
 * )
 *
 * @OA\PathItem(
 *     path="/api"
 * )
 *
 * @OA\Tag(
 *     name="Users",
 *     description="사용자 관리 API"
 * )
 *
 * @OA\Tag(
 *     name="Auth",
 *     description="인증 관련 API"
 * )
 */

class SwaggerController extends Controller
{
    /**
     * @OA\Get(
     *     path="/",
     *     summary="API 루트",
     *     @OA\Response(
     *         response=200,
     *         description="성공"
     *     )
     * )
     */
    public function index()
    {
        return response()->json(['message' => 'API is working']);
    }
}
