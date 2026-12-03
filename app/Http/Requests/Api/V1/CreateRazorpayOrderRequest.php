<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateRazorpayOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'bundle_id' => ['nullable', 'integer', 'exists:course_bundles,id'],
            'course_ids' => ['required_without:bundle_id', 'array'],
            'course_ids.*' => ['required', 'string', 'max:80'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
        ];
    }
}
