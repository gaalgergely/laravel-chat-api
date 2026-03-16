<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MessageStoreRequest extends FormRequest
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
            'body' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * Prepare the data for validation. Strip HTML to prevent XSS.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('body') && is_string($this->body)) {
            $this->merge([
                'body' => strip_tags($this->body),
            ]);
        }
    }
}
