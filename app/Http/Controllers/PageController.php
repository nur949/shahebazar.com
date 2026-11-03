<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Product;
use App\Models\Subscriber;
use App\Support\Notifier;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function page(string $slug)
    {
        $page = Page::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $view = view()->exists('site.pages.'.$slug) ? 'site.pages.'.$slug : 'site.page';
        return view($view, compact('page'));
    }

    public function contact()
    {
        return view('site.contact', ['page' => Page::where('slug', 'contact')->first()]);
    }

    public function submitContact(Request $request)
    {
        // Honeypot: bots fill every field.
        if ($request->filled('website')) {
            return $request->expectsJson() ? response()->json(['message' => 'Thank you.']) : back();
        }
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'nullable|email|max:160|required_without:phone',
            'phone' => 'nullable|string|max:20|required_without:email',
            'subject' => 'nullable|string|max:160',
            'message' => 'required|string|max:3000',
        ]);
        $msg = ContactMessage::create($data + ['ip' => $request->ip()]);
        Notifier::send('Website message from '.$msg->name, [
            'Name' => $msg->name, 'Email' => $msg->email, 'Phone' => $msg->phone,
            'Subject' => $msg->subject, 'Message' => $msg->message,
        ], $msg->email);
        $thanks = 'Thank you. We will get back to you shortly.';
        return $request->expectsJson() ? response()->json(['message' => $thanks, 'reset' => true]) : back()->with('success', $thanks);
    }

    public function submitWholesale(Request $request)
    {
        // Honeypot: bots fill every field.
        if ($request->filled('website')) {
            return $request->expectsJson() ? response()->json(['message' => 'Thank you.']) : back();
        }
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'business' => 'nullable|string|max:160',
            'email' => 'nullable|email|max:160',
            'phone' => 'required|string|max:20',
            'items' => 'required|string|max:3000',
        ]);
        $lines = array_filter([
            $data['business'] ? 'Business: '.$data['business'] : null,
            'Products and quantities:',
            $data['items'],
        ]);
        $msg = ContactMessage::create([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'],
            'subject' => 'Wholesale request'.($data['business'] ? ' - '.$data['business'] : ''),
            'message' => implode("\n", $lines),
            'ip' => $request->ip(),
        ]);
        Notifier::send('Wholesale request from '.$msg->name, [
            'Name' => $msg->name, 'Business' => $data['business'], 'Phone' => $msg->phone,
            'Email' => $msg->email, 'Products' => $data['items'],
        ], $msg->email);
        $thanks = 'Thank you. Our team will contact you with a wholesale quote shortly.';
        return $request->expectsJson() ? response()->json(['message' => $thanks, 'reset' => true]) : back()->with('success', $thanks);
    }

    public function subscribe(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:160']);
        Subscriber::firstOrCreate(['email' => strtolower($data['email'])], ['ip' => $request->ip()]);
        $msg = 'Thank you for subscribing.';
        return $request->expectsJson() ? response()->json(['message' => $msg]) : back()->with('success', $msg);
    }

    public function faq()
    {
        return view('site.faq', ['faqs' => Faq::active()->get()]);
    }

    /** Attribution for demo photos still in use (public/uploads/seed/credits.json). */
    public function credits()
    {
        $file = public_path('uploads/seed/credits.json');
        $credits = collect(is_file($file) ? json_decode(file_get_contents($file), true) : [])
            ->filter(fn ($c, $key) => is_file(public_path('uploads/seed/'.$key.'.jpg')))
            ->sortKeys();
        return view('site.credits', compact('credits'));
    }

    public function sitemap()
    {
        $urls = collect([route('home'), route('shop'), route('contact'), route('faq'), route('track')]);
        Category::active()->get()->each(fn ($c) => $urls->push(route('collection', $c->slug)));
        Product::active()->get(['slug'])->each(fn ($p) => $urls->push(route('product', $p->slug)));
        Page::where('is_active', true)->where('slug', '!=', 'contact')->get(['slug'])->each(fn ($p) => $urls->push(route('page', $p->slug)));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls->unique() as $u) {
            $xml .= '<url><loc>'.e($u).'</loc></url>';
        }
        $xml .= '</urlset>';
        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
