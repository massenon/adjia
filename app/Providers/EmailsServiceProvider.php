<?php

namespace App\Providers;

use App\Mail\ContactAutoReplyMail;
use App\Mail\NewsletterWelcomeMail;
use App\Models\Admin\Order;
use App\Models\Admin\Subscribe;
use App\Models\Front\Contactus;
use App\Observers\OrderEmailObserver;
use App\Services\Emails\SafeMailer;
use Illuminate\Support\ServiceProvider;

/**
 * Branche les e-mails automatiques (suivi de commande, bienvenue newsletter, réponse au formulaire de contact).
 * Aucun envoi ne bloque jamais l'action du client : voir SafeMailer.
 */
class EmailsServiceProvider extends ServiceProvider
{
    public function boot()
    {
        Order::observe(OrderEmailObserver::class);

        Subscribe::created(fn (Subscribe $abonne) => app(SafeMailer::class)->send($abonne->Subscribe, new NewsletterWelcomeMail()));
        Contactus::created(fn (Contactus $contact) => app(SafeMailer::class)->send($contact->Email, new ContactAutoReplyMail($contact)));
    }
}
