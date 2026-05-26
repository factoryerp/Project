<?php

namespace App\Http\Controllers;

use App\Models\Party;
use Illuminate\Http\Request;

class PartyController extends Controller
{
    // Display all parties
    function createParty() {
        $parties = Party::all();
        return view('party.management')->with('parties', $parties);
    }

    // Store a new party
    function storeParty(Request $request) {
        $validated = $request->validate([
            'name' => 'required|unique:parties',
            'contact' => [
                'required',
                'unique:parties',
                'regex:/^(\+?\d{1,3}[- ]?)?\d{10}$/', // Allows optional country code and 10-digit number
            ],
        ]);

        $party = new Party();
        $created = $party->create($validated);

        if ($created) {
            return to_route('create.party')->with('message', 'New Party Added Successfully.');
        } else {
            return to_route('create.party')->with('message', 'Something Went Wrong. Failed! Try Again.');
        }
    }

    // Fetch the party record for editing
    function editParty($id) {
        $party = Party::findOrFail($id);
        return view('party.edit')->with('party', $party);
    }

    // Update the existing party
    function updateParty(Request $request, $id) {
        $validated = $request->validate([
            'name' => 'required|unique:parties,name,' . $id,
            'contact' => [
                'required',
                'unique:parties,contact,' . $id, // Exclude current ID for uniqueness check
                'regex:/^(\+?\d{1,3}[- ]?)?\d{10}$/' // Allows optional country code and 10-digit number
            ],
        ]);

        $party = Party::findOrFail($id);
        $updated = $party->update($validated);

        if ($updated) {
            return to_route('create.party')->with('message', 'Party Updated Successfully.');
        } else {
            return to_route('edit.party', $id)->with('message', 'Failed to Update. Try Again.');
        }
    }

    // Optional: Delete a party
    function deleteParty($id) {
        $party = Party::findOrFail($id);

        if ($party->delete()) {
            return to_route('create.party')->with('message', 'Party Deleted Successfully.');
        } else {
            return to_route('create.party')->with('message', 'Failed to Delete. Try Again.');
        }
    }
}
