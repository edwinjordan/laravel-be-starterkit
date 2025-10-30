<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MenuRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $menuId = $this->route('menu')?->id;
        
        return [
            'name' => 'required|string|max:255',
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9\-]+$/',
                Rule::unique('menus')->ignore($menuId)
            ],
            'url' => 'nullable|string|max:255',
            'icon' => 'nullable|string|max:100',
            'parent_id' => 'nullable|integer|exists:menus,id',
            'sort_order' => 'integer|min:0',
            'is_active' => 'boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string',
        ];
    }

    /**
     * Get custom error messages
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama menu wajib diisi',
            'slug.required' => 'Slug menu wajib diisi',
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung',
            'slug.unique' => 'Slug sudah digunakan',
            'parent_id.exists' => 'Parent menu tidak ditemukan',
            'sort_order.min' => 'Urutan tidak boleh kurang dari 0',
        ];
    }
}
