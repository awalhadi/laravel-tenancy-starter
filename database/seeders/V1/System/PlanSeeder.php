<?php

namespace Database\Seeders\V1\System;

use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\System\Plan;

class PlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Basic',
                'description' => 'Basic plan',
                'status' => 'active',
                'has_trial' => true,
                'trial_days' => 7,
                'prices' => [
                    [
                        'regular_price' => 1000,
                        'old_price' => 1000,
                        'currency' => 'USD',
                        'duration_type' => 'monthly',
                        'duration_interval' => 1,
                        'status' => 'active',
                    ],
                    [
                        'regular_price' => 9000,
                        'old_price' => 12000,
                        'currency' => 'USD',
                        'duration_type' => 'yearly',
                        'duration_interval' => 1,
                        'status' => 'active',
                    ]
                ],
                'features' => [
                    [
                        'name' => 'Feature 1',
                        'description' => 'Feature 1',
                        'value' => '100',
                        'type' => 'number',
                    ],
                    [
                        'name' => 'Feature 2',
                        'description' => 'Feature 2',
                        'value' => '100',
                        'type' => 'number',
                    ]
                ]
            ],
            [
                'name' => 'Standard',
                'description' => 'Standard plan',
                'status' => 'active',
                'has_trial' => true,
                'trial_days' => 7,
                'prices' => [
                    [
                        'regular_price' => 1000,
                        'old_price' => 1000,
                        'currency' => 'USD',
                        'duration_type' => 'monthly',
                        'duration_interval' => 1,
                        'status' => 'active',
                    ],
                    [
                        'regular_price' => 5000,
                        'old_price' => 6000,
                        'currency' => 'USD',
                        'duration_type' => 'monthly',
                        'duration_interval' => 6,
                        'status' => 'active',
                    ]
                ],
                'features' => [
                    [
                        'name' => 'Feature 1',
                        'description' => 'Feature 1',
                        'value' => '100',
                        'type' => 'number',
                    ],
                    [
                        'name' => 'Feature 2',
                        'description' => 'Feature 2',
                        'value' => '100',
                        'type' => 'number',
                    ]
                ]
            ],
            [
                'name' => 'Premium',
                'status' => 'active',
                'has_trial' => true,
                'trial_days' => 7,
                'features' => [
                    [
                        'name' => 'Feature 1',
                        'description' => 'Feature 1',
                        'value' => '100',
                        'type' => 'number',
                    ],
                    [
                        'name' => 'Feature 2',
                        'description' => 'Feature 2',
                        'value' => '100',
                        'type' => 'number',
                    ]
                ],
                'prices' => [
                    [
                        'regular_price' => 1000,
                        'old_price' => 1000,
                        'currency' => 'USD',
                    ]
                ]
            ]
        ];
        // dd($plans);
        foreach ($plans as $planNew) {
            $plan = Plan::updateOrCreate([
                'name' => $planNew['name'],
            ], [
                'name' => $planNew['name'],
                'label' => $planNew['name'],
                'is_free' => false,
                'has_trial' => $planNew['has_trial'] ?? false,
                'trial_days' => $planNew['trial_days'] ?? 7,
                'status' => 'active',
            ]);
            foreach ($planNew['prices'] as $price) {
                $plan->prices()->updateOrCreate([
                    'plan_id'           => $plan->id,
                    'regular_price'     => $price['regular_price'],
                    'old_price'         => $price['old_price'],
                    'currency'          => 'USD',
                    'duration_type'     => $price['duration_type'] ?? 'monthly',
                    'duration_interval' => $price['duration_interval'] ?? 1,
                    'status'            => 'active',
                ]);
            }
            foreach ($planNew['features'] as $feature) {
                $plan->features()->updateOrCreate([
                    'name' => $feature['name'],
                    'value' => $feature['value'],
                    'type' => $feature['type'] ?? 'text',
                ]);
            }
        }
    }
}
