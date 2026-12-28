<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NewsletterSubscription extends Model
{
    protected $fillable = ['email'];

    public static function subscribe(string $email): self
    {
        return self::firstOrCreate(['email' => Str::lower(trim($email))]);
    }

    public function confirmationMessage(): string
    {
        return $this->wasRecentlyCreated
            ? 'Thank you for subscribing to our newsletter!'
            : 'You are already subscribed to our newsletter.';
    }
}
