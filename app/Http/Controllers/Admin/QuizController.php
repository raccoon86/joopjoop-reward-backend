<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Exports\QuizExport;
use App\Http\Controllers\Controller;
use App\Imports\QuizImport;
use App\Models\Quiz;
use App\Services\Quiz\QuizService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class QuizController extends Controller
{
    private QuizService $quizService;

    public function __construct(QuizService $quizService)
    {
        $this->quizService = $quizService;
    }

    /**
     * 퀴즈 목록을 조회합니다.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $quizzes = Quiz::with('category')
            ->when($request->filled('category_id'), function ($query) use ($request) {
                return $query->where('quiz_category_id', $request->category_id);
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                return $query->where('question', 'like', '%' . $request->search . '%');
            })
            ->paginate($perPage);

        return response()->json($quizzes);
    }

    /**
     * 퀴즈를 생성합니다.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'quiz_category_id' => 'required|exists:quiz_categories,id',
            'question' => 'required|string',
            'description' => 'nullable|string',
            'correct_answer' => 'required|boolean',
        ]);

        $quiz = Quiz::create($validated);

        return response()->json($quiz, Response::HTTP_CREATED);
    }

    /**
     * 특정 퀴즈를 조회합니다.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $quiz = Quiz::with('category')->findOrFail($id);

        return response()->json($quiz);
    }

    /**
     * 퀴즈를 수정합니다.
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'quiz_category_id' => 'sometimes|required|exists:quiz_categories,id',
            'question' => 'sometimes|required|string',
            'description' => 'nullable|string',
            'correct_answer' => 'sometimes|required|boolean',
        ]);

        $quiz = Quiz::findOrFail($id);
        $quiz->update($validated);

        return response()->json($quiz);
    }

    /**
     * 퀴즈를 삭제합니다.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        $quiz = Quiz::findOrFail($id);
        $quiz->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @OA\Post(
     *     path="/api/admin/quizzes/import",
     *     summary="퀴즈 데이터 가져오기",
     *     tags={"Admin Quizzes"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(type="object",
     *                 @OA\Property(property="file", type="file", description="엑셀 파일")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="퀴즈 데이터를 성공적으로 가져왔습니다."
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="퀴즈 데이터 가져오기 실패: 오류 메시지"
     *     )
     * )
     *
     * 엑셀 파일에서 퀴즈 데이터를 가져옵니다.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv',
        ]);

        try {
            Excel::import(new QuizImport, $request->file('file'));

            return response()->json([
                'message' => '퀴즈 데이터를 성공적으로 가져왔습니다.'
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return response()->json([
                'message' => '퀴즈 데이터 가져오기 실패: ' . $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * 퀴즈 데이터를 엑셀 파일로 내보냅니다.
     *
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function export()
    {
        return Excel::download(new QuizExport, '퀴즈_목록.xlsx');
    }

    /**
     * 샘플 엑셀 파일을 다운로드합니다.
     *
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function downloadSample()
    {
        return Excel::download(new QuizExport, '퀴즈_샘플.xlsx');
    }
}
