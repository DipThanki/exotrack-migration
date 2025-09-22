<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Illuminate\Support\Str;

class RoleWiseUsersSeeder extends Seeder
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
                'John',
                'Doe',
                'John Doe',
                'Secretariat',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'secretariat@example.com',
                'user'
            ],
            [
                Str::uuid(),
                'Jane',
                'Doe',
                'Jane Doe',
                'Coordinator',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'jane@example.com',
                'user'
            ],
            [
                Str::uuid(),
                'Ema',
                'May',
                'Ema May',
                'Financial Authorities',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'ema@example.com',
                'user'
            ],
            [
                Str::uuid(),
                'Eva',
                'May',
                'Eva May',
                'DTMF Assistant',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'eva@example.com',
                'user'
            ],
            [
                Str::uuid(),
                'Suresh',
                'May',
                'Suresh May',
                'DTMF Officers',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'suresh@example.com',
                'user'
            ],
            [
                Str::uuid(),
                'Dipak',
                'May',
                'Dipak May',
                'DTMF Delegate',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'dipak@example.com',
                'user'
            ],
            [
                Str::uuid(),
                'Ravi',
                'May',
                'Ravi May',
                'Fiscal Advisor',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'ravi@example.com',
                'user'
            ],
            [
                Str::uuid(),
                'Chief',
                'May',
                'Chief May',
                'Chief of Staff',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'chief@example.com',
                'user'
            ],
            [
                Str::uuid(),
                'Minister',
                'May',
                'Minister May',
                'Minister of Finance',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'minister@example.com',
                'user'
            ],
            [
                Str::uuid(),
                'CSPP',
                'May',
                'CSPP May',
                'CSPP',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'cspp@example.com',
                'user'
            ],
            [
                Str::uuid(),
                'Applicant',
                'May',
                'Applicant May',
                'Applicant',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'applicant@example.com',
                'user'
            ],
            [
                Str::uuid(),
                'DGDA Agency',
                'May',
                'DGDA Agency May',
                'DGDA Agency',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'dgda@example.com',
                'user'
            ],
            [
                Str::uuid(),
                'DGI Agency',
                'May',
                'DGI Agency May',
                'DGI Agency',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'dgi@example.com',
                'user'
            ],
            [
                Str::uuid(),
                'DGRAD Agency',
                'May',
                'DGRAD Agency May',
                'DGRAD Agency',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'dgrad@example.com',
                'user'
            ],
            [
                Str::uuid(),
                'DTMF Delegation',
                'May',
                'DTMF Delegation May',
                'DTMF Delegation',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'dtmf@example.com',
                'user'
            ],
            [
                Str::uuid(),
                'DTMF Director',
                'May',
                'DTMF Director May',
                'DTMF Director',
                '$2y$10$xSE0bKpmdgEHEe0rjpudB.3NiTFBnHqOW/0/EvvKpaY7Fx5nldgfq',
                'dtmfdir@example.com',
                'user'
            ],
        ];


        foreach ($values as $key => $value) {
            $data = $keys->combine($value);
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                $data->all()
            );
            $user->assignRole($data['role']);
        }
    }
}
