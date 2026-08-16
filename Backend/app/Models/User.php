<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enum\DocumenStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable //implements \Illuminate\Contracts\Auth\MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone_number',
        'cpf',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        //coluna auxiliar de withExists('admin'): serve ao acessador, não ao cliente
        'admin_exists',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'is_admin',
    ];

    /**
     * O privilégio mora na tabela `admins`, então não existe coluna booleana a
     * manter em sincronia: is_admin é derivado dela a cada serialização.
     */
    public function admin(): HasOne
    {
        return $this->hasOne(Admin::class);
    }

    public function getIsAdminAttribute(): bool
    {
        //quem lista vários usuários resolve tudo numa consulta só com
        //withExists('admin'); sem isso, um modelo solto ainda responde certo
        if (array_key_exists('admin_exists', $this->attributes)) {
            return (bool) $this->attributes['admin_exists'];
        }

        return $this->admin()->exists();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'int',
            'name' => 'string',
            'email' => 'string',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'phone_number' => 'string',
            'cpf' => 'string',
            'document_status' => DocumenStatus::class,
            'document_verified_on' => 'datetime',
        ];
    }
}
