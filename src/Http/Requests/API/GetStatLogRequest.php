<?php

namespace DeptOfScrapyardRobotics\FNK0107\Http\Requests\API;

use Illuminate\Foundation\Http\FormRequest;

class GetStatLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'num_lines' => ['sometimes', 'required', 'integer', 'min:1'],
        ];
    }

    public function numLines(): int
    {
        return (int) ($this->validated()['num_lines'] ?? 50);
    }
}
