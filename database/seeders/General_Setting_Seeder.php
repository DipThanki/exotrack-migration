<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class General_Setting_Seeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $keys = collect([
            'id',
            'label',
            'unique_name',
            'type',
            'value',
            'options',
            'extra',
            'hint',
        ]);
        $values = [
            [
                Str::uuid(),
                __('admin.site_name'),
                'site_name',
                'text',
                'Exo Track',
                null,
                json_encode([
                    'required' => 'required',
                ]),
                __('admin.site_name_hint'),
            ],
            [
                Str::uuid(),
                __('admin.site_logo'),
                'site_logo',
                'file',
                '',
                null,
                json_encode([
                    'accept' => "image/*",
                ]),
                __('admin.site_logo_hint')
            ],
            [
                Str::uuid(),
                __('admin.small_site_logo'),
                'small_site_logo',
                'file',
                '',
                null,
                json_encode([
                    'accept' => "image/*",
                ]),
                __('admin.small_site_logo_hint')
            ],
            [
                Str::uuid(),
                __('admin.favicon'),
                'Favicon',
                'file',
                '',
                null,
                json_encode([
                    'accept' => "image/*",
                ]),
                __('admin.favicon_hint')
            ],
            [
                Str::uuid(),
                __('admin.footer_text'),
                'footer_text',
                'textarea',
                'Footer Text',
                null,
                json_encode([
                    'maxlength' => "255",
                    'required' => 'required',
                ]),
                __('admin.footer_text_hint')
            ],
            [
                Str::uuid(),
                __('admin.admin_email'),
                'ADMIN_EMAIL',
                'email',
                'admin@example.com',
                null,
                json_encode([
                    'maxlength' => "255",
                    'required' => 'required',
                ]),
                __('admin.admin_email_hint')
            ],
            [
                Str::uuid(),
                __('admin.admin_mobile'),
                'ADMIN_MOBILE',
                'text',
                '+1-63512342345',
                null,
                json_encode([
                    'minlength' => "10",
                    'maxlength' => "25",
                    'required' => 'required',
                    'onkeypress' => 'return /[0-9+-]/i.test(event.key)',
                ]),
                __('admin.admin_mobile_hint')
            ]
        ];
        DB::table('general_settings')->truncate();
        foreach ($values as $value) {
            $data = $keys->combine($value);
            DB::table('general_settings')->insert($data->all());
        }

    }
}
