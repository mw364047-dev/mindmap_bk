<?php

namespace App\Http\Requests\Guru;

use App\Models\PracticeQuestion;
use App\Models\PracticeTopic;

class StorePracticeQuestionRequest extends PracticeQuestionDataRequest
{
    public function authorize(): bool
    {
        $topic = $this->route('topic');
        return $topic instanceof PracticeTopic
            && ($this->user()?->can('create', [PracticeQuestion::class, $topic]) ?? false);
    }
}
