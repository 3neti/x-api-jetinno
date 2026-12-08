<?php

namespace LBHurtado\XApiJetinno\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class JetinnoEnvelopeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:255'],
            'time' => ['required', 'string', 'max:20'],
            'data' => ['required', 'string', 'json'],
            'sign' => ['required', 'string', 'size:32'],
        ];
    }
}
