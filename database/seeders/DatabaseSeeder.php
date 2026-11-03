<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Slider;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'admin@shahibazaar.com'], [
            'name' => 'Shahe Admin',
            'password' => env('SEED_ADMIN_PASSWORD') ?: \Illuminate\Support\Str::password(20),
            'is_admin' => true,
        ]);
        $this->call(AdminRbacSeeder::class);

        $this->settings();
        $this->catalogue();
        $this->content();

        Cache::forget('site_settings');
    }

    protected function settings(): void
    {
        $settings = [
            'site_name' => 'Shahe Bazar',
            'site_tagline' => 'Royal Choice. Everyday Value.',
            'logo' => 'uploads/brand/logo-full-en.png',
            'logo_alt' => 'uploads/brand/logo-full-bn.png',
            'hotline' => '09678-000000',
            'hotline_hours' => '9 AM to 11 PM',
            'announcement' => 'Free delivery inside Dhaka on orders over Tk 2,000. Cash on delivery all over Bangladesh.',
            'announcement_link_text' => 'See offers',
            'announcement_link_url' => '/shop?sale=1',
            'search_popular' => "Honey\nGhee\nHilsa\nDates\nAirbuds\nDiapers\nRice",
            'currency_symbol' => 'Tk',
            'shipping_inside_dhaka' => '70',
            'shipping_outside_dhaka' => '130',
            'free_shipping_min' => '2000',
            'delivery_time' => 'Inside Dhaka 24 to 48 hours, outside Dhaka 2 to 4 days',
            'low_stock_threshold' => '5',
            'bkash_enabled' => '1',
            'bkash_number' => '01700000000',
            'bkash_type' => 'Personal',
            'bkash_instructions' => 'Your order is confirmed after we match the transaction ID.',
            'nagad_enabled' => '1',
            'nagad_number' => '01700000000',
            'nagad_type' => 'Personal',
            'checkout_note' => 'Our team will call to confirm your order before dispatch.',
            'flash_sale_show' => '1',
            'flash_sale_title' => 'Hot deals',
            'flash_sale_ends_at' => now('Asia/Dhaka')->addDays(3)->setTime(23, 59)->format('Y-m-d H:i:s'),
            'feature_1_title' => 'Delivery all over Bangladesh', 'feature_1_text' => '24 to 48 hours inside Dhaka',
            'feature_2_title' => 'Cash on delivery', 'feature_2_text' => 'Or pay with bKash and Nagad',
            'feature_3_title' => '100% genuine products', 'feature_3_text' => 'Checked by hand before packing',
            'feature_4_title' => 'Hotline every day', 'feature_4_text' => '9 AM to 11 PM, real people',
            'home_products_count' => '10',
            'home_featured_title' => 'Shahe picks',
            'home_featured_text' => 'Our team\'s favourites this week, from pantry to gadgets.',
            'home_story_title' => 'A *royal bazaar* for every home',
            'newsletter_title' => 'Get the weekly bazaar list',
            'newsletter_text' => 'Fresh arrivals, member prices and seasonal offers, once a week. No spam.',
            'phone' => '+880 1700 000000',
            'email' => 'info@shahebazar.com',
            'order_email' => 'sales@shahebazar.com',
            'whatsapp' => '8801700000000',
            'address' => 'Dhaka, Bangladesh',
            'business_hours' => 'Every day, 9:00 AM to 11:00 PM',
            'facebook' => 'https://facebook.com/',
            'instagram' => 'https://instagram.com/',
            'youtube' => 'https://youtube.com/',
            'meta_title' => 'Shahe Bazar | Online Grocery, Gadgets and Daily Needs in Bangladesh',
            'meta_description' => 'Shop honey, ghee, rice, fresh fish and meat, gadgets, baby care, cosmetics and more at Shahe Bazar. Cash on delivery across Bangladesh.',
            'og_image' => 'uploads/brand/festival.jpg',
            'auth_image' => 'uploads/brand/festival.jpg',
        ];
        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    protected function catalogue(): void
    {
        $catalog = require __DIR__.'/data/catalog.php';
        $copy = require __DIR__.'/data/copy.php';
        $seed = fn (string $path) => is_file(public_path($path)) ? $path : null;
        $n = 0;

        foreach ($catalog as $ci => $c) {
            $cat = Category::updateOrCreate(['slug' => $c['slug']], [
                'parent_id' => null,
                'name' => $c['name'],
                'icon' => $c['icon'],
                'tagline' => $c['tagline'],
                'description' => $c['tagline'].'. Every item is checked before it leaves our warehouse.',
                'image' => $seed('uploads/seed/category-art/'.$c['slug'].'.svg'),
                'show_on_home' => $c['home'],
                'sort_order' => $ci,
                'is_active' => true,
                'meta_title' => $c['name'].' online in Bangladesh',
            ]);

            $subs = [];
            foreach ($c['subs'] as $si => $sub) {
                $subs[$sub] = Category::updateOrCreate(['slug' => Str::slug($c['slug'].'-'.$sub)], [
                    'parent_id' => $cat->id,
                    'name' => $sub,
                    'sort_order' => $si,
                    'is_active' => true,
                ]);
            }

            foreach ($c['products'] as $pi => $p) {
                $n++;
                $slug = Str::slug($p['name']);
                $flags = $p['flags'] ?? [];
                $sub = $subs[$p['sub']] ?? null;
                [$short, $long] = $copy[$c['slug']] ?? ['', ''];
                $long = str_replace(':name', $p['name'], $long);
                Product::updateOrCreate(['slug' => $slug], [
                    'category_id' => $cat->id,
                    'subcategory_id' => $sub?->id,
                    'name' => $p['name'],
                    'sku' => 'SB-'.strtoupper(substr(preg_replace('/[^a-z]/i', '', $c['slug']), 0, 3)).'-'.str_pad((string) ($pi + 1), 3, '0', STR_PAD_LEFT),
                    'brand' => $p['brand'] ?? null,
                    'unit' => isset($p['variants']) ? explode('|', $p['variants'][0])[0] : $p['unit'],
                    'short_description' => $short,
                    'description' => '<p>'.e($long).'</p>',
                    'price' => $p['price'],
                    'sale_price' => $p['sale'],
                    'stock' => [40, 24, 12, 4, 60][$n % 5],
                    'colors' => $p['colors'] ?? null,
                    'variants' => $p['variants'] ?? null,
                    'features' => null,
                    'specifications' => array_values(array_filter([
                        ['label' => 'Category', 'value' => $c['name'].($sub ? ' / '.$sub->name : '')],
                        ['label' => 'Pack size', 'value' => isset($p['variants']) ? implode(', ', array_map(fn ($v) => explode('|', $v)[0], $p['variants'])) : $p['unit']],
                        ['label' => 'Origin', 'value' => in_array($c['slug'], ['imported-products'], true) ? 'Imported' : 'Bangladesh'],
                    ])),
                    'image' => $seed('uploads/seed/products/'.$slug.'.jpg'),
                    'is_featured' => in_array('featured', $flags, true),
                    'is_new' => in_array('new', $flags, true),
                    'is_hot' => in_array('hot', $flags, true),
                    'is_active' => true,
                    'sort_order' => $pi,
                    'sold' => in_array('hot', $flags, true) ? 30 + ($n * 7) % 90 : ($n * 3) % 20,
                    'views' => 50 + ($n * 13) % 400,
                ]);
            }
        }

        // A few approved reviews so ratings show on cards and product pages.
        $sample = [
            ['Farhana Akter', 5, 'Exactly as described and very well packed. Delivery came the next day.'],
            ['Mahmud Hasan', 5, 'Quality is excellent. I have ordered three times now and will order again.'],
            ['Sadia Rahman', 4, 'Good product and fair price. The rider called before coming, very helpful.'],
        ];
        foreach (Product::where('is_featured', true)->take(12)->get() as $i => $product) {
            foreach (array_slice($sample, 0, 2 + $i % 2) as [$name, $rating, $comment]) {
                Review::firstOrCreate(['product_id' => $product->id, 'name' => $name], ['rating' => $rating, 'comment' => $comment, 'is_approved' => true]);
            }
            $product->refreshRating();
        }

        Coupon::updateOrCreate(['code' => 'SHAHE10'], [
            'type' => 'percent', 'value' => 10, 'min_order' => 1000, 'max_discount' => 300, 'is_active' => true,
        ]);
    }

    protected function content(): void
    {
        // Image-only banners: the artwork (uploads/seed/banners/hero-*.jpg) carries the text. Title is the alt text.
        $slides = [
            ['Sundarban natural honey, from Tk 590', '/collections/food-honey', 'hero-honey'],
            ['Padma hilsa, cleaned and cut', '/collections/fish-meat', 'hero-fish'],
            ['Up to 25% off on gadgets', '/collections/gadget', 'hero-gadget'],
        ];
        foreach ($slides as $i => [$title, $url, $img]) {
            $desk = 'uploads/seed/banners/'.$img.'.jpg';
            $mob = 'uploads/seed/banners/'.$img.'-m.jpg';
            Slider::updateOrCreate(['sort_order' => $i], [
                'title' => $title, 'button_url' => $url,
                'image' => is_file(public_path($desk)) ? $desk : null,
                'mobile_image' => is_file(public_path($mob)) ? $mob : null,
                'is_active' => true,
            ]);
        }

        $banners = [
            ['hero', null, 'Pahari products from the Hill Tracts', null, '/collections/pahari-products', 'uploads/seed/banners/hero-side-tall.jpg'],
            ['hero', null, 'Free delivery inside Dhaka over Tk 2,000', null, '/shop', 'uploads/seed/banners/hero-delivery.jpg'],
            ['middle', null, 'Kitchen week, save up to 20%', null, '/collections/kitchen-appliances', 'uploads/seed/banners/mid-kitchen.jpg'],
            ['middle', null, 'Baby care essentials', null, '/collections/baby-care', 'uploads/seed/banners/mid-baby.jpg'],
        ];
        foreach ($banners as $i => [$pos, $eyebrow, $title, $sub, $url, $img]) {
            Banner::updateOrCreate(['position' => $pos, 'sort_order' => $i], [
                'eyebrow' => $eyebrow, 'title' => $title, 'subtitle' => $sub, 'button_text' => 'Shop now', 'url' => $url,
                'tone' => 'light', 'image' => is_file(public_path($img)) ? $img : null, 'is_active' => true,
            ]);
        }

        $reviews = [
            ['Tahmina Chowdhury', 'Dhanmondi, Dhaka', 'The Sundarban honey is the real thing. My mother checked it the old way and was impressed. Delivery was quick too.'],
            ['Arif Hossain', 'Agrabad, Chattogram', 'Ordered hilsa and beef together. Both came well packed in ice, cleaned exactly as I asked.'],
            ['Nusrat Jahan', 'Sylhet', 'Love that I can buy diapers, groceries and a phone charger in one order. Cash on delivery makes it easy.'],
            ['Imran Kabir', 'Uttara, Dhaka', 'The airbuds were genuine and cheaper than the market. The hotline team answered every question.'],
            ['Rokeya Begum', 'Rajshahi', 'Pahari turmeric has a colour and smell you cannot find in the shops. Will order again.'],
        ];
        foreach ($reviews as $i => [$name, $loc, $quote]) {
            Testimonial::updateOrCreate(['name' => $name], ['location' => $loc, 'quote' => $quote, 'rating' => 5, 'sort_order' => $i, 'is_active' => true]);
        }

        $pages = [
            'about-us' => ['About Shahe Bazar', 'A royal bazaar for every home.', '<p>Shahe Bazar brings the best of the bazaar to your door: pure honey and ghee, fresh fish and meat, daily groceries, gadgets, baby care, beauty and much more.</p><h3>What we promise</h3><ul><li>Genuine products from trusted makers and suppliers.</li><li>Every order checked by hand before it is packed.</li><li>Fair prices, with cash on delivery across Bangladesh.</li><li>A hotline answered by real people, every day.</li></ul><p>Thank you for shopping with us.</p>'],
            'contact' => ['Contact', 'We are here to help.', null],
            'delivery-policy' => ['Delivery Policy', null, '<p>We deliver across all 64 districts of Bangladesh.</p><ul><li>Inside Dhaka: 24 to 48 hours.</li><li>Outside Dhaka: 2 to 4 working days.</li></ul><p>Delivery charges are shown at checkout. Fresh fish and meat are delivered in insulated packaging. Our team calls to confirm every order before dispatch.</p>'],
            'return-policy' => ['Return and Refund Policy', null, '<p>Please check your parcel in front of the delivery person. If anything is damaged, missing or not what you ordered, return it on the spot or contact us within 24 hours.</p><p>Electronics have a 7 day replacement warranty for manufacturing faults. Fresh food can only be returned at the time of delivery.</p>'],
            'privacy-policy' => ['Privacy Policy', null, '<p>We only collect the information needed to process and deliver your order: your name, phone number, address and optional email. We never sell your data.</p>'],
            'terms-and-conditions' => ['Terms and Conditions', null, '<p>By placing an order you agree to provide accurate delivery information and to receive a confirmation call from our team. Prices and availability may change without notice.</p>'],
        ];
        foreach ($pages as $slug => [$title, $subtitle, $content]) {
            Page::updateOrCreate(['slug' => $slug], [
                'title' => $title, 'subtitle' => $subtitle, 'content' => $content,
                'is_system' => true, 'is_active' => true,
                'image' => $slug === 'about-us' ? 'uploads/brand/festival.jpg' : null,
            ]);
        }

        $faqs = [
            ['How long does delivery take?', 'Inside Dhaka orders arrive in 24 to 48 hours. Outside Dhaka orders take 2 to 4 working days.'],
            ['Do you offer cash on delivery?', 'Yes. Cash on delivery is available all over Bangladesh. You can also pay in advance with bKash or Nagad.'],
            ['Can I check the product before paying?', 'Yes. Please open and check your parcel in front of the delivery person before you pay.'],
            ['How are fish and meat delivered?', 'Fish and meat are cleaned and cut to order, then packed with ice in insulated bags so they arrive fresh.'],
            ['How do I return a product?', 'Return it to the delivery person on the spot, or send a return request from the Return or exchange page within 24 hours.'],
            ['Do you take bulk or corporate orders?', 'Yes. Call our hotline or send us a message with the products and quantities you need.'],
        ];
        foreach ($faqs as $i => [$q, $a]) {
            Faq::updateOrCreate(['question' => $q], ['answer' => $a, 'sort_order' => $i, 'is_active' => true]);
        }
    }
}
