<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $emailType;
    public $customerInfo;

    /**
     * Create a new message instance.
     */
    public function __construct($order, $emailType = 'design', $customerInfo = null)
    {
        $this->order = $order;
        $this->emailType = $emailType; // 'design', 'confirmation', 'status_update'
        $this->customerInfo = $customerInfo;

        // Ensure address data is properly decoded
        if ($this->order) {
            $this->order->shipping_address = is_string($this->order->shipping_address)
                ? json_decode($this->order->shipping_address, true)
                : $this->order->shipping_address;

            $this->order->billing_address = is_string($this->order->billing_address)
                ? json_decode($this->order->billing_address, true)
                : $this->order->billing_address;
        }
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = 'Order Mail';

        switch ($this->emailType) {
            case 'confirmation':
                $subject = 'Order Confirmation - Takshila Jewelry';
                break;
            case 'status_update':
                $subject = 'Order Status Update - Takshila Jewelry';
                break;
            case 'design':
            default:
                $subject = 'Your Ring Design Details - Takshila Jewelry';
                break;
        }

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $view = 'emails.order';

        switch ($this->emailType) {
            case 'confirmation':
                $view = 'emails.order-confirmation';
                break;
            case 'status_update':
                $view = 'emails.order-status';
                break;
        }

        return new Content(
            view: $view,
            with: [
                'order' => $this->order,
                'emailType' => $this->emailType,
                'customerInfo' => $this->customerInfo,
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
