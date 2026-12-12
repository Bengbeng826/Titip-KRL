<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;

class StoreClaimRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'found_item_id' => 'required|exists:found_items,id',
            'proof_description' => 'required|string|min:10',
            'proof_image' => 'required|image|mimes:jpeg,jpg,png,webp|max:2048',
        ];
    }
}