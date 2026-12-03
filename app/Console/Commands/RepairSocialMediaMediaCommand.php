<?php

namespace App\Console\Commands;

use App\Services\InventoryMediumRule\SocialMediaMediumRepairer;
use Illuminate\Console\Command;

/**
 * WP-P2-03: Social-Medien Kind/Methodenzuordnung reparieren (Default: Dry-Run).
 */
class RepairSocialMediaMediaCommand extends Command
{
    protected $signature = 'dispo:repair-social-media-media
                            {--apply : Änderungen schreiben (ohne Flag nur Dry-Run)}
                            {--json : JSON-Ausgabe}';

    protected $description = 'WP-P2-03: Social-Medien auf social_media Kind/Methode setzen (Default Dry-Run)';

    public function handle(SocialMediaMediumRepairer $repairer): int
    {
        $apply = (bool) $this->option('apply');
        $result = $repairer->repair(dryRun: ! $apply);

        if ((bool) $this->option('json')) {
            $encoded = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            $this->line($encoded === false ? '{}' : $encoded);

            return self::SUCCESS;
        }

        $this->info($result['dry_run'] ? 'Dry-Run Social-Media-Repair' : 'Apply Social-Media-Repair');
        $this->line('would_change='.$result['would_change'].' applied='.$result['applied']);
        foreach ($result['targets'] as $target) {
            $this->line(sprintf(
                '- %s: %s [%s]',
                $target['code'],
                $target['status'],
                implode(',', $target['changes'] ?? []),
            ));
        }

        if ($apply) {
            $this->warn('Apply ausgeführt – kein dispo_mat_core-Ziel in diesem Auftrag vorgesehen.');
        }

        return self::SUCCESS;
    }
}
