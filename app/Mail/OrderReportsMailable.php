<?php

namespace App\Mail;

use App\Models\CheckoutGroup;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/**
 * Combined order confirmation email carrying 1..N attached PDF shopping reports
 * (one A4 PDF attachment per vendor order to preserve free-tier daily email quotas).
 */
class OrderReportsMailable extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, Order>  $orders
     * @param  array<string, string>  $pdfAttachments  Map of filename => raw PDF binary bytes
     */
    public function __construct(
        public readonly CheckoutGroup $group,
        public readonly Collection $orders,
        public readonly array $pdfAttachments,
        public readonly string $recipientName,
        public readonly string $mailLocale = 'id',
    ) {
        $this->locale($mailLocale);
    }

    /**
     * Build the localized email message subject envelope.
     */
    public function envelope(): Envelope
    {
        $subject = $this->mailLocale === 'en'
            ? "medif.in - Shopping Report ({$this->group->group_code})"
            : "medif.in - Laporan Belanja Anda ({$this->group->group_code})";

        return new Envelope(subject: $subject);
    }

    /**
     * Build the HTML email body content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.order-confirmation',
            with: [
                'group' => $this->group,
                'orders' => $this->orders,
                'recipientName' => $this->recipientName,
                'mailLocale' => $this->mailLocale,
            ],
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        $list = [];

        foreach ($this->pdfAttachments as $filename => $bytes) {
            $list[] = Attachment::fromData(fn (): string => $bytes, $filename)
                ->withMime('application/pdf');
        }

        return $list;
    }
}
