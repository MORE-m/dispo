<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @return array<string, string>
     */
    private function logoPathsByCode(): array
    {
        return [
            'inv_more_hamburg_kombi' => '/images/senders/more-hamburg-kombi.png',
            'inv_more_hamburg_kombi_plus' => '/images/senders/more-hamburg-kombi-plus.png',
            'inv_radio_hamburg' => '/images/senders/radio-hamburg.png',
            'inv_rock_antenne_hamburg' => '/images/senders/rock-antenne-hamburg.png',
            'inv_80er_90er_oldie_antenne_hamburg' => '/images/senders/80er-90er-oldie-antenne-hamburg.png',
            'inv_caravan_fm' => '/images/senders/caravan-fm.png',
            'inv_more_kombi_online_audio' => '/images/senders/more-kombi-online-audio.png',
            'inv_more_kombi_podcast' => '/images/senders/more-kombi-podcast.png',
            'inv_ffn_hamburg_plus' => '/images/senders/ffn-hamburg-plus.png',
            'inv_radio_bollerwagen_dab_plus_hamburg' => '/images/senders/radio-bollerwagen-dab-plus-hamburg.png',
            'inv_more_kombi_events_radio_hamburg' => '/images/senders/more-kombi-events-radio-hamburg.png',
            'inv_more_kombi_events_80er_90er_oldie_antenne_hamburg' => '/images/senders/more-kombi-events-80er-90er-oldie-antenne-hamburg.png',
            'inv_more_kombi_events_caravan_fm' => '/images/senders/more-kombi-events-caravan-fm.png',
            'inv_more_kombi_events_rock_antenne_hamburg' => '/images/senders/more-kombi-events-rock-antenne-hamburg.png',
        ];
    }

    public function up(): void
    {
        if (! Schema::hasTable('inventories')) {
            return;
        }

        foreach ($this->logoPathsByCode() as $code => $path) {
            DB::table('inventories')
                ->where('code', $code)
                ->update(['logo_path' => $path]);
        }
    }

    /**
     * Safe rollback contract (migration #87 / staging already applied):
     * Do NOT null logo_path. Paths may already have been set operationally
     * before this backfill; a blanket null would destroy live sender logos.
     * Rollback is intentionally a no-op; assets under public/images/senders
     * remain the source of truth for the canonical MAT-CORE mapping above.
     */
    public function down(): void
    {
        // Preserve inventory logo_path values on rollback.
    }
};
