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
use App\Models\SchedulingSheet;

class RequestNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $request;
    public $notificationType;
    public $subject;
    public $message;
    public $recipient;
    public $recipientType;
    public $comment;
    public $schedulingSheet;

    /**
     * Create a new message instance.
     */
    public function __construct(
        Request $request,
        string $notificationType,
        string $subject,
        string $message,
        $recipient,
        string $recipientType = 'authority',
        string $comment = null,
        SchedulingSheet $schedulingSheet = null
    ) {
        $this->request = $request;
        $this->notificationType = $notificationType;
        $this->subject = $subject;
        $this->message = $message;
        $this->recipient = $recipient;
        $this->recipientType = $recipientType;
        $this->comment = $comment;
        $this->schedulingSheet = $schedulingSheet;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        // Determine template based on recipient type
        $template = $this->recipientType === 'applicant' 
            ? 'emails.request-notification-applicant' 
            : 'emails.request-notification-authority-new';

        return new Content(
            view: $template,
            with: [
                'request' => $this->request,
                'notificationType' => $this->notificationType,
                'subject' => $this->subject,
                'emailMessage' => $this->message,
                'recipient' => $this->recipient,
                'recipientType' => $this->recipientType,
                'comment' => $this->comment,
                'schedulingSheet' => $this->schedulingSheet,
                'recipientName' => $this->getRecipientName(),
                'requestDetails' => $this->getRequestDetails(),
                'appName' => config('app.name', 'ExoTrack'),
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

    /**
     * Get recipient name from recipient data
     */
    private function getRecipientName(): string
    {
        if (is_array($this->recipient)) {
            return $this->recipient['name'] ?? 'Utilisateur';
        }
        
        if (is_object($this->recipient) && property_exists($this->recipient, 'name')) {
            return $this->recipient->name;
        }

        return 'Utilisateur';
    }

    /**
     * Get formatted request details
     */
    private function getRequestDetails(): array
    {
        $details = [
            'request_number' => $this->request->request_unique_number ?? 'N/A',
            'project_name' => $this->request->project->name ?? 'N/A',
            'project_reference' => $this->request->project->reference ?? 'N/A',
            'total_amount' => $this->formatAmount(),
            'current_status' => $this->request->current_status ?? 'N/A',
            'created_date' => $this->request->created_at ? $this->request->created_at->format('d/m/Y') : 'N/A',
        ];

        if ($this->schedulingSheet) {
            $details['fo_number'] = $this->schedulingSheet->fo_number ?? 'N/A';
            $details['fo_created_date'] = $this->schedulingSheet->created_at ? $this->schedulingSheet->created_at->format('d/m/Y') : 'N/A';
        }

        return $details;
    }

    /**
     * Format amount with currency
     */
    private function formatAmount(): string
    {
        try {
            $totalAmount = $this->request->entities()->sum(\DB::raw('quantity * unit_price'));
            $currency = $this->request->project->currency ?? 'USD';
            return number_format($totalAmount, 2) . ' ' . $currency;
        } catch (\Exception $e) {
            return 'N/A';
        }
    }
}
