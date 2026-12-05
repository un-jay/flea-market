<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddressRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    // プロフィール編集の住所と同じ決まりにする
    public function rules()
    {
        return [
            'postal_code' => 'required|regex:/\A\d{3}\-\d{4}\z/',
            'address' => 'required|string|max:255',
            'building' => 'nullable|string|max:255',
        ];
    }

    public function messages()
    {
        return [
            'postal_code.required' => ':attributeを入力して下さい',
            'postal_code.regex' => ':attributeには、ハイフンありの8文字で入力してください',
            'address.required' => ':attributeを入力して下さい',
            'address.max' => ':attributeは:max文字以内で入力してください',
            'building.max' => ':attributeは:max文字以内で入力してください',
        ];
    }

    public function attributes()
    {
        return [
            'postal_code' => '郵便番号',
            'address' => '住所',
            'building' => '建物名',
        ];
    }
}
