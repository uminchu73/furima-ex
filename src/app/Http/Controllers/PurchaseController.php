<?php

namespace App\Http\Controllers;

use Stripe\Stripe;
use Stripe\Checkout\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Item;
use App\Models\Purchase;
use App\Http\Requests\PurchaseRequest;

class PurchaseController extends Controller
{
    /**
     * 購入ページ表示
     */
    public function show(Item $item)
    {
        //ユーザー情報に住所をロード
        $user = Auth::user()->load('address');

        return view('purchase', compact('item', 'user'));
    }

    /**
     * 購入処理（Stripe 決済 or テスト環境用の即時購入）
     * - 商品がすでに購入済みかをチェック
     * - テスト環境なら決済を通さず直接購入処理
     * - 本番環境では Stripe セッションを作成して決済ページへ遷移

     */
    public function store(PurchaseRequest $request, Item $item)
    {
        //すでに購入済みの商品は買えないようにする
        if ($item->status == 1) {
            return back()->with('error', 'この商品はすでに購入済みです');
        }

        $user = Auth::user();

        //テスト環境ではStripeを経由せず即購入
        if (app()->environment('testing')) {
            $item->purchaseBy($user, $request->payment_method ?? 2);

            return redirect()->route('home');
        }

        try {
            //まずPurchaseレコードを作成
            $purchase = \App\Models\Purchase::create([
                'user_id' => $user->id,
                'item_id' => $item->id,
                'address_id' => $user->address->id ?? null,
                'payment_method' => $request->payment_method ?? 2,
            ]);

            //Stripe セッション作成
            $session = $purchase->createStripeSession(
                $purchase->payment_method,
                route('purchase.success', ['item' => $item->id, 'purchase' => $purchase->id]),
                route('purchase.cancel', ['item' => $item->id])
            );

            return redirect($session->url); // ←ここで Stripe に飛ばす

        } catch (\Exception $e) {
            return back()->with('error', '購入処理でエラー: ' . $e->getMessage());
        }
    }
    /**
     * 決済成功処理
     */
    public function success(Request $request, Purchase $purchase)
    {
        // まだ購入されていなければ購入処理
        if ($purchase->item->status == 0) {
            $purchase->item->update([
                'status' => 1,
            ]);
            // purchased_at を更新
            $purchase->update(['purchased_at' => now()]);
        }

        return redirect()->route('home');
    }

    /**
     * 決済キャンセル処理
     */
    public function cancel(Item $item)
    {
        return redirect()->route('purchase.show', $item);
    }
}