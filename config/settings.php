<?php

/*
| Site settings, grouped into admin tabs. Field types match config/admin.php.
*/

return [

    'general' => [
        'title' => 'General', 'icon' => 'settings',
        'fields' => [
            'site_name' => ['type' => 'text', 'label' => 'Store name'],
            'site_tagline' => ['type' => 'text', 'label' => 'Tagline'],
            'logo' => ['type' => 'image', 'label' => 'Logo', 'help' => 'Main logo. Also used as the browser favicon.'],
            'logo_alt' => ['type' => 'image', 'label' => 'Second logo (Bangla)', 'help' => 'Optional. Shown in turn with the main logo everywhere: header, footer, loader, admin panel.'],
            'favicon' => ['type' => 'image', 'label' => 'Favicon', 'help' => 'Optional square icon. Falls back to the logo.'],
            'hotline' => ['type' => 'text', 'label' => 'Order hotline', 'help' => 'Shown in the header, for example 09678-123456.'],
            'hotline_hours' => ['type' => 'text', 'label' => 'Hotline hours', 'help' => 'For example 9 AM to 11 PM, every day.'],
            'page_hero_image' => ['type' => 'image', 'label' => 'Default page header image', 'help' => 'Photo behind page titles (contact, FAQ and so on).'],
            'search_popular' => ['type' => 'textarea', 'label' => 'Popular searches', 'rows' => 4, 'help' => 'One search term per line. Shown when the search box opens.'],
            'auth_image' => ['type' => 'image', 'label' => 'Sign in page image', 'help' => 'Large image beside the sign in and sign up card.'],
        ],
    ],

    'store' => [
        'title' => 'Store and checkout', 'icon' => 'bag',
        'fields' => [
            'currency_symbol' => ['type' => 'text', 'label' => 'Currency symbol', 'default' => 'Tk', 'help' => 'For example Tk or BDT.'],
            'shipping_inside_dhaka' => ['type' => 'number', 'label' => 'Delivery charge inside Dhaka', 'default' => 70],
            'shipping_outside_dhaka' => ['type' => 'number', 'label' => 'Delivery charge outside Dhaka', 'default' => 130],
            'free_shipping_min' => ['type' => 'number', 'label' => 'Free delivery from order value', 'default' => 0, 'help' => '0 turns free delivery off.'],
            'delivery_time' => ['type' => 'text', 'label' => 'Delivery time text', 'help' => 'For example: Inside Dhaka 24 to 72 hours, outside Dhaka 2 to 4 days.'],
            'low_stock_threshold' => ['type' => 'number', 'label' => 'Low stock warning at', 'default' => 5],
            'order_email' => ['type' => 'email', 'label' => 'New order notification email', 'help' => 'Every new order and message is emailed here.'],
            'checkout_note' => ['type' => 'textarea', 'label' => 'Note under the order button', 'rows' => 2],
            'invoice_bin' => ['type' => 'text', 'label' => 'VAT BIN for invoices', 'help' => 'Your registered BIN. Mushak-6.3 and the BIN print on invoices only when this is filled.'],
            'invoice_note' => ['type' => 'textarea', 'label' => 'Invoice note', 'rows' => 2, 'help' => 'Printed at the bottom of every invoice. Leave empty for the standard delivery note.'],
            'invoice_vat_note' => ['type' => 'textarea', 'label' => 'Invoice VAT note', 'rows' => 2, 'help' => 'Optional VAT wording from your accountant, printed under the invoice note.'],
        ],
    ],

    'payments' => [
        'title' => 'Payments', 'icon' => 'cash',
        'sections' => [
            'bkash' => ['label' => 'bKash (send money)', 'fields' => [
                'bkash_enabled' => ['type' => 'toggle', 'label' => 'Accept bKash payments', 'default' => false],
                'bkash_number' => ['type' => 'text', 'label' => 'bKash number', 'help' => 'Customers send money here, then enter the transaction ID at checkout.'],
                'bkash_type' => ['type' => 'select', 'label' => 'Account type', 'options' => ['Personal' => 'Personal (Send Money)', 'Merchant' => 'Merchant (Payment)', 'Agent' => 'Agent (Cash Out)'], 'default' => 'Personal'],
                'bkash_instructions' => ['type' => 'textarea', 'label' => 'Instructions', 'rows' => 3],
            ]],
            'nagad' => ['label' => 'Nagad (send money)', 'fields' => [
                'nagad_enabled' => ['type' => 'toggle', 'label' => 'Accept Nagad payments', 'default' => false],
                'nagad_number' => ['type' => 'text', 'label' => 'Nagad number'],
                'nagad_type' => ['type' => 'select', 'label' => 'Account type', 'options' => ['Personal' => 'Personal (Send Money)', 'Merchant' => 'Merchant (Payment)', 'Agent' => 'Agent (Cash Out)'], 'default' => 'Personal'],
                'nagad_instructions' => ['type' => 'textarea', 'label' => 'Instructions', 'rows' => 3],
            ]],
            'bank' => ['label' => 'Bank account (wholesale)', 'fields' => [
                'bank_show' => ['type' => 'toggle', 'label' => 'Show bank details on the wholesale page', 'default' => false],
                'bank_name' => ['type' => 'text', 'label' => 'Bank name'],
                'bank_account_name' => ['type' => 'text', 'label' => 'Account name'],
                'bank_account_number' => ['type' => 'text', 'label' => 'Account number'],
                'bank_branch' => ['type' => 'text', 'label' => 'Branch'],
                'bank_routing' => ['type' => 'text', 'label' => 'Routing number'],
            ]],
            'logos' => ['label' => 'Footer payment logos', 'fields' => [
                'pay_show_rocket' => ['type' => 'toggle', 'label' => 'Show Rocket logo', 'default' => false, 'help' => 'Only switch on logos for methods you actually accept.'],
                'pay_show_cards' => ['type' => 'toggle', 'label' => 'Show Visa and Mastercard logos', 'default' => false],
            ]],
        ],
    ],

    'courier' => [
        'title' => 'Courier', 'icon' => 'truck',
        'sections' => [
            'steadfast' => ['label' => 'Steadfast Courier', 'fields' => [
                'steadfast_api_key' => ['type' => 'text', 'label' => 'API key', 'help' => 'From the Steadfast merchant panel: Settings > API.'],
                'steadfast_secret_key' => ['type' => 'secret', 'label' => 'Secret key'],
            ]],
            'pathao' => ['label' => 'Pathao Courier', 'fields' => [
                'pathao_client_id' => ['type' => 'text', 'label' => 'Client ID', 'help' => 'From the Pathao merchant panel: Developers API.'],
                'pathao_client_secret' => ['type' => 'secret', 'label' => 'Client secret'],
                'pathao_username' => ['type' => 'email', 'label' => 'Merchant login email'],
                'pathao_password' => ['type' => 'secret', 'label' => 'Merchant login password'],
                'pathao_store_id' => ['type' => 'text', 'label' => 'Store ID', 'help' => 'The pickup store ID from your Pathao merchant panel.'],
                'pathao_sandbox' => ['type' => 'toggle', 'label' => 'Use the Pathao test (sandbox) server', 'default' => false],
                'pathao_default_city' => ['type' => 'number', 'label' => 'Default city ID (bulk booking)', 'help' => 'Used when you send many orders to Pathao at once from the order list. Dhaka is usually 1.'],
                'pathao_default_zone' => ['type' => 'number', 'label' => 'Default zone ID (bulk booking)'],
                'pathao_item_weight' => ['type' => 'number', 'label' => 'Default parcel weight (kg)', 'default' => 0.5],
            ]],
            'carrybee' => ['label' => 'Carrybee', 'fields' => [
                'carrybee_api_key' => ['type' => 'secret', 'label' => 'API key'],
                'carrybee_secret_key' => ['type' => 'secret', 'label' => 'Secret key', 'help' => 'Only if your Carrybee account has one.'],
                'carrybee_base_url' => ['type' => 'text', 'label' => 'API base URL', 'help' => 'Leave empty for https://api.carrybee.co'],
                'carrybee_city' => ['type' => 'text', 'label' => 'Default city', 'default' => 'Dhaka'],
                'carrybee_item_weight' => ['type' => 'number', 'label' => 'Default parcel weight (kg)', 'default' => 0.5],
            ]],
        ],
    ],

    'orders' => [
        'title' => 'Order protection', 'icon' => 'shield',
        'sections' => [
            'duplicate' => ['label' => 'Duplicate orders', 'fields' => [
                'duplicate_block_enabled' => ['type' => 'toggle', 'label' => 'Block repeat orders from the same phone', 'default' => false],
                'duplicate_window_minutes' => ['type' => 'number', 'label' => 'Time window (minutes)', 'default' => 60],
                'duplicate_block_message' => ['type' => 'textarea', 'label' => 'Message shown to the customer', 'rows' => 3, 'help' => 'Use {hotline} to insert your hotline number.'],
            ]],
            'fraud' => ['label' => 'Fraud check API', 'fields' => [
                'bdcourier_api_key' => ['type' => 'secret', 'label' => 'BD Courier API key', 'help' => 'From bdcourier.com. Powers the Fraud Check button on the order list.'],
            ]],
        ],
    ],

    'promotions' => [
        'title' => 'Promotions', 'icon' => 'zap',
        'sections' => [
            'announce' => ['label' => 'Announcement bar', 'fields' => [
                'announcement' => ['type' => 'text', 'label' => 'Message', 'help' => 'Thin bar above the header. Leave empty to hide.'],
                'announcement_link_text' => ['type' => 'text', 'label' => 'Link text', 'help' => 'For example: See offers'],
                'announcement_link_url' => ['type' => 'text', 'label' => 'Link URL', 'help' => 'For example /shop?sale=1'],
            ]],
            'flash' => ['label' => 'Hot deals row', 'fields' => [
                'flash_sale_show' => ['type' => 'toggle', 'label' => 'Show hot deals row on the home page', 'default' => true, 'help' => 'Lists products marked Hot deal.'],
                'flash_sale_title' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Hot deals'],
                'flash_sale_ends_at' => ['type' => 'datetime', 'label' => 'Countdown ends at (Dhaka time)', 'help' => 'Optional. Shows a live countdown next to the heading.'],
            ]],
            'bulk' => ['label' => 'Buy more, save more', 'fields' => [
                'bulk_discount_enabled' => ['type' => 'toggle', 'label' => 'Enable quantity discount', 'default' => false],
                'bulk_discount_tiers' => ['type' => 'textarea', 'label' => 'Tiers', 'rows' => 3, 'help' => 'One per line as items:percent. Example: 5:3 then 10:5 means 3% off for 5 items, 5% off for 10 or more.'],
            ]],
            'product' => ['label' => 'Product page', 'fields' => [
                'reviews_auto_approve' => ['type' => 'toggle', 'label' => 'Publish customer reviews without approval', 'default' => false],
            ]],
        ],
    ],

    'home' => [
        'title' => 'Home page', 'icon' => 'home',
        'sections' => [
            'features' => ['label' => 'Promise strip', 'fields' => [
                'home_features_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => true],
                'feature_1_title' => ['type' => 'text', 'label' => 'Item 1 title'],
                'feature_1_text' => ['type' => 'text', 'label' => 'Item 1 text'],
                'feature_2_title' => ['type' => 'text', 'label' => 'Item 2 title'],
                'feature_2_text' => ['type' => 'text', 'label' => 'Item 2 text'],
                'feature_3_title' => ['type' => 'text', 'label' => 'Item 3 title'],
                'feature_3_text' => ['type' => 'text', 'label' => 'Item 3 text'],
                'feature_4_title' => ['type' => 'text', 'label' => 'Item 4 title'],
                'feature_4_text' => ['type' => 'text', 'label' => 'Item 4 text'],
            ]],
            'categories' => ['label' => 'Category tiles', 'fields' => [
                'home_categories_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => true],
                'home_categories_title' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Featured Categories'],
            ]],
            'picks' => ['label' => 'Shahe picks', 'fields' => [
                'home_featured_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => true],
                'home_featured_title' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Shahe picks'],
                'home_featured_text' => ['type' => 'text', 'label' => 'Sub heading'],
            ]],
            'rows' => ['label' => 'Category product rows', 'fields' => [
                'home_rows_show' => ['type' => 'toggle', 'label' => 'Show rows', 'default' => true, 'help' => 'One row for each category with "Show a product row on the home page" switched on.'],
                'home_products_count' => ['type' => 'number', 'label' => 'Products per row', 'default' => 10],
            ]],
            'story' => ['label' => 'Brand story band', 'fields' => [
                'home_story_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => true],
                'home_story_title' => ['type' => 'text', 'label' => 'Heading'],
                'home_story_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 4],
                'home_story_image' => ['type' => 'image', 'label' => 'Image'],
            ]],
            'reviews' => ['label' => 'Customer reviews', 'fields' => [
                'home_reviews_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => true],
            ]],
            'newsletter' => ['label' => 'Newsletter', 'fields' => [
                'home_newsletter_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => true],
                'newsletter_title' => ['type' => 'text', 'label' => 'Heading'],
                'newsletter_text' => ['type' => 'text', 'label' => 'Text'],
            ]],
        ],
    ],

    'contact' => [
        'title' => 'Contact', 'icon' => 'phone',
        'fields' => [
            'phone' => ['type' => 'text', 'label' => 'Phone'],
            'email' => ['type' => 'email', 'label' => 'Email'],
            'whatsapp' => ['type' => 'text', 'label' => 'WhatsApp number', 'help' => 'Digits with country code, for example 8801712345678. Shows a floating WhatsApp button.'],
            'address' => ['type' => 'textarea', 'label' => 'Address', 'rows' => 2],
            'business_hours' => ['type' => 'text', 'label' => 'Business hours'],
            'map_embed' => ['type' => 'textarea', 'label' => 'Google Maps embed URL', 'rows' => 2, 'help' => 'Only the src link from the Google Maps embed code.'],
        ],
    ],

    'social' => [
        'title' => 'Social media', 'icon' => 'globe',
        'fields' => [
            'facebook' => ['type' => 'url', 'label' => 'Facebook'],
            'instagram' => ['type' => 'url', 'label' => 'Instagram'],
            'youtube' => ['type' => 'url', 'label' => 'YouTube'],
            'tiktok' => ['type' => 'url', 'label' => 'TikTok'],
            'linkedin' => ['type' => 'url', 'label' => 'LinkedIn'],
        ],
    ],

    'seo' => [
        'title' => 'SEO and tracking', 'icon' => 'chart',
        'fields' => [
            'meta_title' => ['type' => 'text', 'label' => 'Default page title'],
            'meta_description' => ['type' => 'textarea', 'label' => 'Default description', 'rows' => 3],
            'og_image' => ['type' => 'image', 'label' => 'Social share image', 'help' => '1200 x 630 px.'],
            'ga_id' => ['type' => 'text', 'label' => 'Google Analytics ID', 'help' => 'For example G-XXXXXXX.'],
            'fb_pixel_id' => ['type' => 'text', 'label' => 'Facebook Pixel ID'],
        ],
    ],
];
