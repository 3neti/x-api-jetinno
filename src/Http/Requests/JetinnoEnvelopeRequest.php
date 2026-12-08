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
            'time' => ['required', 'string', 'size:14', 'regex:/^[0-9]{14}$/D'],
            'data' => ['required', 'array'],
            'sign' => ['required', 'string', 'size:32'],
        ];
    }
}
