<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Traits\HasRoles;
use App\Traits\HasUuid;
use Laravel\Passport\HasApiTokens;
use App\Notifications\CustomResetPassword;
use App\Support\FormSchema;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable,HasRoles,HasApiTokens,HasUuid;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $guarded = [];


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
            'mobile_otp_expires_at' => 'datetime',
            'is_mobile_verified' => 'boolean',
            'onboarding_completed_at' => 'datetime',
        ];
    }

    // protected static function booted()
    // {
    //     static::addGlobalScope('excludeAdmin', function (Builder $builder) {
    //         $builder->where('name', '!=', 'admin')
    //                 ->where('email', '!=', 'admin@gmail.com');
    //     });
    // }
    public function scopeExcludeAdmin($query)
    {
        return $query->where('email', '!=', 'admin@gmail.com');
    }

    // Define a local scope for active roles
    public function scopeActive(Builder $query)
    {
        return $query->where('status', 'Active');
    }

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function role()
    {
        // return $this->belongsTo(Role::class, 'role_uuid', 'uuid');
        // return $this->hasOne(Role::class, 'uuid', 'role_uuid')->withoutGlobalScope('exclude_super_admin');
        return $this->hasOne(Role::class, 'uuid', 'role_uuid');
    }
    
    public function getFormattedCreatedAtAttribute()
    {
        return $this->created_at->format('d-m-Y');
    }

    //Custom Password Reset Notification
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new CustomResetPassword($token));
    }

    public function fcmTokens()
    {
        return $this->hasMany(UserFcmToken::class,'user_uuid','uuid');
    }

    public function onboardingChapters()
    {
        return $this->hasMany(UserOnboardingChapter::class, 'user_uuid', 'uuid');
    }

    public function consent()
    {
        return $this->hasOne(UserConsent::class, 'user_uuid', 'uuid');
    }

    public function pathway()
    {
        return $this->belongsTo(Pathway::class, 'pathway_uuid', 'uuid');
    }

    /** The chosen pathway; null when none is chosen or it doesn't apply to the client's gender. */
    public function selectedPathway(): ?Pathway
    {
        $pathway = $this->pathway_uuid ? Pathway::where('uuid', $this->pathway_uuid)->first() : null;

        return $pathway?->isAvailableFor($this->gender) ? $pathway : null;
    }

    /** pathway_uuid as the app should see it. The stored choice is kept in case the gender changes back. */
    public function selectedPathwayUuid(): ?string
    {
        return FormSchema::isMale($this->gender) ? $this->selectedPathway()?->uuid : $this->pathway_uuid;
    }

    public function pathwayProtocols()
    {
        return $this->hasMany(UserPathwayProtocol::class, 'user_uuid', 'uuid');
    }

    public function plans()
    {
        return $this->hasMany(UserPlan::class, 'user_uuid', 'uuid');
    }

    public function activePlan()
    {
        return $this->hasOne(UserPlan::class, 'user_uuid', 'uuid')
            ->ofMany(['end_date' => 'max'], fn ($query) => $query->where('status', 'Active')->whereDate('end_date', '>=', now()->toDateString()));
    }

    /**
     * Most recent plan whatever its status (shown when the client has no active plan).
     */
    public function latestPlan()
    {
        return $this->hasOne(UserPlan::class, 'user_uuid', 'uuid')->ofMany(['end_date' => 'max', 'id' => 'max']);
    }

    public function coachNotes()
    {
        return $this->hasMany(CoachNote::class, 'user_uuid', 'uuid');
    }

    public function chatMessages()
    {
        return $this->hasMany(ChatMessage::class, 'user_uuid', 'uuid');
    }

    public function renewalRequests()
    {
        return $this->hasMany(PlanRenewalRequest::class, 'user_uuid', 'uuid');
    }

    public function scopeCustomer(Builder $query)
    {
        return $query->where('user_type', 'customer');
    }
}
