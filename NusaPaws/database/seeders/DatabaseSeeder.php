<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\GroomingService;
use App\Models\Outlet;
use App\Models\Pet;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@nusapaws.test'],
            [
                'name' => 'Admin NusaPaws',
                'role' => UserRole::Admin,
                'phone' => '081111111111',
                'address' => 'Jl. Pandanaran No. 12, Semarang',
                'email_verified_at' => now(),
                'password' => Hash::make('password123'),
            ]
        );

        $customer = User::query()->updateOrCreate(
            ['email' => 'user@nusapaws.test'],
            [
                'name' => 'Budi Santoso',
                'role' => UserRole::Customer,
                'phone' => '082222222222',
                'address' => 'Jl. Kenanga No. 25, Semarang',
                'email_verified_at' => now(),
                'password' => Hash::make('password123'),
            ]
        );

        Pet::query()->updateOrCreate(
            ['user_id' => $customer->id, 'name' => 'Mochi'],
            [
                'species' => 'Kucing',
                'breed' => 'Busok',
                'age_months' => 18,
                'notes' => 'Alergi sampo beraroma menyengat',
            ]
        );

        $outletSemarang = Outlet::query()->updateOrCreate(
            ['name' => 'NusaPaws Semarang'],
            [
                'address' => 'Jl. Pandanaran No. 12, Semarang',
                'operating_hours' => '08:00 - 20:00 WIB',
                'phone' => '024123456',
                'image_path' => 'images/outlets/outlet-semarang.jpg',
                'is_active' => true,
            ]
        );

        $outletBali = Outlet::query()->updateOrCreate(
            ['name' => 'NusaPaws Bali'],
            [
                'address' => 'Jl. Kintamani Raya, Bali',
                'operating_hours' => '09:00 - 21:00 WIB',
                'phone' => '0361987654',
                'image_path' => 'images/outlets/outlet-bali.jpg',
                'is_active' => true,
            ]
        );

        $outletMadura = Outlet::query()->updateOrCreate(
            ['name' => 'NusaPaws Madura'],
            [
                'address' => 'Jl. Raas, Sumenep',
                'operating_hours' => '08:00 - 18:00 WIB',
                'phone' => '0328111222',
                'image_path' => 'images/outlets/outlet-madura.jpg',
                'is_active' => true,
            ]
        );

        $products = [
            [
                'name' => 'Whiskas Pakan Kucing 1.2kg',
                'slug' => 'whiskas-pakan-kucing-1-2kg',
                'category' => 'Pakan',
                'description' => 'Pakan kucing dewasa rasa tuna yang lezat dan bernutrisi seimbang.',
                'price' => 85000,
                'stock' => 20,
                'image_path' => 'images/products/whiskas-pakan-kucing.jpg',
            ],
            [
                'name' => 'Pedigree Pakan Anjing 1.5kg',
                'slug' => 'pedigree-pakan-anjing-1-5kg',
                'category' => 'Pakan',
                'description' => 'Pakan anjing rasa daging untuk menjaga energi dan kesehatan tulang.',
                'price' => 95000,
                'stock' => 15,
                'image_path' => 'images/products/pedigree-pakan-anjing.jpg',
            ],
            [
                'name' => 'Vitamin Bulu Biotin',
                'slug' => 'vitamin-bulu-biotin',
                'category' => 'Vitamin',
                'description' => 'Membantu bulu anabul tetap lebat, berkilau, dan tidak mudah rontok.',
                'price' => 65000,
                'stock' => 30,
                'image_path' => 'images/products/vitamin-bulu-biotin.jpg',
            ],
            [
                'name' => 'Shampoo Anabul Anti Kutu',
                'slug' => 'shampoo-anabul-anti-kutu',
                'category' => 'Perawatan',
                'description' => 'Shampoo wangi lembut dengan formula anti kutu yang aman untuk kulit sensitif.',
                'price' => 45000,
                'stock' => 25,
                'image_path' => 'images/products/shampoo-anabul-anti-kutu.jpg',
            ],
            [
                'name' => 'Mainan Bola Kucing',
                'slug' => 'mainan-bola-kucing',
                'category' => 'Mainan',
                'description' => 'Bola lucu berlonceng untuk melatih keaktifan dan ketangkasan kucing.',
                'price' => 25000,
                'stock' => 40,
                'image_path' => 'images/products/mainan-bola-kucing.jpg',
            ],
            [
                'name' => 'Pasir Kucing Wangi 5L',
                'slug' => 'pasir-kucing-wangi-5l',
                'category' => 'Perawatan',
                'description' => 'Pasir gumpal cepat kering dengan aroma lavender yang menyegarkan.',
                'price' => 55000,
                'stock' => 18,
                'image_path' => 'images/products/pasir-kucing-wangi.jpg',
            ],
            [
                'name' => 'Snack Daging Kering Anjing',
                'slug' => 'snack-daging-kering-anjing',
                'category' => 'Pakan',
                'description' => 'Camilan daging kering tinggi protein, cocok untuk hadiah latihan anjing.',
                'price' => 35000,
                'stock' => 22,
                'image_path' => 'images/products/snack-daging-anjing.jpg',
            ],
            [
                'name' => 'Sisir Bulu Pink Anti Kusut',
                'slug' => 'sisir-bulu-pink-anti-kusut',
                'category' => 'Perawatan',
                'description' => 'Sisir lembut anti kusut untuk menjaga kerapian bulu anjing dan kucing.',
                'price' => 45000,
                'stock' => 15,
                'image_path' => 'images/products/sisir-bulu-pink.jpg',
            ],
        ];

        foreach ($products as $product) {
            Product::query()->updateOrCreate(
                ['slug' => $product['slug']],
                [...$product, 'is_active' => true]
            );
        }

        $services = [
            [
                'outlet_id' => $outletSemarang->id,
                'name' => 'Grooming Basic Kucing',
                'slug' => 'grooming-basic-kucing',
                'description' => 'Mandi bersih, potong kuku, pembersihan telinga, dan pengeringan.',
                'price' => 75000,
                'duration_minutes' => 60,
                'image_path' => 'images/grooming/grooming-basic-kucing.jpg',
            ],
            [
                'outlet_id' => $outletSemarang->id,
                'name' => 'Grooming Lengkap + Vitamin',
                'slug' => 'grooming-lengkap-vitamin',
                'description' => 'Mandi spa, potong bulu rapi, pembersihan telinga, plus vitamin bulu.',
                'price' => 150000,
                'duration_minutes' => 90,
                'image_path' => 'images/grooming/grooming-lengkap-vitamin.jpg',
            ],
            [
                'outlet_id' => $outletBali->id,
                'name' => 'Grooming Anjing Kintamani',
                'slug' => 'grooming-anjing-kintamani',
                'description' => 'Perawatan bulu dan kulit khusus anjing ras Kintamani dan ras sedang.',
                'price' => 120000,
                'duration_minutes' => 75,
                'image_path' => 'images/grooming/grooming-anjing-kintamani.jpg',
            ],
            [
                'outlet_id' => $outletBali->id,
                'name' => 'Spa & Pijat Anabul',
                'slug' => 'spa-pijat-anabul',
                'description' => 'Spa aromaterapi relaksasi dan pijat lembut untuk kenyamanan maksimal.',
                'price' => 200000,
                'duration_minutes' => 90,
                'image_path' => 'images/grooming/spa-pijat-anabul.jpg',
            ],
            [
                'outlet_id' => $outletMadura->id,
                'name' => 'Grooming Busok Special',
                'slug' => 'grooming-busok-special',
                'description' => 'Paket perawatan bulu pendek halus khusus Kucing Busok Nusantara.',
                'price' => 95000,
                'duration_minutes' => 60,
                'image_path' => 'images/grooming/grooming-busok-special.jpg',
            ],
        ];

        foreach ($services as $service) {
            GroomingService::query()->updateOrCreate(
                ['slug' => $service['slug']],
                [...$service, 'is_active' => true]
            );
        }

        $category = ArticleCategory::query()->updateOrCreate(
            ['slug' => 'tips-perawatan'],
            ['name' => 'Tips Perawatan']
        );

        Article::query()->updateOrCreate(
            ['slug' => 'cara-menjaga-bulu-kucing-tetap-sehat'],
            [
                'article_category_id' => $category->id,
                'user_id' => $admin->id,
                'title' => 'Cara Menjaga Bulu Kucing Tetap Sehat dan Lembut',
                'content' => 'Menyisir bulu secara rutin, memilih makanan kaya omega-3, dan menjadwalkan grooming berkala membantu menjaga kesehatan kulit dan bulu anabul.',
                'published_at' => now(),
            ]
        );
    }
}
