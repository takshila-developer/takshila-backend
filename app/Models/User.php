<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\CustomVerifyEmailNotification;
use App\Notifications\CustomResetPasswordNotification;
use Laravel\Sanctum\HasApiTokens;
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'google_id',
        'avatar',
        'facebook_id',
        'email_verified_at',
        'active',
        'dob',
        'phone',
        'school',
        'banner',
        'bio',
        'intro_video',
        'social_links',
        'is_onboarded',
        'onboarding_completed_at',
        'last_feed_position',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'dob' => 'date',
            'social_links' => 'array',
        ];
    }

    /**
     * Send the email verification notification.
     *
     * @return void
     */
    public function sendEmailVerificationNotification()
    {
        $this->notify(new CustomVerifyEmailNotification);
    }

    /**
     * Send the password reset notification.
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new CustomResetPasswordNotification($token));
    }

    /**
     * Get the customer info for the user.
     */
    public function customerInfos()
    {
        return $this->hasMany(\App\Models\CustomerInfo::class);
    }

    /**
     * Get the default customer info for the user.
     */
    public function defaultCustomerInfo()
    {
        return $this->hasOne(\App\Models\CustomerInfo::class)->where('is_default', true);
    }

    /**
     * Get the orders for the user.
     */
    public function orders()
    {
        return $this->hasMany(\App\Models\Order::class);
    }

    /**
     * Get the products created by the user.
     */
    public function products()
    {
        return $this->hasMany(\App\Models\Product::class);
    }

    /**
     * Get the reviews (ratings) written by the user.
     */
    public function reviews()
    {
        return $this->hasMany(\App\Models\ProductEngagement::class)->where('type', 'rating');
    }

    /**
     * Get the likes given by the user.
     */
    public function likes()
    {
        return $this->hasMany(\App\Models\ProductEngagement::class)->where('type', 'like');
    }

    /**
     * Get all engagements (likes, comments, ratings) by the user.
     */
    public function engagements()
    {
        return $this->hasMany(\App\Models\ProductEngagement::class);
    }

    /**
     * Get comments written by the user.
     */
    public function comments()
    {
        return $this->hasMany(\App\Models\ProductEngagement::class)->where('type', 'comment');
    }

    /**
     * Generate a unique username from a name
     * 
     * @param string $name
     * @return string
     */
    public static function generateUsername($name)
    {
        // Create base username from name (slug format)
        $baseUsername = \Illuminate\Support\Str::slug($name);

        // If name is empty or slug is empty, use 'user' as base
        if (empty($baseUsername)) {
            $baseUsername = 'user';
        }

        // Check if username exists, if so, append random string
        $username = $baseUsername;
        $counter = 0;

        while (self::where('username', $username)->exists()) {
            $counter++;
            // Try with random string first
            if ($counter === 1) {
                $username = $baseUsername . '_' . \Illuminate\Support\Str::random(5);
            } else {
                // If still exists, try with counter
                $username = $baseUsername . '_' . $counter;
            }

            // Safety check to prevent infinite loop
            if ($counter > 100) {
                $username = $baseUsername . '_' . time() . '_' . \Illuminate\Support\Str::random(5);
                break;
            }
        }

        return $username;
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'user_tags')
            ->withPivot(['weight', 'last_interaction_at'])
            ->withTimestamps();
    }

    /**
     * Get the onboarding selections for the user.
     */
    public function onboardingSelections()
    {
        return $this->hasMany(OnboardingSelection::class);
    }
}
