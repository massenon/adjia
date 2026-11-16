<?php

namespace Tests\Unit\Chat;

use App\Services\Chat\FrenchTextNormalizer;
use PHPUnit\Framework\TestCase;

class FrenchTextNormalizerTest extends TestCase
{
    private function n(): FrenchTextNormalizer
    {
        return new FrenchTextNormalizer();
    }

    public function test_minuscules_accents_et_ponctuation_sont_normalises()
    {
        $this->assertSame('ou etes vous situes a l atelier', $this->n()->fold('Où ÊTES-vous situés à l’atelier ?!'));
    }

    public function test_mots_vides_retires_et_pluriels_ramenes_a_la_meme_racine()
    {
        $this->assertSame($this->n()->tokens('une enseigne'), $this->n()->tokens('les enseignes'));
        $this->assertNotContains('une', $this->n()->tokens('je voudrais une enseigne'));
        $this->assertSame($this->n()->tokens('trophée'), $this->n()->tokens('trophées'));
    }

    public function test_synonymes_courants_ramenes_au_meme_mot()
    {
        $this->assertSame($this->n()->tokens('paiement'), $this->n()->tokens('payer'));
        $this->assertSame($this->n()->tokens('suivi'), $this->n()->tokens('suivre'));
        $this->assertSame($this->n()->tokens('prix'), $this->n()->tokens('combien'));
        $this->assertSame($this->n()->tokens('whatsapp'), $this->n()->tokens('watsapp'));
    }

    public function test_nettoyage_borne_la_longueur_et_retire_les_caracteres_de_controle()
    {
        $texte = "Bonjour\x00\x07   monde" . str_repeat('a', 700);
        $propre = $this->n()->clean($texte, 500);

        $this->assertSame(500, mb_strlen($propre));
        $this->assertStringStartsWith('Bonjour monde', $propre);
        $this->assertStringNotContainsString("\x00", $propre);
    }

    public function test_texte_vide_ou_que_des_mots_vides_ne_donne_aucun_jeton()
    {
        $this->assertSame([], $this->n()->tokens('   '));
        $this->assertSame([], $this->n()->tokens('je veux le de la'));
    }
}
