<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    public const TOPICS = [
        'Orders & delivery',
        'Custom designs',
        'Sizing & care',
        'Returns & resizing',
        'Payments & pricing',
        'Designers & makers',
        'Something else',
    ];

    public const MESSAGE_MAX = 2000;

    protected $fillable = [
        'name',
        'email',
        'topic',
        'order_number',
        'subject',
        'message',
        'page_url',
    ];

    public function forApi(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'topic' => $this->topic,
            'order_number' => $this->order_number,
            'subject' => $this->subject,
            'message' => $this->message,
            'page_url' => $this->page_url,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
