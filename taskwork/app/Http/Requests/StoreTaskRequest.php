<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:10000'],
            'weight' => ['nullable', 'integer', 'between:1,5'],
            'priority' => ['nullable', Rule::in(['normal', 'urgent', 'very_urgent'])],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'reminder_at' => ['nullable', 'date'],
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')],
            'board_column_id' => ['nullable', 'integer', Rule::exists('board_columns', 'id')],
            'assignee_ids' => ['array'],
            'assignee_ids.*' => ['integer', 'exists:users,id'],
            'completer_ids' => ['array'],
            'completer_ids.*' => ['integer', 'exists:users,id'],
            'label_ids' => ['array'],
            'label_ids.*' => ['integer', 'exists:labels,id'],
            'checklist' => ['array'],
            'checklist.*' => ['string', 'max:190'],
            'attachments' => ['array', 'max:10'],
            'attachments.*' => ['file', 'max:20480'],
        ];
    }
}
