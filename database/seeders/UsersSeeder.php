<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Illuminate\Support\Str;

class UsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $keys = collect([
            'id',
            'first_name',
            'last_name',
            'name',
            'role',
            'password',
            'email',
            'type',
        ]);
        $values = [
            [
                Str::uuid(),
                'admin',
                'admin',
                'admin',
                'Super Admin',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'admin@example.com',
                'admin'
            ],
            [
                Str::uuid(),
                'developer',
                'developer',
                'developer',
                'Super Admin',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'developer@example.com',
                'admin'
            ],
        ];


        foreach ($values as $key => $value) {
            $data = $keys->combine($value);
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                $data->all()
            );
            $user->assignRole('Super Admin');
        }
    }
}
