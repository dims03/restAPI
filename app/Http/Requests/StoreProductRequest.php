<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function toDto(): array
    {
        return [
            'category_id' => $this->validated('category_id'),
            'name' => $this->validated('name'),
            'price' => $this->validated('price'),
            'stock' => $this->validated('stock', 0),
            'is_active' => $this->validated('is_active', true),
        ];
    }
}