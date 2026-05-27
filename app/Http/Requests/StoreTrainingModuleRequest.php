<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrainingModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() || $this->user()?->isManager();
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'category' => ['required', 'string', 'max:100'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'duration_hours' => ['required', 'integer', 'min:1'],
            'thumbnail' => ['nullable', 'image', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Le titre du module est obligatoire.',
            'price.min' => 'Le prix ne peut pas être négatif.',
            'thumbnail.image' => 'Le fichier doit être une image.',
            'thumbnail.max' => 'L\'image ne doit pas dépasser 2 Mo.',
        ];
    }
}
