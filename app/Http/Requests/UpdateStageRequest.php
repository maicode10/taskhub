<?php

namespace App\Http\Requests;

use App\Support\TaskStages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // role:staff middleware already checks the role
    }

    public function rules(): array
    {
        return [
            // must be one of the allowed keys
            'stage'      => ['required', Rule::in(TaskStages::keys())],

            // the note is required only when "Other" is chosen, max 255 characters
            'stage_note' => ['nullable', 'string', 'max:255', 'required_if:stage,other'],
        ];
    }

    public function messages(): array
    {
        return [
            'stage.required'         => 'Please choose a stage.',
            'stage.in'               => 'That stage is not valid. Please choose one from the list.',
            'stage_note.required_if' => 'Please type your status when you choose "Other".',
            'stage_note.max'         => 'Your status must not be longer than 255 characters.',
        ];
    }
}