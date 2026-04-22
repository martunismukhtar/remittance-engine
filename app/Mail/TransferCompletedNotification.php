<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TransferCompletedNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $fromCurrency;
    public $toCurrency;
    public $fromAmount;
    public $toAmount;
    public $fee;
    public $exchangeRate;
    public $transactionReference;
    public $transferReference;
    public $receiverName;
    public $createdAt;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $fromCurrency,
        string $toCurrency,
        float $fromAmount,
        float $toAmount,
        float $fee,
        float $exchangeRate,
        string $transactionReference,
        string $transferReference,
        string $receiverName,
        string $createdAt
    ) {
        $this->fromCurrency = $fromCurrency;
        $this->toCurrency = $toCurrency;
        $this->fromAmount = $fromAmount;
        $this->toAmount = $toAmount;
        $this->fee = $fee;
        $this->exchangeRate = $exchangeRate;
        $this->transactionReference = $transactionReference;
        $this->transferReference = $transferReference;
        $this->receiverName = $receiverName;
        $this->createdAt = $createdAt;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Transfer Successful - Transaction #' . $this->transferReference,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.transfer-completed',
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
