<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use App\Http\Requests\AdminUpdateRequest;
use App\Services\AdminService;

class AdminsController extends Controller
{

    public function __construct(){
        $this->middleware(['auth:sanctum', 'ability:admin_token']);
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
<<<<<<< HEAD
        $admins = Admin::all()->paginate(20);
        return response()->json($admins);
=======
        $admins = Admin::paginate(20);
        return response()->json($admins, 200);
>>>>>>> 86fae65189e41607a8c8d6cdd55eb2e887da6812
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
        AdminService::prepareAdmin($request->user_id)->save();

        return response()->json([
            'message' => 'Admin criado com sucesso'
        ], 200);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $admin = Admin::findorfail($id);
        return response()->json($admin, 200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Admin $admins)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AdminUpdateRequest $request, string $id)
    {
        $admin = Admin::findorfail($id);
        $admin->user_id = $request->user_id;
        $admin->granted_by = auth()->user()->id;
        $admin->save();
        return response()->json([
<<<<<<< HEAD
            'message' => 'Admin atualizado com sucesso'
=======
            'message' => 'Admin atualizado com sucesso', 200
>>>>>>> 86fae65189e41607a8c8d6cdd55eb2e887da6812
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $admin = Admin::findorfail($id);
        $admin->delete();
        return response()->json(['message' => 'Admin deletado com sucesso'], 200);
    }
}
