<?php

namespace App\Services;

use App\Http\Requests\AdvertisementStoreRequest;
use App\Models\Advertisement;
use App\Models\Contact;
use App\Models\Media;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AdvertisementService
{
    public static function prepareAdvertisement(AdvertisementStoreRequest $request)
    {
        $advertisementData = array_diff_key($request->validated(), array_flip(['contacts']));

        $advertisement = new Advertisement($advertisementData);
        $advertisement->created_by = auth()->user()->id;

        return $advertisement;
    }

    public static function createContactsForAdvertisement(int $advertisementId, array $contacts): void
    {
        foreach (array_values(array_slice($contacts, 0, 3)) as $index => $contact) {
            Contact::create([
                'advertisement_id' => $advertisementId,
                'contact_type' => $contact['contact_type'],
                'contact_name' => $contact['contact_name'],
                'contact_value' => $contact['contact_value'],
                'order' => $contact['order'] ?? ($index + 1),
            ]);
        }
    }

    public static function createMediasForAdvertisement(int $advertisementId, array $medias): void
    {
        foreach (array_values($medias) as $index => $media) {
            $uploadedFile = null;
            $mediaType = null;
            $url = null;

            if ($media instanceof UploadedFile) {
                $uploadedFile = $media;
                $mediaType = self::resolveMediaTypeFromUploadedFile($uploadedFile);
                $url = self::storeUploadedMedia($advertisementId, $uploadedFile);
            } elseif (is_array($media)) {
                if (isset($media['file']) && $media['file'] instanceof UploadedFile) {
                    $uploadedFile = $media['file'];
                    $mediaType = $media['media_type'] ?? self::resolveMediaTypeFromUploadedFile($uploadedFile);
                    $url = self::storeUploadedMedia($advertisementId, $uploadedFile);
                } elseif (!empty($media['url'])) {
                    $mediaType = $media['media_type'] ?? 'Image';
                    $url = $media['url'];
                }
            }

            if ($url === null) {
                continue;
            }

            $order = is_array($media) ? ($media['order'] ?? ($index + 1)) : ($index + 1);

            Media::create([
                'advertisement_id' => $advertisementId,
                'media_type' => $mediaType,
                'url' => $url,
                'order' => $order,
            ]);
        }
    }

    private static function resolveMediaTypeFromUploadedFile(UploadedFile $file): string
    {
        $mimeType = strtolower($file->getMimeType() ?? '');

        if (str_starts_with($mimeType, 'image/')) {
            return 'Image';
        }

        if (str_starts_with($mimeType, 'video/')) {
            return 'Video';
        }

        throw ValidationException::withMessages([
            'medias' => ['Formato de arquivo incompatível. Envie apenas imagens ou vídeos válidos.'],
        ]);
    }

    private static function storeUploadedMedia(int $advertisementId, UploadedFile $file): string
    {
        $mimeType = strtolower($file->getMimeType() ?? '');

        if (str_starts_with($mimeType, 'image/')) {
            $maxSize = 10 * 1024 * 1024;
        } elseif (str_starts_with($mimeType, 'video/')) {
            $maxSize = 100 * 1024 * 1024;
        } else {
            throw ValidationException::withMessages([
                'medias' => ['Formato de arquivo incompatível. Envie apenas imagens ou vídeos válidos.'],
            ]);
        }

        if ($file->getSize() > $maxSize) {
            throw ValidationException::withMessages([
                'medias' => ['A mídia enviada excede o tamanho permitido. Imagens até 10 MB e vídeos até 100 MB.'],
            ]);
        }

        $extension = $file->getClientOriginalExtension() ?: pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION);
        $directory = 'advertisements/' . $advertisementId;
        $filename = Str::uuid() . '.' . $extension;
        $path = $file->storeAs($directory, $filename, 'public');

        return self::normalizeStorageUrl(Storage::disk('public')->url($path));
    }

    public static function normalizeStorageUrl(string $url): string
    {
        $normalized = trim($url);
        $baseUrl = rtrim((string) config('app.url'), '/');

        if ($baseUrl !== '' && str_starts_with($normalized, $baseUrl . '/storage/')) {
            return str_replace($baseUrl, '', $normalized);
        }

        if (str_starts_with($normalized, '/storage/')) {
            return $normalized;
        }

        return '';
    }

    public static function generateDescription(array $advertisementData): string
    {
        $apiKey = config('services.google_gemini.key');

        if (empty($apiKey)) {
            throw new RuntimeException('A integração com o Gemini não está configurada. Defina GOOGLE_GEMINI_API_KEY no arquivo .env.');
        }

        $prompt = self::buildDescriptionPrompt($advertisementData);
        AiSafetyService::validatePrompt($prompt);

        try {
            $response = Http::timeout(config('services.google_gemini.timeout', 30))
                ->retry(3, 1000)
                ->acceptJson()
                ->post(self::endpoint($apiKey), [
                    'contents' => [[
                        'role' => 'user',
                        'parts' => [['text' => $prompt]],
                    ]],
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'responseMimeType' => 'text/plain',
                    ],
                ])
                ->throw();
        } catch (RequestException $exception) {
            throw new RuntimeException('Não foi possível gerar a descrição do anúncio com o Gemini.', 0, $exception);
        }

        $content = $response->json('candidates.0.content.parts.0.text');
        $description = AiSafetyService::validateGeneratedText((string) $content);

        if ($description === '') {
            throw new RuntimeException('O Gemini não retornou uma descrição válida para o anúncio.');
        }

        return trim($description);
    }

    private static function buildDescriptionPrompt(array $advertisementData): string
    {
        $normalized = [
            'title' => self::normalizeValue($advertisementData['title'] ?? null),
            'type' => self::normalizeValue($advertisementData['type'] ?? null),
            'status' => self::normalizeValue($advertisementData['status'] ?? null),
            'city' => self::normalizeValue($advertisementData['city'] ?? $advertisementData['city_id'] ?? null),
            'business_type' => self::normalizeValue($advertisementData['business_type'] ?? null),
            'property_type' => self::normalizeValue($advertisementData['property_type'] ?? null),
            'category' => self::normalizeValue($advertisementData['category'] ?? null),
            'price' => self::normalizeValue($advertisementData['price'] ?? null),
            'area' => self::normalizeValue($advertisementData['area'] ?? null),
            'rooms' => self::normalizeValue($advertisementData['rooms'] ?? null),
            'bathrooms' => self::normalizeValue($advertisementData['bathrooms'] ?? null),
            'parking' => self::normalizeValue($advertisementData['parking'] ?? null),
            'neighborhood' => self::normalizeValue($advertisementData['neighborhood'] ?? null),
            'address' => self::normalizeValue($advertisementData['address'] ?? null),
            'amenities' => self::normalizeList($advertisementData['amenities'] ?? $advertisementData['features'] ?? null),
            'highlights' => self::normalizeValue($advertisementData['highlights'] ?? null),
            'price_type' => self::normalizeValue($advertisementData['price_type'] ?? null),
            'price_type_custom' => self::normalizeValue($advertisementData['price_type_custom'] ?? null),
        ];

        $json = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return "Você é um redator de anúncios de marketplace. Crie uma descrição em português, honesta, persuasiva e baseada apenas nas informações abaixo. Não invente dados, não use informação que não esteja presente no JSON e não adicione requisitos que não foram informados. Escreva em 1 ou 2 parágrafos curtos, com tom natural e comercial. Responda somente com o texto final da descrição, sem markdown, sem listas e sem comentários.

Dados do anúncio: {$json}";
    }

    private static function normalizeValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return self::normalizeList($value);
        }

        if ($value instanceof \BackedEnum) {
            return $value->value;
        }

        if (is_bool($value)) {
            return $value ? 'sim' : 'não';
        }

        if (is_numeric($value)) {
            return (string) $value;
        }

        if (is_string($value)) {
            return trim($value) === '' ? null : trim($value);
        }

        return $value;
    }

    private static function normalizeList(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map(static fn ($item) => self::normalizeValue($item), $value), static fn ($item) => $item !== null && $item !== ''));
        }

        if (is_string($value)) {
            $value = trim($value);
            return $value === '' ? [] : [$value];
        }

        return [];
    }

    private static function endpoint(string $apiKey): string
    {
        $model = config('services.google_gemini.model', 'gemini-flash-latest');

        return "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
    }
}