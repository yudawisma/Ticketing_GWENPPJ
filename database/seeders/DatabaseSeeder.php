<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $depts = collect(['Toko', 'Gudang', 'Penjualan', 'Keuangan'])
            ->mapWithKeys(fn ($n) => [$n => Department::create(['nama' => $n])]);

        foreach ([
            ['Printer', 24],
            ['Tinta/toner', 48],
            ['Komputer/laptop', 24],
            ['Jaringan/internet', 8],
            ['Aplikasi/sistem kasir', 8],
            ['Perlengkapan lain', 72],
        ] as [$nama, $sla]) {
            Category::create(['nama' => $nama, 'sla_jam' => $sla]);
        }

        $akun = [
            ['Admin IT',          'admin@gwen.test',       'admin',      'Admin',             null],
            ['IT Support',        'it@gwen.test',          'it_support', 'IT Support',        null],
            ['Kasir Contoh',      'kasir@gwen.test',       'staff',      'Kasir',             'Toko'],
            ['BA Contoh',         'ba@gwen.test',          'staff',      'BA',                'Toko'],
            ['Staf Gudang',       'gudang@gwen.test',      'staff',      'Staf Gudang',       'Gudang'],
            ['Supervisor Gudang', 'spv.gudang@gwen.test',  'supervisor', 'Supervisor Gudang', 'Gudang'],
            ['Penjualan Contoh',  'penjualan@gwen.test',   'staff',      'Penjualan',         'Penjualan'],
            ['Keuangan Contoh',   'keuangan@gwen.test',    'staff',      'Keuangan',          'Keuangan'],
        ];

        User::unguarded(function () use ($akun, $depts) {
            $pw = Hash::make('password');

            foreach ($akun as [$nama, $email, $role, $jabatan, $divisi]) {
                User::create([
                    'name' => $nama,
                    'email' => $email,
                    'password' => $pw,
                    'role' => $role,
                    'jabatan' => $jabatan,
                    'department_id' => $divisi ? $depts[$divisi]->id : null,
                    'email_verified_at' => now(),
                ]);
            }
        });
    }
}