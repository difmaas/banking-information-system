<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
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
            'phone' => ['sometimes', 'string', 'max:20'],
            'address' => ['sometimes', 'string', 'max:500'],
            'occupation' => ['sometimes', 'string', 'max:255'],
            'work_duration' => ['sometimes', 'integer', 'min:0', 'max:80'],
            'monthly_income' => ['sometimes', 'numeric', 'min:0'],
            'monthly_expense' => ['sometimes', 'numeric', 'min:0'],
        ];
    }
}
