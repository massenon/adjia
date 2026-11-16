<?php

namespace Tests\Unit\Compta;

use App\Models\Compta\Compte;
use App\Services\Compta\ChartOfAccountsImporter;
use App\Services\Compta\DepenseService;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class PlanComptableRegleTest extends TestCase
{
    public function test_type_et_lettrage_deduits_du_code()
    {
        $this->assertSame(Compte::CLIENT, ChartOfAccountsImporter::typePour('4111'));
        $this->assertSame(Compte::FOURNISSEUR, ChartOfAccountsImporter::typePour('40111'));
        $this->assertSame(Compte::GENERAL, ChartOfAccountsImporter::typePour('4431'));
        $this->assertTrue(ChartOfAccountsImporter::lettrablePour('4091'));
        $this->assertTrue(ChartOfAccountsImporter::lettrablePour('4112'));
        $this->assertFalse(ChartOfAccountsImporter::lettrablePour('5711'));
    }

    public function test_decomposition_ttc_sans_acces_base()
    {
        $service = (new ReflectionClass(DepenseService::class))->newInstanceWithoutConstructor();

        $this->assertSame([100000, 18000], $service->decomposer(118000, '18'));
        $this->assertSame([5000, 0], $service->decomposer(5000, '0'));
        $this->assertSame([4167, 833], $service->decomposer(5000, '20'));
    }

    public function test_les_classes_du_plan_sont_les_neuf_classes_syscohada()
    {
        $this->assertSame(range(1, 9), array_keys(Compte::CLASSES));
    }
}
