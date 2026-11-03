<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LandingPageController extends Controller
{
    public function index()
    {
        $pages = LandingPage::with('product')->latest()->paginate(20);

        return view('admin.landing.index', compact('pages'));
    }

    public function create()
    {
        $products = Product::orderBy('name')->get();

        return view('admin.landing.form', ['page' => new LandingPage, 'products' => $products]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['title']);

        $page = LandingPage::create($data);

        return redirect()->route('admin.landing.index')->with('success', 'Landing page created: /lp/'.$page->slug);
    }

    public function edit(LandingPage $landing)
    {
        $products = Product::orderBy('name')->get();

        return view('admin.landing.form', ['page' => $landing, 'products' => $products]);
    }

    public function update(Request $request, LandingPage $landing)
    {
        $landing->update($this->validated($request));

        return redirect()->route('admin.landing.index')->with('success', 'Landing page updated.');
    }

    public function toggle(LandingPage $landing)
    {
        $landing->update(['is_active' => ! $landing->is_active]);

        return back()->with('success', 'Landing page '.($landing->is_active ? 'activated' : 'deactivated').'.');
    }

    public function destroy(LandingPage $landing)
    {
        $landing->delete();

        return back()->with('success', 'Landing page deleted.');
    }

    private function validated(Request $request): array
    {
        $type = $request->input('type', 'product');

        $data = $request->validate([
            'type' => 'required|in:product,donation',
            'product_id' => ($type === 'product' ? 'required' : 'nullable').'|exists:products,id',
            'title' => 'required|string|max:150',
            'headline' => 'required|string|max:255',
            'sub_headline' => 'nullable|string|max:255',
            'video_url' => 'nullable|string|max:255',
            'content' => 'nullable|string',
            'features' => 'nullable|string|max:3000',
            'offer_price' => 'nullable|numeric|min:0',
            'goal_amount' => 'nullable|numeric|min:0',
            'raised_amount' => 'nullable|numeric|min:0',
            'preset_amounts' => ['nullable', 'string', 'max:120', 'regex:/^[0-9,\s]*$/'],
            'cta_text' => 'nullable|string|max:60',
            'is_active' => 'nullable|boolean',
        ]);

        $data['content'] = ! empty($data['content']) ? \App\Support\Sanitizer::html(clean_dashes($data['content'])) : null;

        return $data + ['is_active' => $request->boolean('is_active')];
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug(Str::ascii($title)) ?: 'landing';
        $slug = $base;
        $n = 1;
        while (LandingPage::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$n);
        }

        return $slug;
    }
}
