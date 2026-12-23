<?php

use App\Models\Screen;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        foreach (Screen::all() as $screen) {
            if (strlen((string) $screen->pairing_code) !== 4 || ! ctype_digit((string) $screen->pairing_code)) {
                $screen->update([
                    'pairing_code' => Screen::generatePairingCode(),
                ]);
            }
        }
    }

    public function down(): void
    {
    }
};

