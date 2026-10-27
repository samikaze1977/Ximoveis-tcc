<?php

namespace App\Http\Controllers;

use App\Enum\AdvertisementStatus;
use App\Enum\ReportStatus;
use App\Models\Advertisement;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

/**
 * Denúncias de anúncio.
 *
 * Só a criação existe: a moderação — listar, analisar, encerrar — ainda não
 * tem tela. O que esta rota garante é que a denúncia seja gravada de verdade;
 * antes a tela exibia "Denúncia Realizada!" sem enviar nada.
 *
 * Quem denuncia sai do token, nunca do corpo: aceitar um user_id enviado pelo
 * cliente permitiria denunciar em nome de outra conta.
 */
class ReportsController extends Controller
{
    public function index()
    {
        return response()->json(Report::latest('id')->paginate(20));
    }

    public function show(string $id)
    {
        return response()->json(Report::findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate(['status' => ['required', Rule::enum(ReportStatus::class)]]);
        $report = Report::findOrFail($id);
        $report->status = ReportStatus::from($data['status']);
        $report->save();
        return response()->json($report);
    }

    public function destroy(string $id)
    {
        Report::findOrFail($id)->delete();
        return response()->json(['message' => 'Denúncia removida.']);
    }
    /** Os mesmos códigos que o formulário oferece; os rótulos são do cliente. */
    public const REASONS = ['fake', 'duplicated', 'inappropriate', 'scam', 'wrong-info', 'spam', 'other'];

    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'ability:auth_token,admin_token']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            //só anúncio no ar: fora dele ninguém além do dono o enxerga
            'advertisement_id' => [
                'required',
                'integer',
                Rule::exists('advertisements', 'id')->where('status', AdvertisementStatus::ACTIVE->value),
            ],
            'reason' => ['required', Rule::in(self::REASONS)],
            'details' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'advertisement_id.required' => 'Informe o anúncio denunciado.',
            'advertisement_id.exists' => 'Este anúncio não está mais disponível.',
            'reason.required' => 'Selecione o motivo da denúncia.',
            'reason.in' => 'Selecione um dos motivos da lista.',
            'details.required' => 'Descreva o problema encontrado.',
            'details.min' => 'Conte um pouco mais: pelo menos 10 caracteres.',
            'details.max' => 'A descrição não pode passar de 1000 caracteres.',
        ]);

        $userId = $request->user()->id;
        $advertisement = Advertisement::findOrFail($validated['advertisement_id']);

        //denunciar o próprio anúncio não leva a nada: quem quer tirá-lo do ar
        //tem o botão de pausar em "Meus anúncios"
        if ($advertisement->created_by === $userId) {
            return response()->json([
                'message' => 'Você não pode denunciar o próprio anúncio.',
                'errors' => ['advertisement_id' => ['Você não pode denunciar o próprio anúncio.']],
            ], 422);
        }

        //uma denúncia aberta por pessoa e anúncio: repetir o envio não acelera
        //a análise, só duplica a fila de quem modera
        $alreadyOpen = Report::where('user_id', $userId)
            ->where('advertisement_id', $advertisement->id)
            ->whereIn('status', [ReportStatus::Pending, ReportStatus::Analysis])
            ->exists();

        if ($alreadyOpen) {
            return response()->json([
                'message' => 'Você já denunciou este anúncio, e a denúncia está em análise.',
                'error' => 'report_already_open',
            ], 409);
        }

        $report = new Report($validated + ['user_id' => $userId]);
        $report->status = ReportStatus::Pending;
        $report->save();

        return response()->json([
            'message' => 'Denúncia recebida. Nossa equipe vai analisar o anúncio.',
            'report_id' => $report->id,
        ], 201);
    }
}
