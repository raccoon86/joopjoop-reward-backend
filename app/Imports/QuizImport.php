<?php

declare(strict_types=1);

namespace App\Imports;

use App\Models\Quiz;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class QuizImport implements ToModel, WithHeadingRow, WithValidation
{
    /**
     * 엑셀 데이터를 모델로 변환합니다.
     *
     * @param array $row
     * @return Quiz|null
     */
    public function model(array $row)
    {
        // 키 이름 확인 (대소문자 구분 문제 해결)
        $levelKey = isset($row['difficulty']) ? 'difficulty' : (isset($row['Difficulty']) ? 'Difficulty' : null);
        $questionKey = isset($row['question']) ? 'question' : (isset($row['Question']) ? 'Question' : null);
        $descriptionKey = isset($row['explanation']) ? 'explanation' : (isset($row['Explanation']) ? 'Explanation' : null);
        $answerKey = isset($row['answer']) ? 'answer' : (isset($row['Answer']) ? 'Answer' : null);

        // < 문자 제거
        $question = $questionKey ? str_replace('"', '', $row[$questionKey]) : '';
        $description = $descriptionKey && isset($row[$descriptionKey]) ? str_replace('"', '', $row[$descriptionKey]) : '';
        
        // 이미 존재하는 동일한 질문이 있는지 확인
        $existingQuiz = Quiz::where('question', $question)->exists();
        if (!$existingQuiz) {
            // 모델 생성 및 반환 
            return new Quiz([
                'quiz_category_id' => 1,
                'level' => strtolower($row[$levelKey]),
                'question' => $question,
                'description' => $description,
                'correct_answer' => $row[$answerKey],
            ]);
        }
    }

    /**
     * 데이터 유효성 검사 규칙을 정의합니다.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'question' => 'required|string',
            'answer' => 'required',
            'description' => 'nullable|string',
        ];
    }
}
