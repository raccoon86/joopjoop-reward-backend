<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\Survey;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SurveyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'time_limit' => $this->time_limit,
            'question_count' => $this->question_count,
            'reward' => $this->reward,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'questions' => $this->questions->map(function ($question) {
                return [
                    'id' => $question->id,
                    'question_text' => $question->question,
                    'options' => $question->options->map(function ($option) {
                        return [
                            'id' => $option->id,
                            'text' => $option->option_text,
                        ];
                    }),
                ];
            }),
        ];
    }
}
