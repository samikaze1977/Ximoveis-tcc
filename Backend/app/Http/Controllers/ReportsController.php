<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportsStoreRequest;
use App\Http\Requests\ReportsUpdateRequest;
use App\Models\Report;
use Illuminate\Routing\Controller;

class ReportsController extends Controller
{
    public function index()
    {
        return response()->json(Report::paginate(20), 200);
    }

    public function store(ReportsStoreRequest $request)
    {
        $report = Report::create($request->validated());

        return response()->json($report, 201);
    }

    public function show(string $id)
    {
        return response()->json(Report::findOrFail($id), 200);
    }

    public function update(ReportsUpdateRequest $request, string $id)
    {
        $report = Report::findOrFail($id);
        $report->update($request->validated());

        return response()->json($report, 200);
    }

    public function destroy(string $id)
    {
        $report = Report::findOrFail($id);
        $report->delete();

        return response()->json(['message' => 'Relato deletado com sucesso'], 200);
    }
}
