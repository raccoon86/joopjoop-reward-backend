<?php

declare(strict_types=1);

namespace App\Exports;

use App\Models\Quiz;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class QuizExport implements FromCollection, WithHeadings, WithMapping
{
    /**
     * 내보낼 데이터를 가져옵니다.
     *
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return Quiz::with('category')->get();
    }

    /**
     * 엑셀 헤더를 정의합니다.
     *
     * @return array
     */
    public function headings(): array
    {
        return [
            '카테고리',
            '카테고리 설명',
            '질문',
            '설명',
            '정답 (O/X)',
        ];
    }

    /**
     * 각 레코드를 매핑합니다.
     *
     * @param mixed $row
     * @return array
     */
    public function map($row): array
    {
        return [
            'category' => $row->category->name,
            'category_description' => $row->category->description,
            'question' => $row->question,
            'description' => $row->description,
            'correct_answer' => $row->correct_answer ? 'O' : 'X',
        ];
    }
} 