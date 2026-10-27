<?php

namespace Tests\Feature;

use App\Enum\MediaType;
use App\Models\Advertisement;
use App\Models\City;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process as SymfonyProcess;
use Tests\TestCase;

/**
 * Envio do modelo 3D: só .glb de verdade, dentro do limite, e a otimização
 * com plano B (o original é guardado se ela falhar ou demorar).
 */
class Model3DUploadTest extends TestCase
{
    use RefreshDatabase;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->city = City::factory()->create();

        $user = User::factory()->create();
        $this->withHeader('Authorization', 'Bearer '.$user->createToken('auth_token', ['auth_token'])->plainTextToken);
    }

    private function send(UploadedFile $model)
    {
        return $this->post('/api/advertisements', [
            'ad_type' => 'sale',
            'title' => 'Casa com tour 3D',
            'city_id' => $this->city->id,
            'price' => 850000,
            'property_type' => 'House',
            'rooms' => 3,
            'bathrooms' => 2,
            'parking' => 1,
            'area' => 120,
            'neighborhood' => 'Centro',
            'model_3d' => $model,
        ], ['Accept' => 'application/json']);
    }

    /** Tamanho do .glb guardado no disco. */
    private function storedSize(): int
    {
        $url = Media::where('media_type', MediaType::MODEL_3D)->sole()->url;

        return Storage::disk('public')->size(substr($url, strlen('/storage/')));
    }

    private function enableOptimization(): void
    {
        config()->set('services.model_3d.optimize', true);
        config()->set('services.model_3d.timeout', 30);
    }

    // --- validação -------------------------------------------------------------

    public function test_a_valid_glb_is_accepted(): void
    {
        $this->send($this->fakeGlb())->assertStatus(201);

        $this->assertSame(200 * 1024, $this->storedSize());
    }

    public function test_a_gltf_file_is_refused(): void
    {
        $this->send(UploadedFile::fake()->createWithContent('casa.gltf', '{"asset":{"version":"2.0"}}'))
            ->assertStatus(422)
            ->assertJsonPath('errors.model_3d.0', 'Envie o modelo em .glb (no Blender: Arquivo > Exportar > glTF 2.0, formato .glb)');
    }

    public function test_a_file_renamed_to_glb_is_refused(): void
    {
        $this->send(UploadedFile::fake()->createWithContent('casa.glb', 'PK isto é um zip renomeado'))
            ->assertStatus(422)
            ->assertJsonPath('errors.model_3d.0', 'Este arquivo não é um .glb válido. Exporte o modelo de novo no programa de modelagem.');

        $this->assertDatabaseCount('advertisements', 0);
    }

    public function test_a_model_above_the_limit_is_refused(): void
    {
        config()->set('services.model_3d.max_mb', 1);

        $this->send($this->fakeGlb('grande.glb', 1500))
            ->assertStatus(422)
            ->assertJsonPath('errors.model_3d.0', 'O modelo 3D passou de 1 MB');
    }

    public function test_the_detail_page_receives_the_model_size(): void
    {
        $this->send($this->fakeGlb())->assertStatus(201);

        $this->getJson('/api/advertisements/'.Advertisement::sole()->id)
            ->assertJsonPath('data.model_3d_size', 200 * 1024);
    }

    // --- otimização ------------------------------------------------------------

    public function test_the_optimized_model_is_stored_when_it_is_smaller(): void
    {
        $this->enableOptimization();
        Process::fake(function (PendingProcess $process) {
            //o glTF Transform grava a saída no 5º argumento
            file_put_contents($process->command[4], 'glTF'.pack('V', 2).pack('V', 1024).str_repeat("\0", 1012));

            return Process::result('ok');
        });

        $this->send($this->fakeGlb())->assertStatus(201);

        $this->assertSame(1024, $this->storedSize());
        Process::assertRan(fn (PendingProcess $process) => in_array('draco', $process->command, true)
            && in_array('webp', $process->command, true));
    }

    public function test_the_original_is_stored_when_the_optimization_times_out(): void
    {
        $this->enableOptimization();
        Log::spy();
        //o mesmo caminho de um timeout real: o Symfony lança, o Laravel converte
        Process::fake(fn () => throw new ProcessTimedOutException(new SymfonyProcess(['node']), ProcessTimedOutException::TYPE_GENERAL));

        $this->send($this->fakeGlb())->assertStatus(201);

        $this->assertSame(200 * 1024, $this->storedSize());
        Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'passou de 30 s'));
    }

    public function test_the_original_is_stored_when_the_optimization_fails(): void
    {
        $this->enableOptimization();
        Log::spy();
        Process::fake(fn () => Process::result(errorOutput: 'Error: invalid glTF', exitCode: 1));

        $this->send($this->fakeGlb())->assertStatus(201);

        $this->assertSame(200 * 1024, $this->storedSize());
        Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'invalid glTF'));
    }

    public function test_the_original_is_stored_when_the_optimization_does_not_shrink_the_file(): void
    {
        $this->enableOptimization();
        Process::fake(function (PendingProcess $process) {
            file_put_contents($process->command[4], str_repeat('x', 300 * 1024));

            return Process::result('ok');
        });

        $this->send($this->fakeGlb())->assertStatus(201);

        $this->assertSame(200 * 1024, $this->storedSize());
    }

    public function test_nothing_runs_when_the_optimization_is_off(): void
    {
        Process::fake();

        $this->send($this->fakeGlb())->assertStatus(201);

        Process::assertNothingRan();
    }
}
