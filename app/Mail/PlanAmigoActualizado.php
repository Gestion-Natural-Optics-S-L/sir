<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Aviso a facturación cuando un cliente guarda su elección del Plan Amigo desde el SIR. */
class PlanAmigoActualizado extends Mailable
{
    public function __construct(
        public string $weblogin,
        public string $axapta,
        public int $year,
        public string $grupoRappel,
        public string $tipoRappel,
        public bool $metalico,
        public array $opciones,
        public string $notas,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Actualización PLAN AMIGO desde SIR');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.plan-amigo-actualizado');
    }
}
