<?php

namespace App\Console\Commands;

use App\Models\Atheer\Project;
use App\Models\Tool;
use App\Models\User;
use App\Notifications\AtheerAccessEnding;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

/**
 * Keeps the promise made when ATHEER access ends: the projects stay
 * read-only for a week, the owner is warned on day 0 and day 5, and they
 * are deleted on day 7. Renewing at any point before day 7 clears the clock.
 *
 * Access that ended before the command first saw it starts its week then,
 * so nobody loses work because the scheduler was off.
 */
class AtheerRetention extends Command
{
    protected $signature = 'atheer:retention';

    protected $description = 'Warn people whose ATHEER access ended, then delete their projects after a week';

    public function handle(): int
    {
        $warned = 0;
        $finalWarnings = 0;
        $deleted = 0;
        $restored = 0;

        $owners = User::query()
            ->whereHas('atheerProjects')
            ->with('atheerProjects')
            ->get();

        foreach ($owners as $owner) {
            /** @var Collection<int, Project> $projects */
            $projects = $owner->atheerProjects;

            // Renewed (or always had access): stop the countdown.
            if ($owner->canUseTool(Tool::ATHEER)) {
                foreach ($projects as $project) {
                    if ($project->access_ended_at || $project->access_warned_at || $project->access_final_warned_at) {
                        $project->forceFill([
                            'access_ended_at' => null,
                            'access_warned_at' => null,
                            'access_final_warned_at' => null,
                        ])->save();
                        $restored++;
                    }
                }

                continue;
            }

            // A deactivated account is an admin decision, not an expiry: leave it alone.
            if (! $owner->is_active) {
                continue;
            }

            foreach ($projects as $project) {
                if (! $project->access_ended_at) {
                    $project->forceFill(['access_ended_at' => now()])->save();
                }
            }

            $justWarned = [];

            $toWarn = $projects->filter(fn (Project $project) => ! $project->access_warned_at && $this->daysSince($project) < $this->deleteAfterDays());
            if ($toWarn->isNotEmpty()) {
                $owner->notify(new AtheerAccessEnding($projects->count(), $this->deleteDate($projects)));

                foreach ($toWarn as $project) {
                    $project->forceFill(['access_warned_at' => now()])->save();
                    $justWarned[] = $project->id;
                }

                $warned++;
            }

            $justFinalWarned = [];

            $toFinalWarn = $projects->filter(fn (Project $project) => $project->access_warned_at
                && ! $project->access_final_warned_at
                && $this->daysSince($project) >= $this->warningAfterDays()
                && ! in_array($project->id, $justWarned, true));

            if ($toFinalWarn->isNotEmpty()) {
                $owner->notify(new AtheerAccessEnding($projects->count(), $this->deleteDate($projects), final: true));

                foreach ($toFinalWarn as $project) {
                    $project->forceFill(['access_final_warned_at' => now()])->save();
                    $justFinalWarned[] = $project->id;
                }

                $finalWarnings++;
            }

            foreach ($projects as $project) {
                // Delete only after both warnings have gone out, and never in
                // the same run that sent the final warning.
                if ($this->daysSince($project) >= $this->deleteAfterDays()
                    && $project->access_final_warned_at
                    && ! in_array($project->id, $justFinalWarned, true)) {
                    $project->delete();
                    $deleted++;
                }
            }
        }

        $this->info("ATHEER retention: {$warned} warned, {$finalWarnings} final warnings, {$deleted} deleted, {$restored} restored.");

        return self::SUCCESS;
    }

    private function daysSince(Project $project): int
    {
        return (int) $project->access_ended_at->copy()->startOfDay()->diffInDays(today());
    }

    /** @param  Collection<int, Project>  $projects */
    private function deleteDate(Collection $projects): CarbonInterface
    {
        return $projects
            ->map(fn (Project $project) => $project->access_ended_at->copy()->addDays($this->deleteAfterDays()))
            ->sort()
            ->first() ?? now()->addDays($this->deleteAfterDays());
    }

    private function warningAfterDays(): int
    {
        return (int) config('atheer.retention_warning_days');
    }

    private function deleteAfterDays(): int
    {
        return (int) config('atheer.retention_delete_days');
    }
}
