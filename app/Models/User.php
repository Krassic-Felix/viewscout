<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Agent|null $agent
 */
#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
            'role' => UserRole::class,
        ];
    }
    
    
    /**
     * Eloquent relationships
     */
    public function agent(): HasOne
    {
        return $this->hasOne(Agent::class);
    }

    
    /**
     * Check user role
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::ADMIN;
    }

    public function isAgent(): bool
    {
        return $this->role === UserRole::AGENT;
    }

    public function isClient(): bool
    {
        return $this->role === UserRole::CLIENT;
    }


    /**
     * Check if current user is an agent and is active
     * 
     * step1: Check if user is not an agent by calling isAgent()
     * 
     * step2: Create an agent variable and assign it the agent() method, 
     * this means it now holds all the properties and database columnsavailable on the agents model
     * 
     * step3: check if the status of agent is active or not
     * 
     * step4: Return the subscription status of the agent
     */
    public function hasActiveAgentProfile(): bool
    {
        /**
         * Check is user is not an agent break execution
         */
        if(! $this->isAgent()){
            return false;
        }

        /**
         * In case the user is an agent, assign the agent method to $agent variable to gain access to attributes, methods and properties on the user model
         */
        $agent = $this->agent;

        /**
         * Check is the agent is active or not
         */
        if(! $agent || ! $agent->is_active){
            return false;
        }

        return $agent->subscription_expires_at === null || $agent->subscription_expires_at->isFuture();
    }
}
