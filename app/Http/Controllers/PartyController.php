<?php

namespace App\Http\Controllers;

use App\Models\Party;
use Illuminate\Http\Request;

class PartyController extends Controller
{
    // Display all parties
    function createParty() {
        $parties = Party::orderBy('name')->get();
        $defaultSizeRateAdjustments = ['2.5' => 25, '3' => 16, '4' => 12];
        $defaultGaugeRateAdjustments = ['50' => 0, '100' => 0, '150' => 0, '200' => 0];

        return view('party.management', compact(
            'parties',
            'defaultSizeRateAdjustments',
            'defaultGaugeRateAdjustments'
        ));
    }

    // Store a new party
    function storeParty(Request $request) {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:parties,name',
            'contact' => [
                'required',
                'unique:parties',
                'regex:/^(\+?\d{1,3}[- ]?)?\d{10}$/', // Allows optional country code and 10-digit number
            ],
            'city' => 'nullable|string|max:120',
            'freight_paid_by' => 'required|in:us,party',
            'transporter_copy' => 'sometimes|boolean',
            'size_rate_adjustments' => 'nullable|array',
            'size_rate_adjustments.*.key' => 'nullable|string|max:32',
            'size_rate_adjustments.*.amount' => 'nullable|numeric|between:-999999,999999',
            'gauge_rate_adjustments' => 'nullable|array',
            'gauge_rate_adjustments.*.key' => 'nullable|string|max:32',
            'gauge_rate_adjustments.*.amount' => 'nullable|numeric|between:-999999,999999',
        ]);

        $validated['transporter_copy'] = $request->boolean('transporter_copy');
        $validated['size_rate_adjustments'] = $this->normalizeAdjustments($validated['size_rate_adjustments'] ?? []);
        $validated['gauge_rate_adjustments'] = $this->normalizeAdjustments($validated['gauge_rate_adjustments'] ?? []);
        $created = Party::create($validated);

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
            'name' => 'required|string|max:255|unique:parties,name,' . $id,
            'contact' => [
                'required',
                'unique:parties,contact,' . $id, // Exclude current ID for uniqueness check
                'regex:/^(\+?\d{1,3}[- ]?)?\d{10}$/' // Allows optional country code and 10-digit number
            ],
            'city' => 'nullable|string|max:120',
            'freight_paid_by' => 'required|in:us,party',
            'transporter_copy' => 'sometimes|boolean',
            'size_rate_adjustments' => 'nullable|array',
            'size_rate_adjustments.*.key' => 'nullable|string|max:32',
            'size_rate_adjustments.*.amount' => 'nullable|numeric|between:-999999,999999',
            'gauge_rate_adjustments' => 'nullable|array',
            'gauge_rate_adjustments.*.key' => 'nullable|string|max:32',
            'gauge_rate_adjustments.*.amount' => 'nullable|numeric|between:-999999,999999',
        ]);

        $validated['transporter_copy'] = $request->boolean('transporter_copy');
        $validated['size_rate_adjustments'] = $this->normalizeAdjustments($validated['size_rate_adjustments'] ?? []);
        $validated['gauge_rate_adjustments'] = $this->normalizeAdjustments($validated['gauge_rate_adjustments'] ?? []);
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

    private function normalizeAdjustments(array $rows): array
    {
        $adjustments = [];

        foreach ($rows as $row) {
            $key = trim((string) ($row['key'] ?? ''));
            $amount = $row['amount'] ?? null;

            if ($key !== '' && $amount !== null && $amount !== '') {
                $adjustments[$key] = (float) $amount;
            }
        }

        return $adjustments;
    }
}
