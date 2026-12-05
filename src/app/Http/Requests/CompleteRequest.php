<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'score' => 'required|integer|between:1,5',
        ];
    }

    public function messages()
    {
        return [
            'score.required' => '星を選んで評価してください',
            'score.integer' => '星を選んで評価してください',
            'score.between' => '星を選んで評価してください',
        ];
    }
}
