<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Models\Administrator;
use App\Models\Customer;
use App\Models\DeliveryDriver;
use App\Models\Merchant;
use Illuminate\Database\Seeder;
use RuntimeException;

/** One account per role for development. The password comes from DEMO_PASSWORD in .env. */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo accounts must not be created in production.');
        }
        $password = config('rabesh.demo_password') ?: throw new RuntimeException('Set DEMO_PASSWORD in backend/.env first.');

        $accounts = [
            [Customer::class, '0910000001', 'زبون تجريبي', 'tripoli', ['delivery_address' => 'طرابلس، حي الأندلس']],
            [DeliveryDriver::class, '0910000002', 'سائق تجريبي', 'tripoli', ['is_available' => true]],
            [Merchant::class, '0910000003', 'تاجر تجريبي', 'tripoli', [
                'store_name' => 'قطع غيار المدينة', 'commercial_reg_no' => 'DEMO-0003', 'delivery_address' => 'طرابلس، طريق السواني',
            ]],
            [Merchant::class, '0910000004', 'تاجر قيد التحقق', 'misrata', [
                'store_name' => 'متجر قيد التحقق', 'commercial_reg_no' => 'DEMO-0004', 'status' => AccountStatus::Pending,
            ]],
            [Administrator::class, '0910000005', 'مدير النظام', 'tripoli', []],
            // A second active store, so that a mixed cart can be tried.
            [Merchant::class, '0910000006', 'تاجر تجريبي ثانٍ', 'benghazi', [
                'store_name' => 'مخزن الساحل', 'commercial_reg_no' => 'DEMO-0006', 'delivery_address' => 'بنغازي، شارع جمال',
            ]],
        ];

        foreach ($accounts as [$class, $phone, $name, $city, $extra]) {
            $class::firstOrCreate(['phone' => $phone], [
                'name' => $name,
                'city' => $city,
                'password' => $password,
                'status' => AccountStatus::Active,
                'locale' => 'ar',
                ...$extra,
            ]);
        }
    }
}
