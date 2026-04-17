<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:clientes,email'],
            'senha' => ['required', 'string', 'min:8', 'confirmed'],
            'cpf' => ['nullable', 'string', 'max:14', 'unique:clientes,cpf'],
            'telefone' => ['nullable', 'string', 'max:30'],
        ];
    }
}
