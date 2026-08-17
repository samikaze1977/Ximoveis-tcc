<?php

namespace App\Http\Controllers;

use App\Models\City;
use Illuminate\Http\Request;

class CitiesController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //lista curta e pública: alimenta o select do formulário de anúncio
        $cities = City::orderBy('name')->get(['id', 'name', 'state', 'acronym']);

        return response()->json(['data' => $cities], 200);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(City $citys)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(City $citys)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, City $citys)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(City $citys)
    {
        //
    }
}
