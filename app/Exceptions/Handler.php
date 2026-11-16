<?php

namespace App\Exceptions;

use App\Exceptions\Caisse\CaisseException;
use App\Exceptions\Facturation\FacturationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        FacturationException::class,
        CaisseException::class,
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // Lien client signé expiré, falsifié ou document introuvable : page française autonome (sans la coque du site).
        $this->renderable(function (HttpExceptionInterface $e, $request) {
            if (! $request->routeIs('facturation.public.*') || $request->expectsJson()) {
                return null;
            }

            return response()->view('facturation.lien-invalide', ['introuvable' => $e->getStatusCode() === 404], $e->getStatusCode() === 404 ? 404 : 403, ['X-Robots-Tag' => 'noindex, nofollow']);
        });

        // Règle métier de la facturation refusée : message français affiché en toast, sans page d'erreur.
        $this->renderable(function (FacturationException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return redirect()->back(fallback: route('admin.facturation.dashboard'))->with('error', $e->getMessage())->withInput();
        });

        // Règle métier de la caisse refusée : message français en JSON (écran de caisse) ou en toast.
        $this->renderable(function (CaisseException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return redirect()->back(fallback: route('admin.caisse.dashboard'))->with('error', $e->getMessage())->withInput();
        });
    }
}
