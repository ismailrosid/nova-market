<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = ucwords($this->faker->unique()->words(3, true));
        $price = $this->faker->randomFloat(2, 29, 499);

        return [
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::random(4),
            'sku' => 'NM-'.strtoupper(Str::random(6)),
            'short_description' => $this->faker->sentence(10),
            'description' => $this->faker->paragraphs(3, true),
            'price' => $price,
            'compare_at_price' => $this->faker->boolean(40) ? round($price * 1.2, 2) : null,
            'stock' => $this->faker->numberBetween(5, 80),
            'low_stock_threshold' => 5,
            'status' => 'active',
            'is_featured' => $this->faker->boolean(30),
            'is_trending' => $this->faker->boolean(30),
            'rating_avg' => $this->faker->randomFloat(2, 4.0, 5.0),
            'rating_count' => $this->faker->numberBetween(3, 60),
            'sold_count' => $this->faker->numberBetween(0, 120),
        ];
    }
}
