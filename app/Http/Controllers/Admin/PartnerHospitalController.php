<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PartnerHospital;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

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
            'district' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', 'string', 'max:100'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_details' => ['nullable', 'string', 'max:1000'],
            'commission_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /** The reception login of this hospital (role "hospital"). Password is only changed when typed. */
    private function validateLogin(Request $request, ?PartnerHospital $hospital = null): void
    {
        if (trim((string) $request->input('login_email', '')) === '') {
            return;
        }
        $user = $hospital && $hospital->user_id ? User::find($hospital->user_id) : null;

        $request->validate([
            'login_email' => ['email', 'max:255', Rule::unique('users', 'email')->where('role', 'hospital')->ignore($user?->id)],
            'login_password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'max:100'],
        ]);
    }

    private function saveLogin(Request $request, PartnerHospital $hospital): void
    {
        $email = trim((string) $request->input('login_email', ''));
        if ($email === '') {
            return;
        }

        $user = $hospital->user_id ? User::find($hospital->user_id) : null;

        if ($user) {
            $user->email = $email;
            $user->name = $hospital->name;
            if ($request->filled('login_password')) {
                $user->password = Hash::make($request->login_password);
            }
            $user->save();
        } else {
            $user = User::create([
                'name' => $hospital->name,
                'email' => $email,
                'password' => Hash::make($request->login_password),
                'role' => 'hospital',
            ]);
            $hospital->update(['user_id' => $user->id]);
        }
    }

    /** Doctors typed in the form: rows of name / degree / speciality / packages. Replaces the hospital's list. */
    private function saveDoctors(Request $request, PartnerHospital $hospital): void
    {
        if (!$request->has('doc_name')) {
            return;
        }
        $hospital->doctors()->delete();
        foreach ((array) $request->input('doc_name') as $i => $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }
            $hospital->doctors()->create([
                'name' => mb_substr($name, 0, 255),
                'degree' => mb_substr((string) ($request->input('doc_degree')[$i] ?? ''), 0, 255) ?: null,
                'speciality' => mb_substr((string) ($request->input('doc_speciality')[$i] ?? ''), 0, 255) ?: null,
                'package_ids' => array_values(array_map('intval', (array) ($request->input('doc_packages')[$i] ?? []))),
            ]);
        }
    }

    public function index()
    {
        $hospitals = PartnerHospital::orderBy('name')->get();

        return view('admin.partner-hospitals.index', compact('hospitals'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $this->validateLogin($request);
        $data['is_active'] = $request->boolean('is_active', true);
        $hospital = PartnerHospital::create($data);
        $this->saveLogin($request, $hospital);
        $this->saveDoctors($request, $hospital);

        return redirect()->route('admin.partner-hospitals.index')->with('success', 'Partner hospital যোগ হয়েছে।');
    }

    public function edit(PartnerHospital $partner_hospital)
    {
        return view('admin.partner-hospitals.edit', ['hospital' => $partner_hospital, 'loginUser' => $partner_hospital->user_id ? User::find($partner_hospital->user_id) : null]);
    }

    public function update(Request $request, PartnerHospital $partner_hospital)
    {
        $data = $request->validate($this->rules());
        $this->validateLogin($request, $partner_hospital);
        $data['is_active'] = $request->boolean('is_active');
        $partner_hospital->update($data);
        $this->saveLogin($request, $partner_hospital);
        $this->saveDoctors($request, $partner_hospital);

        return redirect()->route('admin.partner-hospitals.index')->with('success', 'Partner hospital আপডেট হয়েছে।');
    }

    public function destroy(PartnerHospital $partner_hospital)
    {
        $partner_hospital->delete();

        return redirect()->route('admin.partner-hospitals.index')->with('success', 'Partner hospital মুছে ফেলা হয়েছে।');
    }
}
