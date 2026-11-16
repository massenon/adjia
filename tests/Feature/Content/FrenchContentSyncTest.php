<?php

namespace Tests\Feature\Content;

use Database\Seeders\FrenchContentSyncSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FrenchContentSyncTest extends TestCase
{
    use RefreshDatabase;

    private function aboutRow(array $over = []): int
    {
        return DB::table('about_us_pages')->insertGetId($over + [
            'Location' => 'features',
            'en_Title_One' => 'Notre atout le plus important',
            'fr_Title_One' => 'لماذا أخترتنا',
            'en_Description_One' => 'Nous investissons dans les personnes.',
            'fr_Description_One' => 'نعتقد أن ارتداء الملابس',
        ]);
    }

    public function test_les_colonnes_fr_reprennent_le_francais_des_colonnes_en(): void
    {
        $id = $this->aboutRow();

        (new FrenchContentSyncSeeder)->run();

        $row = DB::table('about_us_pages')->find($id);
        $this->assertSame('Notre atout le plus important', $row->fr_Title_One);
        $this->assertSame('Nous investissons dans les personnes.', $row->fr_Description_One);
    }

    public function test_il_ne_reste_aucun_caractere_arabe_apres_synchronisation(): void
    {
        // en_* vide : le texte arabe de fr_* est supprimé plutôt que conservé
        $id = $this->aboutRow(['en_Title_One' => null, 'fr_Title_One' => 'مجموعة الرجال']);

        (new FrenchContentSyncSeeder)->run();

        $this->assertDoesNotMatchRegularExpression('/\p{Arabic}/u', (string) DB::table('about_us_pages')->find($id)->fr_Title_One);
    }

    public function test_le_seeder_est_idempotent(): void
    {
        $id = $this->aboutRow();

        (new FrenchContentSyncSeeder)->run();
        $apres1 = (array) DB::table('about_us_pages')->find($id);
        (new FrenchContentSyncSeeder)->run();

        $this->assertSame($apres1, (array) DB::table('about_us_pages')->find($id));
    }
}
