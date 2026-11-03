<?php

/*
|--------------------------------------------------------------------------
| Admin panel resources
|--------------------------------------------------------------------------
| Every manageable content type is declared here. The generic
| Admin\ResourceController renders list, create and edit screens from these
| definitions.
|
| Field types: text, slug, textarea, richtext, image, file, number, toggle,
| select, belongs, icon, datetime, email, url, list, keyvalue, gallery, money
*/

$active = ['type' => 'toggle', 'label' => 'Active', 'default' => true];
$order = ['type' => 'number', 'label' => 'Sort order', 'default' => 0, 'help' => 'Lower numbers appear first.'];
$seo = [
    'meta_title' => ['type' => 'text', 'label' => 'SEO title', 'group' => 'SEO'],
    'meta_description' => ['type' => 'textarea', 'label' => 'SEO description', 'group' => 'SEO', 'rows' => 2],
];

return [

    'menu' => [
        'Catalogue' => ['products', 'categories', 'coupons'],
        'Customers' => ['customers', 'return-requests', 'reviews', 'stock-alerts', 'subscribers'],
        'Storefront' => ['sliders', 'banners', 'testimonials', 'store-locations', 'pages', 'faqs'],
    ],

    'resources' => [

        'products' => [
            'model' => App\Models\Product::class,
            'title' => 'Products', 'singular' => 'Product', 'icon' => 'bag',
            'search' => ['name', 'sku', 'brand', 'short_description'],
            'filter' => 'category_id',
            'order' => ['sort_order', 'asc'],
            'view_url' => 'product',
            'export' => true,
            'columns' => [
                'image' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'category_id' => ['label' => 'Category', 'type' => 'relation', 'relation' => 'category', 'attribute' => 'name'],
                'price' => ['label' => 'Price', 'type' => 'money'],
                'sale_price' => ['label' => 'Offer', 'type' => 'money'],
                'stock' => ['label' => 'Stock', 'type' => 'stock'],
                'is_hot' => ['label' => 'Hot deal', 'type' => 'toggle'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Product name', 'rules' => 'required|max:200'],
                'slug' => ['type' => 'slug', 'label' => 'URL slug', 'source' => 'name'],
                'category_id' => ['type' => 'belongs', 'label' => 'Category', 'model' => App\Models\Category::class, 'display' => 'name', 'scope' => ['parent_id', null], 'rules' => 'nullable|exists:categories,id', 'col' => 6],
                'subcategory_id' => ['type' => 'belongs', 'label' => 'Sub-category', 'model' => App\Models\Category::class, 'display' => 'name', 'scope' => ['parent_id', '!null'], 'group_by' => 'parent', 'rules' => 'nullable|exists:categories,id', 'col' => 6, 'help' => 'Picking a sub-category also sets its main category.'],
                'brand' => ['type' => 'text', 'label' => 'Brand', 'col' => 4],
                'sku' => ['type' => 'text', 'label' => 'SKU / product code', 'col' => 4],
                'unit' => ['type' => 'text', 'label' => 'Pack size / unit', 'col' => 4, 'help' => 'For example 500 gm, 1 kg, 1 litre, 1 pc.'],
                'price' => ['type' => 'money', 'label' => 'Regular price', 'rules' => 'required|numeric|min:0', 'col' => 4],
                'sale_price' => ['type' => 'money', 'label' => 'Offer price', 'rules' => 'nullable|numeric|min:0|lt:price', 'col' => 4, 'help' => 'Leave empty when not on offer.'],
                'stock' => ['type' => 'number', 'label' => 'Stock quantity', 'default' => 0, 'rules' => 'nullable|integer|min:0', 'col' => 4],
                'wholesale_price' => ['type' => 'money', 'label' => 'Wholesale price', 'rules' => 'nullable|numeric|min:0', 'col' => 6, 'help' => 'Per-unit wholesale price. Set this and a minimum quantity to list the product on the wholesale page.'],
                'wholesale_min' => ['type' => 'number', 'label' => 'Wholesale minimum quantity', 'rules' => 'nullable|integer|min:1', 'col' => 6, 'help' => 'Minimum units a wholesale buyer must order.'],
                'variants' => ['type' => 'list', 'label' => 'Size or weight options', 'rows' => 4, 'help' => 'Optional. One per line as label|price|offer price, for example: 500 gm|650|590 then 1 kg|1250|1120. The first option sets the price shown on cards.'],
                'colors' => ['type' => 'list', 'label' => 'Colours', 'rows' => 3, 'help' => 'Optional. One per line, with an optional swatch after a bar, for example: Black|#1d1d1f'],
                'short_description' => ['type' => 'textarea', 'label' => 'Short description', 'rows' => 3, 'help' => 'Shown next to the price on the product page.'],
                'description' => ['type' => 'richtext', 'label' => 'Full description'],
                'features' => ['type' => 'list', 'label' => 'Highlights', 'help' => 'One highlight per line.'],
                'specifications' => ['type' => 'keyvalue', 'label' => 'Specifications', 'help' => 'Origin, weight, warranty, ingredients and so on.'],
                'image' => ['type' => 'image', 'label' => 'Main image', 'group' => 'Media', 'rules' => 'required_without:id', 'help' => 'Required. Square image, at least 1000 x 1000 px, light background.'],
                'hover_image' => ['type' => 'image', 'label' => 'Hover image', 'group' => 'Media', 'help' => 'Optional. Shown when the shopper hovers a product card.'],
                'gallery' => ['type' => 'gallery', 'label' => 'Gallery images', 'group' => 'Media'],
                'is_hot' => ['type' => 'toggle', 'label' => 'Hot deal (flash deals row)', 'default' => false, 'group' => 'Status'],
                'is_featured' => ['type' => 'toggle', 'label' => 'Shahe pick (featured on home)', 'default' => false, 'group' => 'Status'],
                'is_new' => ['type' => 'toggle', 'label' => 'New arrival', 'default' => true, 'group' => 'Status'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ] + $seo,
        ],

        'categories' => [
            'model' => App\Models\Category::class,
            'title' => 'Categories', 'singular' => 'Category', 'icon' => 'layers',
            'search' => ['name'],
            'filter' => 'parent_id',
            'order' => ['sort_order', 'asc'],
            'view_url' => 'collection',
            'columns' => [
                'image' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'parent_id' => ['label' => 'Parent', 'type' => 'relation', 'relation' => 'parent', 'attribute' => 'name'],
                'products_count' => ['label' => 'Products', 'type' => 'count', 'relation' => 'products'],
                'show_on_home' => ['label' => 'Home row', 'type' => 'toggle'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Category name', 'rules' => 'required|max:120'],
                'slug' => ['type' => 'slug', 'label' => 'URL slug', 'source' => 'name'],
                'parent_id' => ['type' => 'belongs', 'label' => 'Parent category', 'model' => App\Models\Category::class, 'display' => 'name', 'scope' => ['parent_id', null], 'self' => true, 'rules' => 'nullable|exists:categories,id', 'help' => 'Leave empty for a main category. Pick one to make this a sub-category.'],
                'icon' => ['type' => 'icon', 'label' => 'Menu icon', 'help' => 'Shown in the category menu.'],
                'tagline' => ['type' => 'text', 'label' => 'Tagline', 'help' => 'Short line shown on the category banner.'],
                'description' => ['type' => 'textarea', 'label' => 'Description', 'rows' => 4],
                'image' => ['type' => 'image', 'label' => 'Card image', 'group' => 'Media', 'help' => 'Square photo for the category tiles.'],
                'banner' => ['type' => 'image', 'label' => 'Banner image', 'group' => 'Media', 'help' => 'Optional wide image for the category page.'],
                'show_on_home' => ['type' => 'toggle', 'label' => 'Show a product row on the home page', 'default' => false, 'group' => 'Status'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ] + $seo,
        ],

        'coupons' => [
            'model' => App\Models\Coupon::class,
            'title' => 'Coupons', 'singular' => 'Coupon', 'icon' => 'tag',
            'search' => ['code'],
            'order' => ['id', 'desc'],
            'columns' => [
                'code' => ['label' => 'Code', 'type' => 'code'],
                'type' => ['label' => 'Type', 'type' => 'badge'],
                'value' => ['label' => 'Value'],
                'used_count' => ['label' => 'Used'],
                'expires_at' => ['label' => 'Expires', 'type' => 'date'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'code' => ['type' => 'code_upper', 'label' => 'Coupon code', 'rules' => 'required|max:40|alpha_dash', 'col' => 6, 'help' => 'Letters, numbers, dashes. Saved in capitals.'],
                'type' => ['type' => 'select', 'label' => 'Discount type', 'options' => ['percent' => 'Percentage (%)', 'fixed' => 'Fixed amount'], 'default' => 'percent', 'col' => 6],
                'value' => ['type' => 'money', 'label' => 'Discount value', 'rules' => 'required|numeric|min:0', 'col' => 4],
                'min_order' => ['type' => 'money', 'label' => 'Minimum order', 'rules' => 'nullable|numeric|min:0', 'col' => 4],
                'max_discount' => ['type' => 'money', 'label' => 'Maximum discount', 'rules' => 'nullable|numeric|min:0', 'col' => 4, 'help' => 'Optional cap for percentage coupons.'],
                'usage_limit' => ['type' => 'number', 'label' => 'Usage limit', 'default' => null, 'col' => 6, 'help' => 'Leave 0 or empty for unlimited.'],
                'starts_at' => ['type' => 'datetime', 'label' => 'Starts', 'col' => 6, 'group' => 'Schedule'],
                'expires_at' => ['type' => 'datetime', 'label' => 'Expires', 'col' => 6, 'group' => 'Schedule'],
                'is_active' => $active + ['group' => 'Schedule'],
            ],
        ],

        'sliders' => [
            'model' => App\Models\Slider::class,
            'title' => 'Hero slides', 'singular' => 'Slide', 'icon' => 'image',
            'search' => ['title'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'image' => ['type' => 'image'],
                'title' => ['label' => 'Name'],
                'button_url' => ['label' => 'Link'],
                'sort_order' => ['label' => 'Order'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'image' => ['type' => 'image', 'label' => 'Banner image (desktop)', 'rules' => 'required_without:id', 'help' => 'Finished banner artwork with its own text, 1600 x 640 px (5:2). Shown as is, nothing is written over it.'],
                'mobile_image' => ['type' => 'image', 'label' => 'Banner image (phones)', 'help' => 'Optional, 900 x 500 px (9:5). Upload one for every slide so phone banners stay readable.'],
                'title' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120', 'help' => 'For your reference and screen readers, for example Honey offer 15%.'],
                'button_url' => ['type' => 'text', 'label' => 'Link when tapped', 'help' => 'For example /collections/food or /product/padma-hilsa-fish'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],

        'banners' => [
            'model' => App\Models\Banner::class,
            'title' => 'Promo banners', 'singular' => 'Banner', 'icon' => 'tag',
            'search' => ['title'],
            'filter_select' => ['position', App\Models\Banner::POSITIONS],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'image' => ['type' => 'image'],
                'title' => ['label' => 'Title'],
                'position' => ['label' => 'Where', 'type' => 'badge'],
                'sort_order' => ['label' => 'Order'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'position' => ['type' => 'select', 'label' => 'Where it shows', 'options' => App\Models\Banner::POSITIONS, 'default' => 'hero'],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'rules' => 'required_without:id', 'help' => 'Finished artwork with its own text. Beside the slider (only the first one shows, tall): 800 x 656 px. Mid page and shop: 1600 x 560 px.'],
                'title' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120', 'help' => 'For your reference and screen readers.'],
                'url' => ['type' => 'text', 'label' => 'Link when tapped', 'help' => 'For example /collections/fish-meat'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],

        'testimonials' => [
            'model' => App\Models\Testimonial::class,
            'title' => 'Reviews', 'singular' => 'Review', 'icon' => 'star',
            'search' => ['name', 'quote'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'image' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'location' => ['label' => 'Location'],
                'rating' => ['label' => 'Rating'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Customer name', 'rules' => 'required|max:120', 'col' => 6],
                'location' => ['type' => 'text', 'label' => 'Location', 'col' => 6],
                'quote' => ['type' => 'textarea', 'label' => 'Review', 'rules' => 'required|max:1000', 'rows' => 4],
                'rating' => ['type' => 'select', 'label' => 'Rating', 'options' => [5 => '5 stars', 4 => '4 stars', 3 => '3 stars'], 'default' => 5],
                'image' => ['type' => 'image', 'label' => 'Photo', 'group' => 'Media'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],

        'pages' => [
            'model' => App\Models\Page::class,
            'title' => 'Pages', 'singular' => 'Page', 'icon' => 'file-text',
            'search' => ['title', 'content'],
            'order' => ['title', 'asc'],
            'view_url' => 'page',
            'protect_delete' => 'is_system',
            'columns' => [
                'title' => ['label' => 'Title'],
                'slug' => ['label' => 'URL', 'type' => 'code'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'required|max:160'],
                'slug' => ['type' => 'slug', 'label' => 'URL slug', 'source' => 'title', 'lock' => 'is_system'],
                'subtitle' => ['type' => 'text', 'label' => 'Subtitle'],
                'content' => ['type' => 'richtext', 'label' => 'Content'],
                'image' => ['type' => 'image', 'label' => 'Header image', 'group' => 'Media'],
                'is_active' => $active + ['group' => 'Status'],
            ] + $seo,
        ],

        'faqs' => [
            'model' => App\Models\Faq::class,
            'title' => 'FAQs', 'singular' => 'FAQ', 'icon' => 'headset',
            'search' => ['question', 'answer'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'question' => ['label' => 'Question'],
                'sort_order' => ['label' => 'Order'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'question' => ['type' => 'text', 'label' => 'Question', 'rules' => 'required|max:250'],
                'answer' => ['type' => 'textarea', 'label' => 'Answer', 'rules' => 'required', 'rows' => 5],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],

        'subscribers' => [
            'model' => App\Models\Subscriber::class,
            'title' => 'Subscribers', 'singular' => 'Subscriber', 'icon' => 'mail',
            'search' => ['email'],
            'order' => ['id', 'desc'],
            'export' => true,
            'columns' => [
                'email' => ['label' => 'Email'],
                'created_at' => ['label' => 'Subscribed', 'type' => 'date'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'email' => ['type' => 'email', 'label' => 'Email', 'rules' => 'required|email|max:160'],
                'is_active' => $active,
            ],
        ],

        'customers' => [
            'model' => App\Models\Customer::class,
            'title' => 'Customer accounts', 'singular' => 'Customer', 'icon' => 'users',
            'search' => ['name', 'phone', 'email'],
            'order' => ['id', 'desc'],
            'export' => true,
            'columns' => [
                'name' => ['label' => 'Name'],
                'phone' => ['label' => 'Mobile'],
                'email' => ['label' => 'Email'],
                'orders_count' => ['label' => 'Orders', 'type' => 'count', 'relation' => 'orders'],
                'created_at' => ['label' => 'Joined', 'type' => 'date'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Full name', 'rules' => 'required|max:120', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Mobile number', 'rules' => 'required|max:20', 'col' => 6, 'help' => 'Used to sign in.'],
                'email' => ['type' => 'email', 'label' => 'Email', 'rules' => 'nullable|email|max:160'],
                'address' => ['type' => 'textarea', 'label' => 'Address', 'rows' => 2],
                'city' => ['type' => 'text', 'label' => 'City / district', 'col' => 6],
                'area' => ['type' => 'select', 'label' => 'Delivery area', 'options' => ['' => 'Not set', 'inside' => 'Inside Dhaka', 'outside' => 'Outside Dhaka'], 'col' => 6],
                'is_active' => ['type' => 'toggle', 'label' => 'Can sign in', 'default' => true, 'group' => 'Status', 'help' => 'Turn off to block this account.'],
            ],
        ],

        'reviews' => [
            'model' => App\Models\Review::class,
            'title' => 'Product reviews', 'singular' => 'Review', 'icon' => 'star',
            'search' => ['name', 'comment', 'phone'],
            'filter_select' => ['is_approved', ['0' => 'Waiting', '1' => 'Approved']],
            'order' => ['id', 'desc'],
            'columns' => [
                'name' => ['label' => 'Customer'],
                'product_id' => ['label' => 'Product', 'type' => 'relation', 'relation' => 'product', 'attribute' => 'name'],
                'rating' => ['label' => 'Stars'],
                'comment' => ['label' => 'Review'],
                'created_at' => ['label' => 'Date', 'type' => 'date'],
                'is_approved' => ['label' => 'Approved', 'type' => 'toggle'],
            ],
            'fields' => [
                'product_id' => ['type' => 'belongs', 'label' => 'Product', 'model' => App\Models\Product::class, 'display' => 'name', 'rules' => 'required|exists:products,id'],
                'name' => ['type' => 'text', 'label' => 'Customer name', 'rules' => 'required|max:80', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Phone', 'col' => 6],
                'rating' => ['type' => 'select', 'label' => 'Rating', 'options' => [5 => '5 stars', 4 => '4 stars', 3 => '3 stars', 2 => '2 stars', 1 => '1 star'], 'default' => 5],
                'comment' => ['type' => 'textarea', 'label' => 'Review', 'rules' => 'required|max:1500', 'rows' => 5],
                'is_approved' => ['type' => 'toggle', 'label' => 'Approved (visible on the site)', 'default' => true, 'group' => 'Status'],
            ],
        ],

        'stock-alerts' => [
            'model' => App\Models\StockAlert::class,
            'title' => 'Restock alerts', 'singular' => 'Restock alert', 'icon' => 'clock',
            'search' => ['contact'],
            'filter' => 'product_id',
            'order' => ['id', 'desc'],
            'export' => true,
            'columns' => [
                'contact' => ['label' => 'Phone or email'],
                'product_id' => ['label' => 'Product', 'type' => 'relation', 'relation' => 'product', 'attribute' => 'name'],
                'created_at' => ['label' => 'Requested', 'type' => 'date'],
                'is_notified' => ['label' => 'Notified', 'type' => 'toggle'],
            ],
            'fields' => [
                'product_id' => ['type' => 'belongs', 'label' => 'Product', 'model' => App\Models\Product::class, 'display' => 'name', 'rules' => 'required|exists:products,id'],
                'contact' => ['type' => 'text', 'label' => 'Phone or email', 'rules' => 'required|max:120'],
                'is_notified' => ['type' => 'toggle', 'label' => 'Customer notified', 'default' => false],
            ],
        ],

        'return-requests' => [
            'model' => App\Models\ReturnRequest::class,
            'title' => 'Returns and exchanges', 'singular' => 'Request', 'icon' => 'refresh',
            'search' => ['order_number', 'name', 'phone'],
            'filter_select' => ['status', App\Models\ReturnRequest::STATUSES],
            'order' => ['id', 'desc'],
            'columns' => [
                'order_number' => ['label' => 'Order', 'type' => 'code'],
                'name' => ['label' => 'Customer'],
                'phone' => ['label' => 'Phone'],
                'type' => ['label' => 'Type', 'type' => 'badge'],
                'reason' => ['label' => 'Reason'],
                'status' => ['label' => 'Status', 'type' => 'badge'],
                'created_at' => ['label' => 'Date', 'type' => 'date'],
            ],
            'fields' => [
                'order_number' => ['type' => 'text', 'label' => 'Order number', 'rules' => 'required|max:30', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Phone', 'rules' => 'required|max:20', 'col' => 6],
                'name' => ['type' => 'text', 'label' => 'Customer name', 'rules' => 'required|max:120', 'col' => 6],
                'type' => ['type' => 'select', 'label' => 'Type', 'options' => ['exchange' => 'Exchange', 'return' => 'Return'], 'col' => 6],
                'reason' => ['type' => 'text', 'label' => 'Reason', 'rules' => 'required|max:200'],
                'details' => ['type' => 'textarea', 'label' => 'Customer details', 'rows' => 4],
                'status' => ['type' => 'select', 'label' => 'Status', 'options' => App\Models\ReturnRequest::STATUSES, 'default' => 'new', 'group' => 'Handling'],
                'admin_note' => ['type' => 'textarea', 'label' => 'Private note', 'rows' => 4, 'group' => 'Handling'],
            ],
        ],

        'store-locations' => [
            'model' => App\Models\StoreLocation::class,
            'title' => 'Store locations', 'singular' => 'Store', 'icon' => 'map-pin',
            'search' => ['name', 'address'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'image' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'phone' => ['label' => 'Phone'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Store name', 'rules' => 'required|max:120'],
                'address' => ['type' => 'textarea', 'label' => 'Address', 'rules' => 'required', 'rows' => 2],
                'hours' => ['type' => 'textarea', 'label' => 'Opening hours', 'rows' => 3, 'help' => 'One line per schedule, for example: Sat to Thu: 11 AM to 9 PM'],
                'off_day' => ['type' => 'text', 'label' => 'Weekly off day', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Phone', 'col' => 6],
                'map_url' => ['type' => 'url', 'label' => 'Google Maps link', 'help' => 'Used for the Get directions button.'],
                'image' => ['type' => 'image', 'label' => 'Store photo', 'group' => 'Media'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],
    ],
];
