<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\StockAlert;
use App\Models\StoreLocation;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Customer interactions outside the cart: reviews, restock alerts, stores and returns. */
class EngageController extends Controller
{
    public function review(Request $request, string $slug)
    {
        $product = Product::active()->where('slug', $slug)->firstOrFail();
        if ($request->filled('website')) {
            return response()->json(['message' => 'Thank you for your review.']);
        }
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'phone' => 'nullable|string|max:20',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|min:5|max:1500',
        ]);
        $product->reviews()->create([
            'name' => clean_dashes($data['name']),
            'phone' => $data['phone'] ?? null,
            'rating' => $data['rating'],
            'comment' => clean_dashes($data['comment']),
            'is_approved' => setting('reviews_auto_approve') === '1',
            'ip' => $request->ip(),
        ]);
        $msg = setting('reviews_auto_approve') === '1'
            ? 'Thank you. Your review is now live.'
            : 'Thank you. Your review will appear after a quick check.';
        return response()->json(['message' => $msg]);
    }

    public function notify(Request $request, string $slug)
    {
        $product = Product::active()->where('slug', $slug)->firstOrFail();
        $data = $request->validate(['contact' => 'required|string|max:120']);
        $contact = trim($data['contact']);
        $phone = bd_phone($contact);
        if (! $phone && ! filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['contact' => 'Enter a valid mobile number or email address.']);
        }
        StockAlert::firstOrCreate(['product_id' => $product->id, 'contact' => $phone ?: strtolower($contact)], ['ip' => $request->ip()]);
        return response()->json(['message' => 'Done. We will let you know as soon as it is back.']);
    }

    public function stores()
    {
        return view('site.stores', ['stores' => StoreLocation::active()->get()]);
    }

    public function returnForm()
    {
        return view('site.return-request', ['reasons' => ReturnRequest::REASONS]);
    }

    public function submitReturn(Request $request)
    {
        $data = $request->validate([
            'order_number' => 'required|string|max:30',
            'phone' => 'required|string|max:20',
            'name' => 'required|string|max:120',
            'type' => 'required|in:exchange,return',
            'reason' => 'required|in:'.implode(',', ReturnRequest::REASONS),
            'details' => 'nullable|string|max:2000',
        ]);
        $phone = bd_phone($data['phone']);
        $order = Order::where('order_number', strtoupper(trim($data['order_number'])))->where('phone', $phone ?? '-')->first();
        if (! $order) {
            throw ValidationException::withMessages(['order_number' => 'We could not find an order with this number and mobile.']);
        }
        $req = ReturnRequest::create([
            'order_number' => $order->order_number,
            'name' => clean_dashes($data['name']),
            'phone' => $phone,
            'type' => $data['type'],
            'reason' => $data['reason'],
            'details' => $data['details'] ? clean_dashes($data['details']) : null,
            'ip' => $request->ip(),
        ]);
        Notifier::send(ucfirst($req->type).' request for '.$req->order_number, [
            'Order' => $req->order_number, 'Name' => $req->name, 'Phone' => $req->phone,
            'Type' => $req->type, 'Reason' => $req->reason, 'Details' => $req->details,
        ]);
        $msg = 'Request received. Our team will call you within one working day.';
        return $request->expectsJson() ? response()->json(['message' => $msg, 'reset' => true]) : back()->with('success', $msg);
    }
}
