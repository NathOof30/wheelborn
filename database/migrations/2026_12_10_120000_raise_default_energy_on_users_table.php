<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le jeu n'a pas de boutique payante : le stock de tirages passe de 3 à 10 et celui de tickets d'arène de 5 à 7.
 * Un nouveau compte commence avec ses réserves pleines.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('spin_charges')->default(10)->change();
            $table->unsignedTinyInteger('arena_tickets')->default(7)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('spin_charges')->default(3)->change();
            $table->unsignedTinyInteger('arena_tickets')->default(5)->change();
        });
    }
};
