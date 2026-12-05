<?php

namespace App\Http\Controllers;

use App\Http\Requests\ItemRequest;
use Illuminate\Support\Facades\Auth;
use App\Models\Category;
use App\Models\Item;

class SellController extends Controller
{
    // 商品出品画面
    public function sell()
    {
        $categories = Category::all();
        $user = Auth::user();
        return view('sell', compact('categories', 'user'));
    }

    // 商品出品画面
    public function create(ItemRequest $request, Item $item_data)
    {
        $user = Auth::user();
        $data = $request->all();

        $dir = 'images';
        // 利用者が付けたファイル名は使わず、サーバー側で名前と拡張子(中身から判定)を決める
        $file_name = basename($request->file('item_image')->store('public/' . $dir));

        $item_data->itemStore($user->id, $data, $dir, $file_name);

        // 中間テーブルの同期
        Item::find($item_data->id)->categories()->sync(array_values($data['categories']));

        return redirect('/mypage?tab=sell');
    }
}
