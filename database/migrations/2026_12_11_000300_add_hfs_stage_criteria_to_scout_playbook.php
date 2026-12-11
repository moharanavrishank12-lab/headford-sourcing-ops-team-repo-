<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Jiten's rule (11 Dec 2026): a factory that meets HFS's criteria goes live on the website without waiting
// for anyone. These are the criteria for HFS's current stage, kept in Ops (Brain > Factory Scout) so Jiten
// can edit them there; the Scout reads them every run.
return new class extends Migration
{
    private const LINES = [
        "HFS stage (Dec 2026): pre-launch, no buyers or orders yet, minimum order \$2,000. The first 3-5 orders decide our name, so pick factories that make small first orders go right.",
        'GO (goes live on the website by itself) only when ALL are true: makes the product itself (not a trader); small or mid-size, about 10-100 workers (never "too big": 300+ workers, millions of pieces a year or a Star Export House); already exports, best to the USA; our categories (leather bags, wallets, belts, small leather goods; block-print cushion covers, table linen, throws, quilts); a valid GSTIN seen on a page you opened.',
        'LATER (waits hidden): fits but something is missing or unclear (no GSTIN, size unknown, export unknown, wide mixed catalogue, address not checked).',
        'NO (never listed): trader or wholesaler signs, unrelated goods (chemicals, rubber, safety shoes, saddlery only), too big, PU/faux leather only, fabric-only printers with no finished home textiles.',
        'Save the verdict on every factory: data.stage_fit = go | later | no, and data.stage_reason = one line with the facts behind it.',
    ];

    public function up(): void
    {
        $now = now();
        $sort = (int) DB::table('team_notes')->where('team', 'scout')->where('kind', 'playbook')->max('sort');
        foreach (self::LINES as $i => $line) {
            DB::table('team_notes')->insert(['team' => 'scout', 'kind' => 'playbook', 'body' => $line, 'author' => 'jiten', 'sort' => $sort + ($i + 1) * 10, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        DB::table('team_notes')->where('team', 'scout')->where('kind', 'playbook')->whereIn('body', self::LINES)->delete();
    }
};
