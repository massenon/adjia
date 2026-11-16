<?php

namespace Database\Seeders;

use App\Models\Admin\Testimonial;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Supprime la fausse preuve sociale de démonstration (base LOCALE uniquement) :
 *  - témoignages dont le texte français est un faux texte en arabe ;
 *  - avis liés aux comptes de démonstration « William Smith » et « Roger Rover ».
 *
 * Réversible : les lignes supprimées sont sauvegardées dans storage/app/backups/demo-social-proof.json,
 * et `(new RemoveDemoSocialProofSeeder)->restore()` les remet en place (voir docs/AVIS.md).
 *
 *   php artisan db:seed --class=RemoveDemoSocialProofSeeder
 */
class RemoveDemoSocialProofSeeder extends Seeder
{
    private const DEMO_USERS = ['William Smith', 'Roger Rover'];

    /** Fichier de sauvegarde (par défaut : storage/app/backups/demo-social-proof.json). */
    public ?string $backupFile = null;

    public function run()
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->error('RemoveDemoSocialProofSeeder est réservé aux environnements local et testing.');

            return;
        }

        $testimonials = Testimonial::all()->filter(fn ($t) => preg_match('/\p{Arabic}/u', (string) $t->fr_Description) === 1);
        $demoUserIds = User::whereIn('name', self::DEMO_USERS)->pluck('id');
        $reviews = ProductReview::whereIn('user_id', $demoUserIds)->get();

        if ($testimonials->isEmpty() && $reviews->isEmpty()) {
            $this->command?->info('Rien à supprimer.');

            return;
        }

        File::ensureDirectoryExists(dirname($this->backupPath()));
        File::put($this->backupPath(), json_encode([
            'testimonials' => $testimonials->map->getAttributes()->values(),
            'product_reviews' => $reviews->map->getAttributes()->values(),
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        DB::transaction(function () use ($testimonials, $reviews) {
            Testimonial::whereIn('id', $testimonials->pluck('id'))->delete();
            ProductReview::whereIn('id', $reviews->pluck('id'))->delete();
        });

        $this->command?->info(sprintf('%d témoignage(s) et %d avis supprimés ; sauvegarde : %s', $testimonials->count(), $reviews->count(), $this->backupPath()));
    }

    /** Remet en place les lignes sauvegardées par run() (ignore celles déjà présentes). */
    public function restore(): void
    {
        if (! File::exists($this->backupPath())) {
            return;
        }
        $backup = json_decode(File::get($this->backupPath()), true);
        foreach (['testimonials', 'product_reviews'] as $table) {
            foreach ($backup[$table] ?? [] as $row) {
                DB::table($table)->insertOrIgnore($row);
            }
        }
    }

    private function backupPath(): string
    {
        return $this->backupFile ?? storage_path('app/backups/demo-social-proof.json');
    }
}
