<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Emails\EmailSamples;
use Illuminate\Http\Request;

/** Aperçu des e-mails de la boutique avec des données factices (aucun envoi). */
class EmailPreviewController extends Controller
{
    public function index(Request $request)
    {
        $labels = EmailSamples::labels();
        $current = array_key_exists($request->query('type'), $labels) ? $request->query('type') : array_key_first($labels);

        return view('admin.pages.emails.preview', [
            'title' => 'Aperçu des e-mails',
            'labels' => $labels,
            'current' => $current,
            'format' => $request->query('format') === 'texte' ? 'texte' : 'html',
        ]);
    }

    public function show(Request $request, string $type)
    {
        $mail = EmailSamples::make($type);
        abort_if($mail === null, 404);

        if ($request->query('format') === 'texte') {
            // Version texte brut telle que reçue par les clients mail sans HTML.
            return response($mail->renderText(), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return response($mail->render(), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}
