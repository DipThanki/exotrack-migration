<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Mail\Mailables\Address;
use App\Models\Request;

class StageChangeNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $request;
    public $previousStatus;
    public $newStatus;
    public $comment;
    public $allTracks;
    public $requestFlow;

    /**
     * Create a new message instance.
     */
    public function __construct(Request $request, $previousStatus, $newStatus, $comment = null)
    {
        $this->request = $request;
        $this->previousStatus = $previousStatus;
        $this->newStatus = $newStatus;
        $this->comment = $comment;
        $this->allTracks = $request->tracks()->orderBy('created_at', 'asc')->get();
        $this->requestFlow = config('request-flow.flow');
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Mise à jour du statut de demande - Demande #' . $this->request->request_unique_number,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.stage-change-new',
            with: [
                'request' => $this->request,
                'previousStatus' => $this->previousStatus,
                'newStatus' => $this->newStatus,
                'comment' => $this->comment,
                'allTracks' => $this->allTracks,
                'requestFlow' => $this->requestFlow,
                'user' => $this->request->user ?? (object)['name' => 'Demandeur'],
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
