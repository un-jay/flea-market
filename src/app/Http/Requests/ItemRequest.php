<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ItemRequest extends FormRequest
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
            'item_name' => 'required|string|max:255',
            'description' => 'required|string|max:255',
            'item_image' => 'required|mimes:jpg,png|mimetypes:image/jpeg,image/png',
            'categories' => 'required|array',
            // 入れ子の値を許すと中間テーブルの列を書き換えられるため、存在するIDだけを受け付ける
            'categories.*' => 'bail|integer|distinct|exists:categories,id',
            'brand_name' => 'nullable|string|max:255',
            'status' => 'required|integer|between:1,5',
            'price' => 'required|integer|min:0|max:9999999',
        ];
    }

    public function messages()
    {
        return [
            'item_name.required' => ':attributeを入力して下さい',
            'item_name.max' => ':attributeは:max文字以内で入力してください',
            'description.required' => ':attributeを入力して下さい',
            'description.max' => ':attributeは:max文字以内で入力してください',
            'item_image.required' => ':attributeを入力して下さい',
            'item_image.mimes' => ':attributeには、:valuesタイプのファイルを入力してください',
            'item_image.mimetypes' => ':attributeには、:valuesタイプのファイルを指定してください',
            'categories.required' => ':attributeを入力して下さい',
            'categories.array' => ':attributeを正しく選択して下さい',
            'categories.*.integer' => '商品のカテゴリーを正しく選択して下さい',
            'categories.*.distinct' => '商品のカテゴリーを正しく選択して下さい',
            'categories.*.exists' => '商品のカテゴリーを正しく選択して下さい',
            'brand_name.string' => ':attributeを正しく選択して下さい',
            'brand_name.max' => ':attributeは:max文字以内で入力してください',
            'status.required' => ':attributeを入力して下さい',
            'status.integer' => ':attributeを正しく選択して下さい',
            'status.between' => ':attributeを正しく選択して下さい',
            'price.integer' => ':attributeは整数値で入力して下さい',
            'price.min' => ':attributeは:min円以上で入力して下さい',
            'price.max' => ':attributeは:max円以下で入力してください',
        ];
    }

    public function attributes()
    {
        return [
            'item_name' => '商品名',
            'description' => '商品説明',
            'item_image' => '商品画像',
            'categories' => '商品のカテゴリー',
            'brand_name' => 'ブランド名',
            'status' => '商品の状態',
            'price' => '商品価格',
        ];
    }
}
