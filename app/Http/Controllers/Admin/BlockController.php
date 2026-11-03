<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedEntry;
use Illuminate\Http\Request;

class BlockController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $entries = BlockedEntry::when($q !== '', fn ($query) => $query
            ->where('value', 'like', "%{$q}%")->orWhere('reason', 'like', "%{$q}%"))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.blocks.index', compact('entries', 'q'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:ip,device',
            'value' => 'required|string|max:100',
            'reason' => 'required|string|max:255',
        ]);

        BlockedEntry::updateOrCreate(
            ['type' => $data['type'], 'value' => trim($data['value'])],
            ['reason' => $data['reason']]
        );

        return back()->with('success', strtoupper($data['type']).' blocked: '.$data['value']);
    }

    public function destroy(BlockedEntry $block)
    {
        $block->delete();

        return back()->with('success', 'Block removed. Access restored.');
    }

    // Block the IP or device behind a batch of selected orders in one go.
    public function bulkBlock(Request $request)
    {
        abort_unless(auth()->user()->canSection('settings'), 403, 'You do not have permission to block IPs/devices.');

        $data = $request->validate([
            'type' => 'required|in:ip,device',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'reason' => 'nullable|string|max:255',
        ]);

        $column = $data['type'] === 'ip' ? 'ip' : 'device_id';
        $reason = trim((string) ($data['reason'] ?? '')) ?: 'Bulk blocked from order list';

        $values = \App\Models\Order::whereIn('id', $data['ids'])
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->pluck($column)
            ->unique()
            ->values();

        foreach ($values as $value) {
            BlockedEntry::updateOrCreate(
                ['type' => $data['type'], 'value' => $value],
                ['reason' => $reason]
            );
        }

        $label = $data['type'] === 'ip' ? 'IP(s)' : 'device(s)';
        $msg = $values->count().' unique '.$label.' blocked from '.count($data['ids']).' order(s).';
        if ($values->isEmpty()) {
            $msg = 'None of the selected orders have a recorded '.($data['type'] === 'ip' ? 'IP' : 'device ID').' to block.';
        }

        return back()->with($values->isEmpty() ? 'error' : 'success', $msg);
    }
}
