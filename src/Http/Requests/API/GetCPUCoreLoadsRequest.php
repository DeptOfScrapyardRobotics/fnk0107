<?php

namespace DeptOfScrapyardRobotics\FNK0107\Http\Requests\API;

use Illuminate\Foundation\Http\FormRequest;

class GetCPUCoreLoadsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // The full previous-snapshot array — optional on first poll.
            'prev'         => ['sometimes', 'array'],

            // Each core entry is keyed by core name (cpu0, cpu1, …)
            // and must be an associative array when prev is present.
            'prev.*'       => ['required_with:prev', 'array'],

            // The two /proc/stat counters that the delta calculation needs.
            'prev.*.idle'  => ['required_with:prev', 'integer', 'min:0'],
            'prev.*.total' => ['required_with:prev', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'prev.*.idle.required_with'  => 'Each core entry in prev must include an idle counter.',
            'prev.*.total.required_with' => 'Each core entry in prev must include a total counter.',
            'prev.*.idle.integer'        => 'The idle counter must be an integer.',
            'prev.*.total.integer'       => 'The total counter must be an integer.',
        ];
    }

    /**
     * Return the validated prev_cpu_stats array, defaulting to empty
     * so the action can safely treat it as a "first call".
     */
    public function prevCpuStats(): array
    {
        return $this->validated()['prev'] ?? [];
    }
}
