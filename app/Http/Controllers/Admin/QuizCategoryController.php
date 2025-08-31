<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuizCategory;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class QuizCategoryController extends Controller
{
    /**
     * 퀴즈 카테고리 목록을 조회합니다.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $categories = QuizCategory::when($request->filled('search'), function ($query) use ($request) {
                return $query->where('name', 'like', '%' . $request->search . '%');
            })
            ->paginate($perPage);

        return response()->json($categories);
    }

    /**
     * 모든 퀴즈 카테고리를 조회합니다(페이지네이션 없음).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function all()
    {
        $categories = QuizCategory::orderBy('name')->get();
        
        return response()->json($categories);
    }

    /**
     * 퀴즈 카테고리를 생성합니다.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:quiz_categories',
            'description' => 'nullable|string',
        ]);

        $category = QuizCategory::create($validated);

        return response()->json($category, Response::HTTP_CREATED);
    }

    /**
     * 특정 퀴즈 카테고리를 조회합니다.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $category = QuizCategory::with('quizzes')->findOrFail($id);

        return response()->json($category);
    }

    /**
     * 퀴즈 카테고리를 수정합니다.
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        $category = QuizCategory::findOrFail($id);
        
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255|unique:quiz_categories,name,' . $id,
            'description' => 'nullable|string',
        ]);

        $category->update($validated);

        return response()->json($category);
    }

    /**
     * 퀴즈 카테고리를 삭제합니다.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        $category = QuizCategory::findOrFail($id);
        
        // 카테고리에 퀴즈가 있는지 확인
        if ($category->quizzes()->count() > 0) {
            return response()->json([
                'message' => '카테고리에 퀴즈가 포함되어 있어 삭제할 수 없습니다.'
            ], Response::HTTP_BAD_REQUEST);
        }
        
        $category->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
} 