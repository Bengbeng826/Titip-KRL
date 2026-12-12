<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;

class StoreLostReportRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'category_id' => 'required|exists:categories,id',
            'station_id' => 'required|exists:stations,id',
            'item_name' => 'required|string|max:255',
            'description' => 'required|string',
            'lost_date' => 'required|date|before_or_equal:today',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ];
    }
}