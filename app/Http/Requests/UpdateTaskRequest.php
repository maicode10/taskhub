<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // role:admin middleware already checks the role
    }

    public function rules(): array
    {
        return [
            'title'       => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'assigned_to' => ['required', Rule::exists('users', 'id')->where('role', 'staff')],
            'priority'    => ['required', 'in:low,medium,high'],
            // no "not in the past" rule, so old tasks can still be edited
            'due_date'    => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'       => 'Please enter a task title.',
            'title.max'            => 'The title must not be longer than 100 characters.',
            'assigned_to.required' => 'Please choose a staff member.',
            'assigned_to.exists'   => 'The selected person is not a valid staff member.',
            'priority.in'          => 'Priority must be low, medium, or high.',
            'due_date.required'    => 'Please choose a due date.',
        ];
    }
}