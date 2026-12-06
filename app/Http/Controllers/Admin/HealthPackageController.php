<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HealthPackage;
use App\Models\HealthPackageHospital;
use App\Models\PartnerHospital;
use App\Support\HospitalLogin;
use Illuminate\Http\Request;

class HealthPackageController extends Controller
{
    private function tests(Request $request): array
    {
        $out = [];
        foreach ((array) $request->input('test_name', []) as $i => $name) {
            $name = trim((string) $name);
            if ($name !== '') {
                $out[] = ['name' => $name, 'price' => round((float) ($request->input('test_price')[$i] ?? 0), 2)];
            }
        }

        return $out;
    }

    /** With tests the package price is simply their sum. */
    private function price(Request $request): float
    {
        $tests = $this->tests($request);

        return $tests ? round((float) collect($tests)->sum('price'), 2) : round((float) $request->price, 2);
    }

    public function __construct()
    {
        \App\Support\HealthCardSchema::ensure();
    }

    /** Rows of the "Package Hospital" table, one array per filled-in hospital. */
    private function hospitalRows(Request $request): array
    {
        $rows = [];
        foreach ((array) $request->input('hs_name', []) as $i => $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }
            $get = fn ($k) => $request->input($k)[$i] ?? null;
            $rows[] = [
                'id' => (int) $get('hs_id') ?: null,
                'name' => mb_substr($name, 0, 255),
                'address' => mb_substr(trim((string) $get('hs_address')), 0, 255) ?: null,
                'district' => mb_substr(trim((string) $get('hs_district')), 0, 100),
                'area' => mb_substr(trim((string) $get('hs_area')), 0, 100) ?: null,
                'doctors' => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $get('hs_doctors'))))),
                'commission' => $get('hs_commission') !== null && $get('hs_commission') !== '' ? (float) $get('hs_commission') : null,
                'email' => trim((string) $get('hs_login_email')),
                'password' => (string) $get('hs_login_password'),
            ];
        }

        return $rows;
    }

    /** @return string[] problems found in the hospital rows */
    private function hospitalErrors(array $rows): array
    {
        $errors = [];
        $emails = [];
        foreach ($rows as $r) {
            if ($r['district'] === '') {
                $errors[] = "{$r['name']}: District দিন।";
            }
            if ($r['commission'] !== null && ($r['commission'] < 0 || $r['commission'] > 100)) {
                $errors[] = "{$r['name']}: কমিশন % ০ থেকে ১০০ এর মধ্যে হতে হবে।";
            }
            if ($r['email'] !== '') {
                if (in_array(strtolower($r['email']), $emails, true)) {
                    $errors[] = "একই লগইন ইমেইল দুই হাসপাতালে দেওয়া হয়েছে: {$r['email']}";
                }
                $emails[] = strtolower($r['email']);
                if ($msg = HospitalLogin::check($r['id'] ? PartnerHospital::find($r['id']) : null, $r['email'], $r['password'])) {
                    $errors[] = $msg;
                }
            }
        }

        return $errors;
    }

    /** Create/update the hospitals and make exactly these the hospitals of the package. */
    private function syncHospitals(HealthPackage $package, array $rows): void
    {
        $keep = [];
        foreach ($rows as $r) {
            $data = ['name' => $r['name'], 'address' => $r['address'], 'district' => $r['district'], 'area' => $r['area']];
            $hospital = $r['id'] ? PartnerHospital::find($r['id']) : null;
            if ($hospital) {
                $hospital->update($data);
            } else {
                $hospital = PartnerHospital::create($data + ['is_active' => true]);
            }
            HospitalLogin::save($hospital, $r['email'], $r['password']);
            HealthPackageHospital::updateOrCreate(
                ['health_package_id' => $package->id, 'partner_hospital_id' => $hospital->id],
                ['commission_percent' => $r['commission'], 'doctors' => $r['doctors']]
            );
            $keep[] = $hospital->id;
        }
        // The ✕ button: only leaves this package, the hospital itself stays.
        HealthPackageHospital::where('health_package_id', $package->id)->whereNotIn('partner_hospital_id', $keep ?: [0])->delete();
    }

    public function index()
    {
        $packages = HealthPackage::ordered()->get();
        return view('admin.health-packages.index', compact('packages'));
    }

    public function create()
    {
        return view('admin.health-packages.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'badge_label' => 'required|string|max:50',
            'icon' => 'required|string|max:100',
            'test_count' => 'required|integer|min:0',
            'features' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
            'test_name' => 'nullable|array',
            'test_name.*' => 'nullable|string|max:255',
            'test_price' => 'nullable|array',
            'test_price.*' => 'nullable|numeric|min:0',
            'discount_percent' => 'required|numeric|min:0|max:100',
            'doctor_fee' => 'required|numeric|min:0',
            'coupon_discount' => 'nullable|numeric|min:0',
            'price_label' => 'required|string|max:50',
            'link' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer',
        ]);

        $rows = $this->hospitalRows($request);
        if ($errors = $this->hospitalErrors($rows)) {
            return back()->withInput()->withErrors($errors);
        }

        $features = array_filter(array_map('trim', explode("\n", $request->features ?? '')));

        $package = HealthPackage::create([
            'title' => $request->title,
            'badge_label' => $request->badge_label,
            'icon' => $request->icon,
            'test_count' => $request->test_count,
            'features' => $features,
            'price' => $this->price($request),
            'tests' => $this->tests($request),
            'discount_percent' => $request->discount_percent,
            'doctor_fee' => $request->doctor_fee,
            'coupon_discount' => $request->coupon_discount ?? 0,
            'price_label' => $request->price_label,
            'link' => $request->link,
            'is_featured' => $request->has('is_featured'),
            'is_active' => $request->has('is_active'),
            'sort_order' => $request->sort_order ?? 0,
        ]);
        $this->syncHospitals($package, $rows);

        return redirect()->route('admin.health-packages.index')->with('success', 'Health Package created successfully.');
    }

    public function edit(HealthPackage $healthPackage)
    {
        return view('admin.health-packages.edit', compact('healthPackage'));
    }

    public function update(Request $request, HealthPackage $healthPackage)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'badge_label' => 'required|string|max:50',
            'icon' => 'required|string|max:100',
            'test_count' => 'required|integer|min:0',
            'features' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
            'test_name' => 'nullable|array',
            'test_name.*' => 'nullable|string|max:255',
            'test_price' => 'nullable|array',
            'test_price.*' => 'nullable|numeric|min:0',
            'discount_percent' => 'required|numeric|min:0|max:100',
            'doctor_fee' => 'required|numeric|min:0',
            'coupon_discount' => 'nullable|numeric|min:0',
            'price_label' => 'required|string|max:50',
            'link' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer',
        ]);

        $rows = $this->hospitalRows($request);
        if ($errors = $this->hospitalErrors($rows)) {
            return back()->withInput()->withErrors($errors);
        }

        $features = array_filter(array_map('trim', explode("\n", $request->features ?? '')));

        $healthPackage->update([
            'title' => $request->title,
            'badge_label' => $request->badge_label,
            'icon' => $request->icon,
            'test_count' => $request->test_count,
            'features' => $features,
            'price' => $this->price($request),
            'tests' => $this->tests($request),
            'discount_percent' => $request->discount_percent,
            'doctor_fee' => $request->doctor_fee,
            'coupon_discount' => $request->coupon_discount ?? 0,
            'price_label' => $request->price_label,
            'link' => $request->link,
            'is_featured' => $request->has('is_featured'),
            'is_active' => $request->has('is_active'),
            'sort_order' => $request->sort_order ?? 0,
        ]);
        $this->syncHospitals($healthPackage, $rows);

        return redirect()->route('admin.health-packages.index')->with('success', 'Health Package updated successfully.');
    }

    public function destroy(HealthPackage $healthPackage)
    {
        $healthPackage->delete();
        return redirect()->route('admin.health-packages.index')->with('success', 'Health Package deleted successfully.');
    }
}
