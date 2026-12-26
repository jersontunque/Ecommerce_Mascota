<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@tienda.com']);

        // forceFill porque "role" no está en $fillable a propósito
        // (así nadie puede registrarse como admin enviando role: "admin")
        $admin->forceFill([
            'name' => 'Administrador',
            'password' => 'Admin12345', // el modelo User la cifra automáticamente (cast "hashed")
            'role' => 'admin',
            'email_verified_at' => now(),
        ])->save();
    }
}