<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Elena Vance',
            'email' => 'admin@novamarket.test',
            'phone' => '+62 811-5550-100',
            'role' => 'admin',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $customer = User::create([
            'name' => 'Bima Pratama',
            'email' => 'customer@novamarket.test',
            'phone' => '+62 812-3456-7890',
            'role' => 'customer',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        Address::create([
            'user_id' => $customer->id,
            'label' => 'Rumah',
            'recipient_name' => 'Bima Pratama',
            'phone' => '+62 812-3456-7890',
            'street_address' => 'Jl. Senopati No. 48, Kel. Senayan, Kec. Kebayoran Baru',
            'city' => 'Jakarta Selatan',
            'state' => 'DKI Jakarta',
            'postal_code' => '12190',
            'country' => 'Indonesia',
            'is_default' => true,
        ]);

        Address::create([
            'user_id' => $customer->id,
            'label' => 'Kantor',
            'recipient_name' => 'Bima Pratama',
            'phone' => '081234567890',
            'street_address' => 'Jl. Jend. Sudirman Kav. 52-53, Kel. Senayan, Kec. Kebayoran Baru',
            'city' => 'Jakarta Selatan',
            'state' => 'DKI Jakarta',
            'postal_code' => '12190',
            'country' => 'Indonesia',
            'is_default' => false,
        ]);

        $extraCustomersData = [
            ['name' => 'Nadia Kusuma', 'email' => 'nadia.kusuma@example.com', 'phone' => '+62 813-2201-4401'],
            ['name' => 'Raka Wijaya', 'email' => 'raka.wijaya@example.com', 'phone' => '+62 815-8820-1190'],
            ['name' => 'Siti Rahma', 'email' => 'siti.rahma@example.com', 'phone' => '+62 817-9910-3321'],
            ['name' => 'Dimas Saputra', 'email' => 'dimas.saputra@example.com', 'phone' => '+62 819-4402-7780'],
        ];

        $extraCustomers = collect($extraCustomersData)->map(fn ($data) => User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'role' => 'customer',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]));
        $reviewers = collect([$customer])->merge($extraCustomers);

        $categoriesData = [
            [
                'name' => 'Audio & Akustik',
                'slug' => 'audio-akustik',
                'description' => 'Headphone nirkabel presisi, speaker studio, dan perangkat akustik.',
                'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=800&q=80',
                'sort_order' => 1,
            ],
            [
                'name' => 'Ruang Kerja & Tech',
                'slug' => 'ruang-kerja-tech',
                'description' => 'Keyboard mekanikal taktil, mouse ergonomis, dan aksesori meja.',
                'image' => 'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?auto=format&fit=crop&w=800&q=80',
                'sort_order' => 2,
            ],
            [
                'name' => 'Rumah & Gaya Hidup',
                'slug' => 'rumah-gaya-hidup',
                'description' => 'Keramik minimalis, alat seduh kopi, dan perlengkapan rumah modern.',
                'image' => 'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=800&q=80',
                'sort_order' => 3,
            ],
            [
                'name' => 'Tas & Perjalanan',
                'slug' => 'tas-perjalanan',
                'description' => 'Tas ransel tahan cuaca, organizer kabel, dan perlengkapan komuter.',
                'image' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=800&q=80',
                'sort_order' => 4,
            ],
            [
                'name' => 'Jam & Wearable',
                'slug' => 'jam-wearable',
                'description' => 'Jam tangan kristal safir dan perangkat wearable harian.',
                'image' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=800&q=80',
                'sort_order' => 5,
            ],
            [
                'name' => 'Pencahayaan Studio',
                'slug' => 'pencahayaan-studio',
                'description' => 'Lampu meja arsitektural hangat dan pencahayaan ruang kerja.',
                'image' => 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=800&q=80',
                'sort_order' => 6,
            ],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = Category::create($cat);
        }

        $brandsData = [
            ['name' => 'Aether', 'slug' => 'aether'],
            ['name' => 'Krono', 'slug' => 'krono'],
            ['name' => 'Solis', 'slug' => 'solis'],
            ['name' => 'Veloce', 'slug' => 'veloce'],
            ['name' => 'Nordic Form', 'slug' => 'nordic-form'],
            ['name' => 'Lumina', 'slug' => 'lumina'],
        ];

        $brands = [];
        foreach ($brandsData as $brand) {
            $brands[$brand['slug']] = Brand::create($brand);
        }

        $shippingMethods = [
            ShippingMethod::create([
                'name' => 'Pengiriman Reguler',
                'code' => 'reguler',
                'description' => 'JNE / SiCepat Reguler dengan pelacakan resi',
                'estimated_days' => '3-5 hari kerja',
                'price' => 15000,
                'is_active' => true,
            ]),
            ShippingMethod::create([
                'name' => 'Ekspres Kilat',
                'code' => 'ekspres',
                'description' => 'Pengiriman prioritas jalur udara',
                'estimated_days' => '1-2 hari kerja',
                'price' => 32000,
                'is_active' => true,
            ]),
            ShippingMethod::create([
                'name' => 'Same Day / Instan',
                'code' => 'instan',
                'description' => 'Kurir instan khusus wilayah Jabodetabek & kota besar',
                'estimated_days' => 'Tiba hari ini / esok',
                'price' => 55000,
                'is_active' => true,
            ]),
        ];

        $productsData = [
            [
                'category' => 'audio-akustik',
                'brand' => 'aether',
                'name' => 'Aether Studio ANC Headphones',
                'sku' => 'NM-AUD-101',
                'short_description' => 'Headphone active noise cancelling kelas studio dengan baterai 40 jam.',
                'description' => 'Dirancang dengan driver berlapis berilium 40mm dan peredam bising aktif adaptif. Rangka aluminium anodisasi dan bantalan memory-foam memberikan kenyamanan maksimal sepanjang hari.',
                'price' => 2499000,
                'compare_at_price' => 2999000,
                'stock' => 28,
                'is_featured' => true,
                'is_trending' => true,
                'sold_count' => 142,
                'images' => [
                    'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=900&q=80',
                    'https://images.unsplash.com/photo-1583394838336-acd977736f90?auto=format&fit=crop&w=900&q=80',
                ],
                'variants' => [
                    ['name' => 'Warna', 'value' => 'Hitam Obsidian', 'price_adjustment' => 0, 'stock' => 18],
                    ['name' => 'Warna', 'value' => 'Perak Hangat', 'price_adjustment' => 0, 'stock' => 10],
                ],
            ],
            [
                'category' => 'audio-akustik',
                'brand' => 'aether',
                'name' => 'Aether Pulse Wireless Earbuds',
                'sku' => 'NM-AUD-102',
                'short_description' => 'Earbuds ringkas dengan audio spasial dan casing pengisi daya nirkabel.',
                'description' => 'Kejernihan dual-armature dengan konektivitas Bluetooth 5.4 multipoint dan ketahanan air IPX5 untuk aktivitas harian.',
                'price' => 1299000,
                'compare_at_price' => null,
                'stock' => 45,
                'is_featured' => false,
                'is_trending' => true,
                'sold_count' => 98,
                'images' => [
                    'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?auto=format&fit=crop&w=900&q=80',
                ],
                'variants' => [
                    ['name' => 'Warna', 'value' => 'Putih Kapur', 'price_adjustment' => 0, 'stock' => 25],
                    ['name' => 'Warna', 'value' => 'Grafit', 'price_adjustment' => 0, 'stock' => 20],
                ],
            ],
            [
                'category' => 'audio-akustik',
                'brand' => 'nordic-form',
                'name' => 'Nordic Form Bookshelf Speaker',
                'sku' => 'NM-AUD-103',
                'short_description' => 'Speaker nirkabel berbalut kain akustik dan kabinet kayu walnut.',
                'description' => 'Memadukan veneer walnut bersertifikat dan kain akustik Kvadrat untuk menghasilkan suara stereo yang kaya dan seimbang di ruang keluarga.',
                'price' => 2190000,
                'compare_at_price' => 2490000,
                'stock' => 4,
                'is_featured' => true,
                'is_trending' => false,
                'sold_count' => 64,
                'images' => [
                    'https://images.unsplash.com/photo-1545454675-3531b543be5d?auto=format&fit=crop&w=900&q=80',
                ],
                'variants' => [],
            ],
            [
                'category' => 'ruang-kerja-tech',
                'brand' => 'krono',
                'name' => 'Krono Tactile 75% Mechanical Keyboard',
                'sku' => 'NM-WRK-201',
                'short_description' => 'Keyboard mekanikal aluminium CNC nirkabel dengan switch hot-swappable.',
                'description' => 'Dibangun dengan sasis aluminium CNC gasket-mounted, keycaps PBT dye-sub, konektivitas tiga mode, serta dukungan QMK/VIA.',
                'price' => 1750000,
                'compare_at_price' => 1990000,
                'stock' => 32,
                'is_featured' => true,
                'is_trending' => true,
                'sold_count' => 187,
                'images' => [
                    'https://images.unsplash.com/photo-1587829741301-dc798b83add3?auto=format&fit=crop&w=900&q=80',
                ],
                'variants' => [
                    ['name' => 'Switch', 'value' => 'Tactile Brown', 'price_adjustment' => 0, 'stock' => 18],
                    ['name' => 'Switch', 'value' => 'Linear Red', 'price_adjustment' => 0, 'stock' => 14],
                ],
            ],
            [
                'category' => 'ruang-kerja-tech',
                'brand' => 'krono',
                'name' => 'Krono Precision Ergonomic Mouse',
                'sku' => 'NM-WRK-202',
                'short_description' => 'Mouse nirkabel ergonomis dengan roda gulir elektromagnetik.',
                'description' => 'Sensor optik 8.000 DPI yang bekerja mulus di atas permukaan kaca, klik senyap, dan daya tahan baterai hingga 70 hari.',
                'price' => 899000,
                'compare_at_price' => null,
                'stock' => 54,
                'is_featured' => false,
                'is_trending' => true,
                'sold_count' => 112,
                'images' => [
                    'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?auto=format&fit=crop&w=900&q=80',
                ],
                'variants' => [
                    ['name' => 'Warna', 'value' => 'Abu Slate', 'price_adjustment' => 0, 'stock' => 30],
                    ['name' => 'Warna', 'value' => 'Pasir Hangat', 'price_adjustment' => 0, 'stock' => 24],
                ],
            ],
            [
                'category' => 'ruang-kerja-tech',
                'brand' => 'nordic-form',
                'name' => 'Nordic Wool & Leather Desk Mat',
                'sku' => 'NM-WRK-203',
                'short_description' => 'Alas meja wol merino 3mm dengan aksen kulit nabati.',
                'description' => 'Menata area kerja Anda dengan bantalan wol merino lembut yang nyaman di pergelangan tangan dan meredam suara ketikan.',
                'price' => 450000,
                'compare_at_price' => null,
                'stock' => 39,
                'is_featured' => false,
                'is_trending' => false,
                'sold_count' => 76,
                'images' => [
                    'https://images.unsplash.com/photo-1593642632559-0c6d3fc62b89?auto=format&fit=crop&w=900&q=80',
                ],
                'variants' => [
                    ['name' => 'Ukuran', 'value' => 'Medium (80x35cm)', 'price_adjustment' => 0, 'stock' => 22],
                    ['name' => 'Ukuran', 'value' => 'Large (90x40cm)', 'price_adjustment' => 100000, 'stock' => 17],
                ],
            ],
            [
                'category' => 'rumah-gaya-hidup',
                'brand' => 'solis',
                'name' => 'Solis Matte Ceramic Pour-Over Set',
                'sku' => 'NM-HOM-301',
                'short_description' => 'Set dripper dan teko keramik stoneware untuk seduhan kopi bersih.',
                'description' => 'Dripper keramik buatan tangan dengan alur termal spiral untuk ekstraksi merata, lengkap dengan server stoneware 600ml.',
                'price' => 590000,
                'compare_at_price' => 690000,
                'stock' => 26,
                'is_featured' => true,
                'is_trending' => false,
                'sold_count' => 91,
                'images' => [
                    'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=900&q=80',
                ],
                'variants' => [
                    ['name' => 'Finishing', 'value' => 'Putih Batu', 'price_adjustment' => 0, 'stock' => 14],
                    ['name' => 'Finishing', 'value' => 'Arang Gelap', 'price_adjustment' => 0, 'stock' => 12],
                ],
            ],
            [
                'category' => 'rumah-gaya-hidup',
                'brand' => 'nordic-form',
                'name' => 'Nordic Form Linen Throw Blanket',
                'sku' => 'NM-HOM-302',
                'short_description' => 'Selimut linen stonewashed untuk sofa dan kamar tidur.',
                'description' => 'Terbuat dari 100% linen alami yang sejuk dan semakin lembut di setiap pencucian, memberi sentuhan arsitektural pada ruangan.',
                'price' => 780000,
                'compare_at_price' => null,
                'stock' => 19,
                'is_featured' => false,
                'is_trending' => false,
                'sold_count' => 45,
                'images' => [
                    'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=900&q=80',
                ],
                'variants' => [],
            ],
            [
                'category' => 'tas-perjalanan',
                'brand' => 'veloce',
                'name' => 'Veloce Metro 22L Tech Backpack',
                'sku' => 'NM-TRV-401',
                'short_description' => 'Tas ransel nilon balistik tahan air dengan kompartemen laptop 16 inci.',
                'description' => 'Dibuat dari nilon balistik 840D daur ulang dan ritsleting YKK AquaGuard, cocok untuk komuter harian hingga perjalanan akhir pekan.',
                'price' => 1490000,
                'compare_at_price' => 1790000,
                'stock' => 21,
                'is_featured' => true,
                'is_trending' => true,
                'sold_count' => 134,
                'images' => [
                    'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=80',
                ],
                'variants' => [
                    ['name' => 'Warna', 'value' => 'Hitam Stealth', 'price_adjustment' => 0, 'stock' => 13],
                    ['name' => 'Warna', 'value' => 'Zaitun Slate', 'price_adjustment' => 0, 'stock' => 8],
                ],
            ],
            [
                'category' => 'tas-perjalanan',
                'brand' => 'veloce',
                'name' => 'Veloce Modular Tech Organizer',
                'sku' => 'NM-TRV-402',
                'short_description' => 'Pouch organizer kabel, charger, dan SSD model akordeon.',
                'description' => 'Menjaga adaptor, kabel, power bank, dan aksesori tetap rapi dengan kantong jaring elastis dan lapisan luar tahan cipratan air.',
                'price' => 349000,
                'compare_at_price' => null,
                'stock' => 62,
                'is_featured' => false,
                'is_trending' => false,
                'sold_count' => 109,
                'images' => [
                    'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?auto=format&fit=crop&w=900&q=80',
                ],
                'variants' => [],
            ],
            [
                'category' => 'jam-wearable',
                'brand' => 'krono',
                'name' => 'Krono Minimalist Sapphire Watch',
                'sku' => 'NM-WBL-501',
                'short_description' => 'Jam tangan baja tahan karat 316L 38mm dengan kaca kristal safir.',
                'description' => 'Menggunakan mesin quartz Jepang presisi tinggi, kaca safir anti-reflektif, dan tali kulit sapi Italia yang mudah dilepas-pasang.',
                'price' => 1890000,
                'compare_at_price' => 2250000,
                'stock' => 3,
                'is_featured' => true,
                'is_trending' => true,
                'sold_count' => 83,
                'images' => [
                    'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=80',
                    'https://images.unsplash.com/photo-1524592094714-0f0654e20314?auto=format&fit=crop&w=900&q=80',
                ],
                'variants' => [
                    ['name' => 'Tali', 'value' => 'Kulit Cokelat Tan', 'price_adjustment' => 0, 'stock' => 2],
                    ['name' => 'Tali', 'value' => 'Rantai Baja Milanese', 'price_adjustment' => 150000, 'stock' => 1],
                ],
            ],
            [
                'category' => 'jam-wearable',
                'brand' => 'aether',
                'name' => 'Aether Titanium Smart Ring',
                'sku' => 'NM-WBL-502',
                'short_description' => 'Cincin pintar titanium grade-5 untuk pelacakan tidur dan kebugaran.',
                'description' => 'Memantau variabilitas detak jantung, kualitas tidur, dan pemulihan harian dalam profil tipis 2.5mm dengan baterai 7 hari.',
                'price' => 2350000,
                'compare_at_price' => null,
                'stock' => 16,
                'is_featured' => false,
                'is_trending' => true,
                'sold_count' => 57,
                'images' => [
                    'https://images.unsplash.com/photo-1546868871-7041f2a55e12?auto=format&fit=crop&w=900&q=80',
                ],
                'variants' => [
                    ['name' => 'Ukuran', 'value' => 'US 8', 'price_adjustment' => 0, 'stock' => 6],
                    ['name' => 'Ukuran', 'value' => 'US 9', 'price_adjustment' => 0, 'stock' => 5],
                    ['name' => 'Ukuran', 'value' => 'US 10', 'price_adjustment' => 0, 'stock' => 5],
                ],
            ],
            [
                'category' => 'pencahayaan-studio',
                'brand' => 'lumina',
                'name' => 'Lumina Arc Architectural Desk Lamp',
                'sku' => 'NM-LGT-601',
                'short_description' => 'Lampu meja LED CRI 97+ dengan peredup putar dan alas kuningan.',
                'description' => 'Pencahayaan studio bebas silau dengan pengaturan suhu warna mulus dari 2700K hangat hingga 5000K fokus kerja.',
                'price' => 1390000,
                'compare_at_price' => 1650000,
                'stock' => 24,
                'is_featured' => true,
                'is_trending' => false,
                'sold_count' => 72,
                'images' => [
                    'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=900&q=80',
                ],
                'variants' => [
                    ['name' => 'Finishing', 'value' => 'Hitam Matte & Kuningan', 'price_adjustment' => 0, 'stock' => 14],
                    ['name' => 'Finishing', 'value' => 'Aluminium Brushed', 'price_adjustment' => 0, 'stock' => 10],
                ],
            ],
            [
                'category' => 'pencahayaan-studio',
                'brand' => 'lumina',
                'name' => 'Lumina Portable Ambient Lantern',
                'sku' => 'NM-LGT-602',
                'short_description' => 'Lampu meja portabel kaca frosted dengan baterai isi ulang 24 jam.',
                'description' => 'Cahaya lembut 360 derajat dengan 3 tingkat kecerahan sentuh untuk ruang kerja, kamar, maupun teras.',
                'price' => 649000,
                'compare_at_price' => null,
                'stock' => 33,
                'is_featured' => false,
                'is_trending' => true,
                'sold_count' => 88,
                'images' => [
                    'https://images.unsplash.com/photo-1513506003901-1e6a229e2d15?auto=format&fit=crop&w=900&q=80',
                ],
                'variants' => [],
            ],
        ];

        $seededProducts = [];
        foreach ($productsData as $item) {
            $product = Product::create([
                'category_id' => $categories[$item['category']]->id,
                'brand_id' => $brands[$item['brand']]->id,
                'name' => $item['name'],
                'slug' => Str::slug($item['name']),
                'sku' => $item['sku'],
                'short_description' => $item['short_description'],
                'description' => $item['description'],
                'price' => $item['price'],
                'compare_at_price' => $item['compare_at_price'],
                'stock' => $item['stock'],
                'low_stock_threshold' => 5,
                'status' => 'active',
                'is_featured' => $item['is_featured'],
                'is_trending' => $item['is_trending'],
                'rating_avg' => 4.80,
                'rating_count' => 2,
                'sold_count' => $item['sold_count'],
            ]);

            foreach ($item['images'] as $index => $url) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'url' => $url,
                    'alt_text' => $product->name,
                    'is_primary' => $index === 0,
                    'sort_order' => $index,
                ]);
            }

            foreach ($item['variants'] as $vIndex => $variant) {
                ProductVariant::create([
                    'product_id' => $product->id,
                    'name' => $variant['name'],
                    'value' => $variant['value'],
                    'sku' => $product->sku.'-V'.($vIndex + 1),
                    'price_adjustment' => $variant['price_adjustment'],
                    'stock' => $variant['stock'],
                    'is_active' => true,
                ]);
            }

            ProductReview::create([
                'product_id' => $product->id,
                'user_id' => $reviewers->random()->id,
                'rating' => 5,
                'title' => 'Kualitas material sangat memuaskan',
                'comment' => 'Desain minimalis dan kokoh, langsung menyatu dengan setup meja kerja saya. Pengiriman juga cepat.',
                'is_verified_purchase' => true,
            ]);

            ProductReview::create([
                'product_id' => $product->id,
                'user_id' => $reviewers->random()->id,
                'rating' => 4,
                'title' => 'Performa mantap dan elegan',
                'comment' => 'Kemasan aman dan rapi, berfungsi sangat baik sejak pertama dipakai. Sangat direkomendasikan.',
                'is_verified_purchase' => true,
            ]);

            $seededProducts[] = $product;
        }

        // Seed 3 historical orders with Indonesian addresses & IDR totals
        $sampleOrders = [
            [
                'user' => $customer,
                'status' => 'delivered',
                'payment_status' => 'paid',
                'method' => 'virtual_account',
                'items' => [$seededProducts[0], $seededProducts[3]],
            ],
            [
                'user' => $customer,
                'status' => 'shipped',
                'payment_status' => 'paid',
                'method' => 'qris',
                'items' => [$seededProducts[8]],
            ],
            [
                'user' => $extraCustomers->first(),
                'status' => 'processing',
                'payment_status' => 'paid',
                'method' => 'bank_transfer',
                'items' => [$seededProducts[6], $seededProducts[12]],
            ],
        ];

        foreach ($sampleOrders as $idx => $sample) {
            $subtotal = 0;
            foreach ($sample['items'] as $p) {
                $subtotal += (float) $p->price;
            }
            $shipping = $shippingMethods[0];
            $total = $subtotal + (float) $shipping->price;

            $order = Order::create([
                'order_number' => 'NM-2026120'.($idx + 1).'-'.strtoupper(Str::random(4)),
                'user_id' => $sample['user']->id,
                'shipping_method_id' => $shipping->id,
                'recipient_name' => $sample['user']->name,
                'recipient_email' => $sample['user']->email,
                'recipient_phone' => $sample['user']->phone ?? '+62 812-9000-0199',
                'shipping_address' => 'Jl. Senopati No. 48, Kel. Senayan, Kec. Kebayoran Baru',
                'shipping_city' => 'Jakarta Selatan',
                'shipping_state' => 'DKI Jakarta',
                'shipping_postal_code' => '12190',
                'shipping_country' => 'Indonesia',
                'subtotal' => $subtotal,
                'shipping_cost' => $shipping->price,
                'discount_amount' => 0,
                'total' => $total,
                'status' => $sample['status'],
                'payment_status' => $sample['payment_status'],
            ]);

            foreach ($sample['items'] as $p) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $p->id,
                    'product_name' => $p->name,
                    'sku' => $p->sku,
                    'unit_price' => $p->price,
                    'quantity' => 1,
                    'line_total' => $p->price,
                ]);
            }

            Payment::create([
                'order_id' => $order->id,
                'payment_method' => $sample['method'],
                'transaction_reference' => 'SIM-'.strtoupper(Str::random(10)),
                'amount' => $total,
                'status' => $sample['payment_status'],
                'simulated_outcome' => 'success',
                'paid_at' => now()->subDays(3 - $idx),
            ]);
        }
    }
}
