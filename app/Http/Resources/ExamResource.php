<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ExamResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name_en' => $this->name('en'),
            'name_ar' => $this->name('ar'),
            'desc_en' => $this->desc('en'),
            'desc_ar' => $this->desc('ar'),
            'img' => asset("uploads/$this->img"),
            'question_no' => $this->question_no,
            'difficulty' => $this->difficulty,
            'duration_mins' => $this->duration_mins,
            'attempts_allowed' => $this->attempts_allowed,
            'passing_score' => $this->passing_score,
            'questions' => QuestionResource::collection($this->whenLoaded('questions')),
        ];
    }
}
