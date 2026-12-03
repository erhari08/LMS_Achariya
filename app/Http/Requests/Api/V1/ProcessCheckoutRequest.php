<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProcessCheckoutRequest extends FormRequest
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
            'payment_method' => ['required', 'string', Rule::in([...Order::PAID_METHODS, Order::METHOD_COUPON_FREE])],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'card_holder' => ['nullable', 'string', 'max:120'],
            'card_number' => ['nullable', 'string', 'max:30'],
            'card_expiry' => ['nullable', 'string', 'max:10'],
            'card_cvv' => ['nullable', 'string', 'max:6'],
            'upi_id' => ['nullable', 'string', 'max:100'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'wallet_provider' => ['nullable', 'string', 'max:100'],
        ];
    }
}
