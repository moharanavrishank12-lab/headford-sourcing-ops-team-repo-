<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// HeadFord Ops: the AI teams' brain, work and daily log, in their own app and database (not inside Claude, not inside the website).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_notes', function (Blueprint $table) {
            $table->id();
            $table->string('team', 20)->index();        // all | scout | sales | marketing | tech
            $table->string('kind', 20);                 // rule | playbook | learning | suggestion
            $table->text('body');
            $table->string('author', 10)->default('ai'); // jiten | ai
            $table->unsignedSmallInteger('sort')->default(100);
            $table->timestamps();
        });
        Schema::create('team_items', function (Blueprint $table) {
            $table->id();
            $table->string('team', 20)->index();
            $table->string('type', 20)->index();        // factory | buyer | guide
            $table->string('ukey', 190)->unique();      // team:type:title (lowercase) so nothing is added twice
            $table->string('title', 190);
            $table->string('status', 30)->default('found')->index();
            $table->unsignedTinyInteger('score')->nullable();
            $table->json('data')->nullable();
            $table->string('jiten_note', 500)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
        Schema::create('team_runs', function (Blueprint $table) {
            $table->id();
            $table->string('team', 20)->index();
            $table->string('summary', 500);
            $table->string('needs_jiten', 500)->nullable();
            $table->json('numbers')->nullable();
            $table->timestamps();
        });

        // Starting brain (rules + playbooks). Jiten edits all of it in HeadFord Ops > Brain.
        $now = now();
        $rows = [];
        $add = function (string $team, string $kind, array $lines, string $author) use (&$rows, $now) {
            foreach ($lines as $i => $l) {
                $rows[] = ['team' => $team, 'kind' => $kind, 'body' => $l, 'author' => $author, 'sort' => ($i + 1) * 10, 'created_at' => $now, 'updated_at' => $now];
            }
        };
        $add('all', 'rule', [
            'Nothing is sent, published or approved without Jiten. Teams make drafts and lists.',
            'Never send from or mention jiten.azureinc@gmail.com. mark@headfordtechnology.biz is only for HeadFord sales, never for HeadFord Sourcing.',
            'Claude never opens Cloudways; Jiten does Cloudways steps himself.',
            'Jiten approves every factory himself after verifying details.',
            'Notes to Jiten in simple Hinglish; anything for buyers or factories in plain English (US English for buyers).',
            'Facts only from pages actually opened, with links. No invented numbers, names, emails or case studies.',
            'All team memory and work is stored in HeadFord Ops (its own app and database), never inside Claude and never inside the website.',
        ], 'jiten');
        $add('scout', 'playbook', [
            'Real factory signals: photos of machines and workers, an address in an industrial area (Agra: Sikandra, Foundry Nagar; Kanpur: Jajmau tannery belt, Panki; Jaipur: Sitapura, Sanganer, Bagru), GST business type shows manufacturing, export certificates, brand clients named on the site.',
            'Trader signals: dozens of unrelated categories, only stock photos, a city-centre office address, "supplier/dealer" wording, no production details.',
            'GSTIN: 15 characters; the first 2 digits are the state (09 Uttar Pradesh, 08 Rajasthan, 07 Delhi). A Jaipur factory with an 09 GSTIN is a red flag.',
            'Best sources first: CLE and EPCH member directories, IILF and IHGF Delhi Fair exhibitor lists, then the factory website; IndiaMART and TradeIndia mix in many traders.',
            'A good invite names the factory\'s own product and where we saw it; generic invites get ignored.',
        ], 'jiten');
        $add('sales', 'playbook', [
            'Best-fit buyer: a US DTC brand with its own leather goods or home textiles, roughly 20-300 products, imports from China today, sells on its own site (often Shopify) and maybe Amazon.',
            'The hook is money, in plain facts: US duty on goods from India is lower than from China today, so landed cost per unit can drop. Show it with our free calculator, never with invented savings.',
            'Personalize with one real detail from their store (a product name, a collection, their materials).',
            'First email under 120 words, one easy question, no attachments, no hype words.',
            'Skip brands that clearly manufacture in the US or already source from India (they say so on their About page).',
        ], 'jiten');
        $add('marketing', 'playbook', [
            'One guide = one main search phrase in the title, the first paragraph and one heading.',
            'US brand owners want cost, duty, MOQ, timelines, quality risk and how inspection works. Answer with numbers that have sources.',
            'Duty and tariff facts change often: check them on the day (CBP, USTR, Federal Register) and date them in the text.',
            'Every guide links to the landed cost calculator and the free sourcing request page.',
            'Plain US English, short paragraphs, one checklist, no fluff, no copied text.',
        ], 'jiten');
        $add('tech', 'playbook', [
            'Health = Website checks green, last Deploy green, Autopilot ran within the last 2 hours.',
            'Known causes: Cloudways app users have no shell (deploy uses SFTP plus a secret finish step); missing storage folders cause "Server Error"; a trailing slash in APP_URL broke the finish step; Varnish can show old pages.',
            'GitHub stops scheduled workflows after 60 days without a push: then Jiten presses Actions > Autopilot > Enable workflow. Backup: Cloudways cron running cron/autopilot.php hourly.',
            'Report only; fixes happen in a chat with Jiten.',
        ], 'jiten');
        DB::table('team_notes')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('team_runs');
        Schema::dropIfExists('team_items');
        Schema::dropIfExists('team_notes');
    }
};
