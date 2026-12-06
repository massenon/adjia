<?php

namespace Tests\Feature\Seo;

use Tests\TestCase;

class LlmsTxtTest extends TestCase
{
    public function test_llms_txt_est_un_markdown_avec_un_titre_h1_et_des_liens_vers_les_pages_cles()
    {
        $txt = (string) file_get_contents(public_path('llms.txt'));

        $this->assertMatchesRegularExpression('/\A# \S/', $txt);
        $this->assertSame(1, preg_match_all('/^# /m', $txt));
        foreach (['/boutique', '/nos-realisations', '/formations', '/contact-us'] as $chemin) {
            $this->assertStringContainsString('https://adjiacompany.com' . $chemin . ')', $txt);
        }
    }
}
