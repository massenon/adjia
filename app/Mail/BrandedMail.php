<?php

namespace App\Mail;

use App\Support\Emails\EmailBrand;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\URL;

/**
 * Base de tous les e-mails de la boutique : identité (logo, coordonnées), version HTML + texte brut,
 * lien de désinscription signé pour les messages commerciaux. Mis en file d'attente (QUEUE_CONNECTION=sync
 * les envoie immédiatement ; voir docs/EMAILS.md).
 *
 * Les vues sont dans resources/views/emails/{template}.blade.php et emails/text/{template}.blade.php.
 */
abstract class BrandedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    protected ?string $recipient = null;

    abstract protected function template(): string;

    abstract protected function subjectLine(): string;

    /** @return array<string, mixed> variables propres au message */
    abstract protected function data(): array;

    /** Phrase d'aperçu affichée par les boîtes de réception à côté de l'objet. */
    protected function preheader(): string
    {
        return '';
    }

    /** Message commercial (relance, demande d'avis, newsletter) : désinscription possible, et respectée à l'envoi. */
    public function isCommercial(): bool
    {
        return false;
    }

    public function withRecipient(string $email): static
    {
        $this->recipient = $email;

        return $this;
    }

    public function build()
    {
        $brand = EmailBrand::current();
        $subject = $this->subjectLine();

        $this->from(config('mail.from.address') ?: ($brand->email ?: 'contact@' . parse_url(url('/'), PHP_URL_HOST)), $brand->name);
        if ($brand->email !== '') {
            $this->replyTo($brand->email, $brand->name);
        }

        $unsubscribeUrl = $this->unsubscribeUrl();
        if ($unsubscribeUrl !== null) {
            $this->withSwiftMessage(fn ($message) => $message->getHeaders()->addTextHeader('List-Unsubscribe', '<' . $unsubscribeUrl . '>'));
        }

        return $this->subject($subject)
            ->view('emails.' . $this->template())
            ->text('emails.text.' . $this->template())
            ->with($this->data() + [
                'brand' => $brand,
                'subject' => $subject,
                'preheader' => $this->preheader(),
                'unsubscribeUrl' => $unsubscribeUrl,
            ]);
    }

    /** Version texte brut (aperçu admin, tests). */
    public function renderText(): string
    {
        $this->build();

        return view('emails.text.' . $this->template(), $this->buildViewData())->render();
    }

    private function unsubscribeUrl(): ?string
    {
        if (! $this->isCommercial() || $this->recipient === null) {
            return null;
        }

        return URL::signedRoute('emails.unsubscribe', ['e' => Crypt::encryptString($this->recipient)]);
    }
}
