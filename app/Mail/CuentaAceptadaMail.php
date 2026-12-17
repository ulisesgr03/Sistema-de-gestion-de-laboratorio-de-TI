<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CuentaAceptadaMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $rolAsignado;
    public string $loginUrl;

    /**
     * Crea una nueva instancia del correo de notificación de cuenta aprobada.
     */
    public function __construct(public User $user)
    {
        $this->rolAsignado = $user->primaryRoleLabel();
        $this->loginUrl = url('/login');
    }

    /**
     * Configura el asunto y metadatos del correo institucional.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Cuenta Aceptada - Sistema de Gestión de Laboratorios de TI',
        );
    }

    /**
     * Define la vista Blade limpia e institucional del correo.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.cuenta-aceptada',
            with: [
                'user' => $this->user,
                'rolAsignado' => $this->rolAsignado,
                'loginUrl' => $this->loginUrl,
            ],
        );
    }

    /**
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
