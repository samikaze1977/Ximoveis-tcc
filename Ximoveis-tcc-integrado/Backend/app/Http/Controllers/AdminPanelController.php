<?php

namespace App\Http\Controllers;

use App\Enum\AdvertisementStatus;
use App\Enum\ReportStatus;
use App\Models\Admin;
use App\Models\Advertisement;
use App\Models\Report;
use App\Models\User;
use App\Services\AdminService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Painel administrativo: resumo, fila de denúncias (RF022), moderação de
 * anúncios e gestão de administradores.
 *
 * As rotas CRUD genéricas (reports, admins) seguem existindo; estas devolvem
 * o que a tela precisa numa consulta só — a denúncia com o anúncio e quem
 * denunciou, o anúncio em qualquer situação com o dono — sem expor o modelo
 * cru (CPF, endereço exato, senha).
 */
class AdminPanelController extends Controller
{
    /** Denúncias que ainda pedem ação da moderação. */
    private const OPEN_REPORT_STATUSES = [ReportStatus::Pending, ReportStatus::Analysis];

    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'ability:admin_token']);
    }

    public function overview()
    {
        $reports = Report::query()->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')->pluck('total', 'status');
        $advertisements = Advertisement::query()->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')->pluck('total', 'status');

        return response()->json([
            'reports' => self::countsFor(ReportStatus::cases(), $reports),
            'open_reports' => collect(self::OPEN_REPORT_STATUSES)->sum(fn ($status) => $reports[$status->value] ?? 0),
            'advertisements' => self::countsFor(AdvertisementStatus::cases(), $advertisements),
            'users' => User::count(),
            'admins' => Admin::count(),
        ]);
    }

    public function reports(Request $request)
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(array_merge(['open'], array_column(ReportStatus::cases(), 'value')))],
        ]);
        $status = $data['status'] ?? 'open';

        $reports = Report::query()
            ->with(['advertisement:id,title,status,type,created_by', 'advertisement.creator:id,name', 'user:id,name,email'])
            ->when($status === 'open', fn ($query) => $query->whereIn('status', self::OPEN_REPORT_STATUSES))
            ->when($status !== 'open', fn ($query) => $query->where('status', $status))
            //a fila é atendida por ordem de chegada
            ->oldest('id')
            ->paginate(20);

        return response()->json($reports->through(fn (Report $report) => [
            'id' => $report->id,
            'reason' => $report->reason,
            'details' => $report->details,
            'status' => $report->status->value,
            'created_at' => $report->created_at,
            'reporter' => $report->user?->only(['id', 'name', 'email']),
            'advertisement' => $report->advertisement ? [
                'id' => $report->advertisement->id,
                'title' => $report->advertisement->title,
                'status' => $report->advertisement->status->value,
                'type' => $report->advertisement->type->value,
                'owner' => $report->advertisement->creator?->only(['id', 'name']),
            ] : null,
        ]));
    }

    /**
     * Decide a denúncia e, se for o caso, tira o anúncio do ar na mesma
     * operação: marcar como procedente e esquecer o anúncio publicado deixaria
     * o problema no ar.
     */
    public function updateReport(Request $request, Report $report)
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ReportStatus::class)],
            'advertisement_status' => ['nullable', Rule::enum(AdvertisementStatus::class)],
        ]);

        DB::transaction(function () use ($data, $report) {
            $report->status = ReportStatus::from($data['status']);
            $report->save();

            if (isset($data['advertisement_status']) && $report->advertisement) {
                $report->advertisement->status = AdvertisementStatus::from($data['advertisement_status']);
                $report->advertisement->save();
            }
        });

        return response()->json(['message' => 'Denúncia atualizada.']);
    }

    public function advertisements(Request $request)
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::enum(AdvertisementStatus::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $advertisements = Advertisement::query()
            ->with(['creator:id,name,email', 'city:id,name,acronym'])
            ->withCount(['reports as open_reports_count' => fn ($query) => $query->whereIn('status', self::OPEN_REPORT_STATUSES)])
            ->when($data['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($data['search'] ?? null, fn ($query, $search) => $query->where('title', 'like', '%'.$search.'%'))
            ->latest('id')
            ->paginate(20);

        return response()->json($advertisements->through(fn (Advertisement $advertisement) => [
            'id' => $advertisement->id,
            'title' => $advertisement->title,
            'type' => $advertisement->type->value,
            'status' => $advertisement->status->value,
            'location' => $advertisement->city ? $advertisement->city->name.', '.$advertisement->city->acronym : null,
            'owner' => $advertisement->creator?->only(['id', 'name', 'email']),
            'open_reports_count' => $advertisement->open_reports_count,
            'created_at' => $advertisement->created_at,
        ]));
    }

    public function updateAdvertisementStatus(Request $request, Advertisement $advertisement)
    {
        $data = $request->validate(['status' => ['required', Rule::enum(AdvertisementStatus::class)]]);

        $advertisement->status = AdvertisementStatus::from($data['status']);
        $advertisement->save();

        return response()->json(['message' => 'Situação do anúncio atualizada.']);
    }

    public function users(Request $request)
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        $users = User::query()
            ->withExists('admin')
            ->withCount('advertisements')
            ->when($data['search'] ?? null, fn ($query, $search) => $query->where(
                fn ($inner) => $inner->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')
            ))
            ->orderBy('name')
            ->paginate(20);

        return response()->json($users->through(fn (User $user) => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_admin' => $user->is_admin,
            'advertisements_count' => $user->advertisements_count,
            'created_at' => $user->created_at,
        ]));
    }

    /** O novo admin passa a ter o acesso no próximo login: o token atual é de usuário comum. */
    public function grantAdmin(User $user)
    {
        if ($user->admin()->exists()) {
            return response()->json(['message' => 'Este usuário já é administrador.'], 409);
        }

        AdminService::prepareAdmin($user->id)->save();

        return response()->json(['message' => 'Acesso de administrador concedido. Vale a partir do próximo login.'], 201);
    }

    /**
     * Quem é admin é decidido pelo nome do token emitido no login: apagar só o
     * registro em `admins` deixaria o acesso vivo até a pessoa sair da conta.
     */
    public function revokeAdmin(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Você não pode remover o seu próprio acesso de administrador.'], 422);
        }

        if (! $user->admin()->exists()) {
            return response()->json(['message' => 'Este usuário não é administrador.'], 404);
        }

        DB::transaction(function () use ($user) {
            $user->admin()->delete();
            $user->tokens()->where('name', 'admin_token')->delete();
        });

        return response()->json(['message' => 'Acesso de administrador removido.']);
    }

    private static function countsFor(array $cases, $totals): array
    {
        return collect($cases)->mapWithKeys(fn ($case) => [$case->value => (int) ($totals[$case->value] ?? 0)])->all();
    }
}
