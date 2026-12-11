<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Jiten (11 Dec 2026): "factory agar HFS ke criteria ko satisfy karta hy toh usko live kardo" - no waiting for him.
return new class extends Migration
{
    private const MAP = [
        'Nothing is sent, published or approved without Jiten. Teams make drafts and lists.' => 'Nothing is sent or published without Jiten, with one exception: a factory that meets the HFS criteria (Factory Scout playbook) goes live on the website by itself. Teams make drafts and lists.',
        'Jiten approves every factory himself after verifying details.' => 'A Factory Scout find that meets the HFS criteria goes live on the website by itself (under a public alias, without the Verified badge, which still needs a factory visit). Jiten can reject or put live any factory himself.',
    ];

    public function up(): void
    {
        foreach (self::MAP as $old => $new) {
            DB::table('team_notes')->where('team', 'all')->where('kind', 'rule')->where('body', $old)->update(['body' => $new, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        foreach (self::MAP as $old => $new) {
            DB::table('team_notes')->where('team', 'all')->where('kind', 'rule')->where('body', $new)->update(['body' => $old]);
        }
    }
};
