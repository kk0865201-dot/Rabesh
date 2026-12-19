<?php

namespace Database\Seeders;

use App\Enums\PartStatus;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Part;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/** Sample used parts for two stores. */
class PartSeeder extends Seeder
{
    /** category (position in categories.csv) => [photo, part names] */
    private const PARTS = [
        0 => ['engine', ['رأس المحرك', 'مضخة الزيت', 'غطاء الصمامات', 'طقم مكابس', 'حساس عمود الكرنك']],
        1 => ['gearbox', ['ناقل حركة أوتوماتيك', 'طقم الدبرياج', 'عمود الإدارة الأمامي']],
        2 => ['brakes', ['أقراص فرامل أمامية', 'كماشة فرامل', 'أسطوانة الفرامل الرئيسية', 'مضخة ABS']],
        3 => ['suspension', ['مساعد أمامي', 'مساعد خلفي', 'ذراع التعليق السفلي']],
        5 => ['electrical', ['دينامو', 'سلف التشغيل', 'وحدة التحكم بالمحرك', 'مفتاح الزجاج الكهربائي']],
        6 => ['lighting', ['مصباح أمامي أيمن', 'مصباح خلفي أيسر', 'كشاف ضباب']],
        7 => ['cooling', ['ردياتير', 'مروحة التبريد', 'مضخة الماء']],
        9 => ['body', ['باب أمامي أيمن', 'غطاء المحرك', 'الصدام الأمامي', 'رفرف أمامي أيسر', 'باب الصندوق']],
    ];

    /** [make, model] the sample parts are spread over. */
    private const CARS = [
        ['Toyota', 'Corolla'], ['Hyundai', 'Elantra'], ['Kia', 'Cerato'], ['Nissan', 'Sunny'], ['Mitsubishi', 'Lancer'],
    ];

    private const GRADES = ['excellent', 'good', 'good', 'fair', 'for_repair'];

    public function run(): void
    {
        if (Part::query()->exists()) {
            return;
        }

        $merchants = Merchant::whereIn('phone', ['0910000003', '0910000006'])->orderBy('phone')->get();
        $categories = Category::orderBy('id')->get()->values();
        $index = 0;

        foreach (self::PARTS as $position => [$photo, $names]) {
            Storage::disk('public')->put("parts/sample-{$photo}.png", file_get_contents(database_path("seeders/photos/{$photo}.png")));

            foreach ($names as $name) {
                [$make, $model] = self::CARS[$index % count(self::CARS)];

                $part = $merchants[$index % 2]->parts()->create([
                    'category_id' => $categories[$position]->id,
                    'name' => "{$name} - {$make} {$model}",
                    'oem_number' => sprintf('SMP-%05d', 10000 + $index),
                    'description' => "{$name} مستعمل أصلي، تم فحصه. يناسب {$make} {$model}.",
                    'condition_grade' => self::GRADES[$index % count(self::GRADES)],
                    'price' => (40 + ($index * 37) % 460) * 1000,
                    'quantity' => 1 + $index % 4,
                    'status' => PartStatus::Published,
                ]);
                $part->photos()->create(['file_path' => "parts/sample-{$photo}.png"]);
                $part->vehicles()->sync(Vehicle::where(['make' => $make, 'model' => $model])->pluck('id'));
                $index++;
            }
        }

        // One brake part that fits several cars, sold by both stores, to show the ordering.
        foreach ($merchants as $i => $merchant) {
            $part = $merchant->parts()->create([
                'category_id' => $categories[2]->id,
                'name' => 'فحمات فرامل أمامية - Toyota Corolla',
                'oem_number' => 'SMP-20000',
                'description' => 'فحمات فرامل مستعملة بحالة جيدة.',
                'condition_grade' => 'good',
                'price' => (60 + $i * 15) * 1000,
                'quantity' => 5,
                'status' => PartStatus::Published,
            ]);
            $part->photos()->create(['file_path' => 'parts/sample-brakes.png']);
            $part->vehicles()->sync(Vehicle::where(['make' => 'Toyota', 'model' => 'Corolla'])->pluck('id'));
        }
    }
}
