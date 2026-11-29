<?php

namespace App\Mail;

use App\Models\Usuario;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Correo con la credencial de acceso y la contraseña temporal del tutor.
 *
 * Se envía de forma inmediata (no en cola): en el hosting no hay un
 * proceso permanente de colas y así el coordinador sabe al instante
 * si el envío funcionó.
 */
class CredencialesTutorMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Usuario $usuario,
        public string $contrasenaTemporal,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tu cuenta de tutor en el Sistema de Prácticas Profesionales UAM',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.credenciales-tutor',
            text: 'emails.credenciales-tutor-texto',
            with: [
                'nombre' => trim($this->usuario->nombre . ' ' . ($this->usuario->apellido ?? '')),
                'credencial' => $this->usuario->credencial,
                'contrasena' => $this->contrasenaTemporal,
                'urlLogin' => route('login'),
            ],
        );
    }
}
