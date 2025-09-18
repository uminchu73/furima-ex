<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'item_id',
        'address_id',
        'payment_method',
        'purchased_at',
    ];

    /**
     * 購入は1人のユーザーに属する（買った人）
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 購入は1つの商品に属する
     */
    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * 購入は1つの住所に属する
     */
    public function address()
    {
        return $this->belongsTo(Address::class);
    }

    /**
     * Checkout セッション
     */
    public function createStripeSession(int $paymentMethod, $successUrl, $cancelUrl)
    {
        // リレーションロード
        $this->load('item');

        \Stripe\Stripe::setApiKey(config('services.stripe.secret'));

        $map = [
            1 => 'konbini',
            2 => 'card',
        ];

        $stripePaymentMethod = $map[$paymentMethod] ?? 'card';

        return \Stripe\Checkout\Session::create([
            'payment_method_types' => [$stripePaymentMethod],
            'line_items' => [[
                'price_data' => [
                    'currency' => 'jpy',
                    'product_data' => ['name' => $this->item->title],
                    'unit_amount' => $this->item->price,
                ],
                'quantity' => 1,
            ]],
            'mode' => 'payment',
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
        ]);
    }


}