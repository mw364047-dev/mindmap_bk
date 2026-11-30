<?php

namespace App\Http\Requests\Guru;

use App\Models\PracticeQuestion;
use App\Models\PracticeTopic;

class UpdatePracticeQuestionRequest extends PracticeQuestionDataRequest
{
    public function authorize(): bool
    {
        $topic = $this->route('topic');
        $question = $this->route('question');

        return $topic instanceof PracticeTopic
            && $question instanceof PracticeQuestion
            && (int) $question->topic_id === (int) $topic->id
            && ($this->user()?->can('update', $question) ?? false);
    }
}
