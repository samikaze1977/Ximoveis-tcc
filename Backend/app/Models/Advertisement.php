<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Advertisement extends Model
{
    use HasFactory;

    /** Quantas palavras da caixa de busca são consideradas; veja scopeSearch(). */
    private const SEARCH_MAX_WORDS = 6;

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
        'status',
        'type'
    ];

    protected $casts = [
        'id' => 'integer',
        'created_by' => 'integer',
        'city_id' => 'integer',
        'title' => 'string',
        'description' => 'string',
        'status' => \App\Enum\AdvertisementStatus::class,
        'type' => \App\Enum\AdvertisementType::class,
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * O anúncio guarda o que é comum (título, descrição, cidade, status) e
     * delega o resto: um anúncio de imóvel tem property, um de serviço tem
     * service. O enum `type` diz qual dos dois esperar.
     */
    public function property(): HasOne
    {
        return $this->hasOne(Property::class);
    }

    public function service(): HasOne
    {
        return $this->hasOne(Service::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function medias(): HasMany
    {
        return $this->hasMany(Media::class)->orderBy('order');
    }

    /**
     * Serve à contagem condicional (`withExists`) que diz ao card se o anúncio
     * já está salvo por quem está pedindo a página.
     */
    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * Marca cada anúncio com `is_favorited` para o usuário informado, numa
     * consulta só — a alternativa seria uma consulta por card da vitrine.
     *
     * Visitante entra aqui como null e a coluna simplesmente não é adicionada:
     * quem não tem conta não tem favorito, e o recurso responde falso.
     */
    /**
     * Busca por texto da vitrine: "cidade, bairro ou endereço", mais o título e
     * a descrição do anúncio e a categoria do serviço.
     *
     * Cada palavra precisa aparecer em algum desses campos — todas as palavras,
     * não necessariamente no mesmo campo. Procurar a frase inteira num campo só
     * faria "casa pinheiros" não encontrar nada, porque "casa" está no título e
     * "Pinheiros" no bairro.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        //'%' e '_' são curingas do LIKE, e o SQLite não aceita ESCAPE pelo
        //builder: digitados na caixa de busca, '%' devolveria a vitrine inteira.
        //Numa busca por endereço nenhum dos dois tem uso legítimo
        $words = preg_split('/\s+/', trim(str_replace(['%', '_'], '', (string) $term)), -1, PREG_SPLIT_NO_EMPTY);

        if ($words === false || $words === []) {
            return $query;
        }

        //teto de palavras: cada uma custa cinco subconsultas, e uma frase longa
        //colada na caixa não pode virar uma consulta sem fim
        foreach (array_slice($words, 0, self::SEARCH_MAX_WORDS) as $word) {
            $like = '%'.$word.'%';

            $query->where(function (Builder $group) use ($like) {
                $group->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('city', fn ($city) => $city
                        ->where('name', 'like', $like)
                        ->orWhere('acronym', 'like', $like))
                    ->orWhereHas('property', fn ($property) => $property
                        ->where('neighborhood', 'like', $like)
                        ->orWhere('address', 'like', $like))
                    ->orWhereHas('service', fn ($service) => $service->where('category', 'like', $like));
            });
        }

        return $query;
    }

    /**
     * Faixa de preço. O valor mora em duas tabelas — properties e services —
     * e o filtro precisa alcançar a que o anúncio usa, senão filtrar preço na
     * aba de serviços não devolveria nada.
     */
    public function scopePriceBetween(Builder $query, ?float $min, ?float $max): Builder
    {
        if ($min === null && $max === null) {
            return $query;
        }

        $between = function ($detail) use ($min, $max) {
            if ($min !== null) {
                $detail->where('price', '>=', $min);
            }

            if ($max !== null) {
                $detail->where('price', '<=', $max);
            }
        };

        return $query->where(fn (Builder $group) => $group
            ->whereHas('property', $between)
            ->orWhereHas('service', $between));
    }

    public function scopeWithIsFavoritedBy(Builder $query, ?User $user): Builder
    {
        if ($user === null) {
            return $query;
        }

        return $query->withExists([
            'favorites as is_favorited' => fn ($favorites) => $favorites->where('user_id', $user->id),
        ]);
    }
}
