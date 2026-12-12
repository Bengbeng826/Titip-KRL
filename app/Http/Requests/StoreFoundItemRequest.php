<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;

class StoreFoundItemRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'category_id' => 'required|exists:categories,id',
            'station_id' => 'required|exists:stations,id',
            'storage_location_id' => 'required|exists:storage_locations,id',
            'item_name' => 'required|string|max:255',
            'description' => 'required|string',
            'found_date' => 'required|date',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ];
    }
}