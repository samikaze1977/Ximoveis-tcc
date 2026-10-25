<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactsStoreRequest;
use App\Http\Requests\ContactsUpdateRequest;
use App\Models\Contact;
use Illuminate\Routing\Controller;

class ContactsController extends Controller
{
    public function index()
    {
        return response()->json(Contact::paginate(20), 200);
    }

    public function store(ContactsStoreRequest $request)
    {
        $contact = Contact::create($request->validated());

        return response()->json($contact, 201);
    }

    public function show(string $id)
    {
        return response()->json(Contact::findOrFail($id), 200);
    }

    public function update(ContactsUpdateRequest $request, string $id)
    {
        $contact = Contact::findOrFail($id);
        $contact->update($request->validated());

        return response()->json($contact, 200);
    }

    public function destroy(string $id)
    {
        $contact = Contact::findOrFail($id);
        $contact->delete();

        return response()->json(['message' => 'Contato deletado com sucesso'], 200);
    }
}
