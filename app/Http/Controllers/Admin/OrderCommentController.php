<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderCommentController extends Controller
{
    public function index(Order $order)
    {
        $this->authorizeOrder($order);

        return response()->json([
            'ok' => true,
            'invoice' => $order->order_number,
            'comments' => $order->comments()->get()->map(fn ($c) => [
                'author' => $c->author_name,
                'body' => $c->body,
                'time' => $c->created_at->format('d M Y, h:i A'),
                'ago' => $c->created_at->diffForHumans(),
            ]),
        ]);
    }

    public function store(Request $request, Order $order)
    {
        $this->authorizeOrder($order);

        $data = $request->validate(['body' => 'required|string|max:1000']);
        $user = auth()->user();

        $comment = $order->comments()->create([
            'user_id' => $user->id,
            'author_name' => $user->name,
            'body' => $data['body'],
        ]);

        return response()->json([
            'ok' => true,
            'comment' => [
                'author' => $comment->author_name,
                'body' => $comment->body,
                'time' => $comment->created_at->format('d M Y, h:i A'),
                'ago' => $comment->created_at->diffForHumans(),
            ],
            'count' => $order->comments()->count(),
        ]);
    }

    // Call agents may only touch orders assigned to them.
    private function authorizeOrder(Order $order): void
    {
        $user = auth()->user();

        if ($user->is_admin) {
            return;
        }

        $scopedAgent = $user->role
            && $user->role->hasModule('callcenter')
            && ! $user->role->hasPermission('callcenter-assign');

        abort_if($scopedAgent && $order->assigned_to !== $user->id, 403, 'This order is not assigned to you.');
    }
}
