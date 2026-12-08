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
                'address' => 'Jl. Melati No. 10, Jakarta Selatan',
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
                'address' => 'Jl. Kenanga No. 25, Bandung',
                'email_verified_at' => now(),
                'password' => Hash::make('password123'),
            ]
        );

        Pet::query()->updateOrCreate(
            ['user_id' => $customer->id, 'name' => 'Mochi'],
            [
                'species' => 'Kucing',
                'breed' => 'Persia',
                'age_months' => 18,
                'notes' => 'Alergi sampo beraroma menyengat',
            ]
        );

        $outlet = Outlet::query()->updateOrCreate(
            ['name' => 'NusaPaws Kemang'],
            [
                'address' => 'Jl. Kemang Raya No. 88, Jakarta Selatan',
                'operating_hours' => '09:00 - 20:00 WIB',
                'phone' => '0217190001',
                'is_active' => true,
            ]
        );

        $products = [
            [
                'name' => 'Royal Cat Salmon Adult 1.5kg',
                'slug' => 'royal-cat-salmon-adult-1-5kg',
                'category' => 'Makanan Kucing',
                'description' => 'Nutrisi harian lengkap untuk kucing dewasa dengan protein ikan salmon.',
                'price' => 145000,
                'stock' => 25,
            ],
            [
                'name' => 'NusaPaws Dog Dry Food Lamb 2kg',
                'slug' => 'nusapaws-dog-dry-food-lamb-2kg',
                'category' => 'Makanan Anjing',
                'description' => 'Makanan kering daging domba untuk menjaga kesehatan bulu dan pencernaan anjing.',
                'price' => 185000,
                'stock' => 18,
            ],
            [
                'name' => 'Shampoo Anti Kutu & Jamur 250ml',
                'slug' => 'shampoo-anti-kutu-jamur-250ml',
                'category' => 'Perawatan & Kebersihan',
                'description' => 'Sampo lembut berbahan ekstrak alami untuk mencegah kutu dan jamur.',
                'price' => 68000,
                'stock' => 30,
            ],
            [
                'name' => 'Vitamin Bulu Omega-3 Pets 60 Kapsul',
                'slug' => 'vitamin-bulu-omega-3-pets',
                'category' => 'Vitamin & Obat',
                'description' => 'Suplemen omega-3 untuk mengurangi kerontokan dan membuat bulu berkilau.',
                'price' => 95000,
                'stock' => 20,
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
                'name' => 'Mandi Sehat & Blow Dry',
                'slug' => 'mandi-sehat-blow-dry',
                'description' => 'Mandi sampo organik, pembersihan telinga, potong kuku, dan pengeringan.',
                'price' => 95000,
                'duration_minutes' => 60,
            ],
            [
                'name' => 'Grooming Anti Kutu & Jamur',
                'slug' => 'grooming-anti-kutu-jamur',
                'description' => 'Perawatan intensif dengan sampo medicated untuk mengatasi kutu dan jamur.',
                'price' => 135000,
                'duration_minutes' => 75,
            ],
            [
                'name' => 'Full Styling & Spa Bulu',
                'slug' => 'full-styling-spa-bulu',
                'description' => 'Mandi spa aromaterapi, trimming bulu rapi, potong kuku, dan parfum aman.',
                'price' => 185000,
                'duration_minutes' => 90,
            ],
        ];

        foreach ($services as $service) {
            GroomingService::query()->updateOrCreate(
                ['slug' => $service['slug']],
                [...$service, 'outlet_id' => $outlet->id, 'is_active' => true]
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
