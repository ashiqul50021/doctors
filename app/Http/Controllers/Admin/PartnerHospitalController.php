<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PartnerHospital;
use Illuminate\Http\Request;

/** Admin: hospitals that give a discount to Health Card holders. */
class PartnerHospitalController extends Controller
{
    public function __construct()
    {
        \App\Support\HealthCardSchema::ensure();
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_details' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function index()
    {
        $hospitals = PartnerHospital::orderBy('name')->get();

        return view('admin.partner-hospitals.index', compact('hospitals'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = $request->boolean('is_active', true);
        PartnerHospital::create($data);

        return redirect()->route('admin.partner-hospitals.index')->with('success', 'Partner hospital যোগ হয়েছে।');
    }

    public function edit(PartnerHospital $partner_hospital)
    {
        return view('admin.partner-hospitals.edit', ['hospital' => $partner_hospital]);
    }

    public function update(Request $request, PartnerHospital $partner_hospital)
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = $request->boolean('is_active');
        $partner_hospital->update($data);

        return redirect()->route('admin.partner-hospitals.index')->with('success', 'Partner hospital আপডেট হয়েছে।');
    }

    public function destroy(PartnerHospital $partner_hospital)
    {
        $partner_hospital->delete();

        return redirect()->route('admin.partner-hospitals.index')->with('success', 'Partner hospital মুছে ফেলা হয়েছে।');
    }
}
