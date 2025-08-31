<?php

namespace App\Imports;

use App\Models\FortuneMessage;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithChunkReading;

class FortuneMessageImport implements ToModel, WithChunkReading
{
    public function model(array $row)
    { 
        $message = FortuneMessage::where('message', $row[0])->first();
        if (!$message) {
            return new FortuneMessage([
                'message' => $row[0], // Excel의 첫 번째 열을 메시지로 사용
            ]);
        }
    }

    public function chunkSize(): int
    {
        return 1000; // 한 번에 처리할 행 수
    }
} 