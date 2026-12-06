<?php

namespace Modules\Agents\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Modules\Agents\Models\Agent;
use Modules\Agents\Models\AgentTransaction;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminAgentController extends Controller
{
    public function index()
    {
        $agents = Agent::with('user')
            ->withSum('orders as total_product_sales', 'total')
            ->withSum(['transactions as pending_payout_amount' => function ($query) {
                $query->where('type', 'payout_request')->where('status', 'pending');
            }], 'amount')
            ->withCount('orders')
            ->latest()
            ->get();
        return view('agents::backend.index', compact('agents'));
    }

    public function create()
    {
        return view('agents::backend.create');
    }

    public function store(Request $request)
    {
        \App\Support\HealthCardSchema::ensure();
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['required', 'string', 'max:15'],
            'password' => ['required', 'string', 'min:8'],
            'booking_commission_rate' => ['required', 'numeric', 'min:0'],
            'product_commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'course_commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'health_card_commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'package_commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['required', 'in:pending,active,suspended'],
        ]);

        DB::beginTransaction();
        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'agent',
            ]);

            // Generate unique referral code
            do {
                $referralCode = 'AGT-' . strtoupper(Str::random(6));
            } while (Agent::where('referral_code', $referralCode)->exists());

            Agent::create([
                'user_id' => $user->id,
                'phone' => $request->phone,
                'referral_code' => $referralCode,
                'can_book_appointments' => $request->has('can_book_appointments'),
                'can_sell_products' => $request->has('can_sell_products'),
                'can_sell_courses' => $request->has('can_sell_courses'),
                'booking_commission_rate' => $request->booking_commission_rate,
                'product_commission_rate' => $request->product_commission_rate,
                'course_commission_rate' => $request->course_commission_rate,
                'health_card_commission_rate' => $request->input('health_card_commission_rate', 20) ?? 20,
                'package_commission_rate' => $request->input('package_commission_rate', 20) ?? 20,
                'wallet_balance' => 0.00,
                'status' => $request->status,
            ]);

            DB::commit();
            return redirect()->route('admin.agents.index')->with('success', 'Agent created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to create agent: ' . $e->getMessage())->withInput();
        }
    }

    public function edit($id)
    {
        $agent = Agent::with('user')->findOrFail($id);
        return view('agents::backend.edit', compact('agent'));
    }

    public function update(Request $request, $id)
    {
        \App\Support\HealthCardSchema::ensure();
        $agent = Agent::findOrFail($id);
        $user = $agent->user;

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone' => ['required', 'string', 'max:15'],
            'password' => ['nullable', 'string', 'min:8'],
            'booking_commission_rate' => ['required', 'numeric', 'min:0'],
            'product_commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'course_commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'health_card_commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'package_commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['required', 'in:pending,active,suspended'],
        ]);

        DB::beginTransaction();
        try {
            $user->update([
                'name' => $request->name,
                'email' => $request->email,
            ]);

            if ($request->filled('password')) {
                $user->update([
                    'password' => Hash::make($request->password),
                ]);
            }

            $agent->update([
                'phone' => $request->phone,
                'can_book_appointments' => $request->has('can_book_appointments'),
                'can_sell_products' => $request->has('can_sell_products'),
                'can_sell_courses' => $request->has('can_sell_courses'),
                'booking_commission_rate' => $request->booking_commission_rate,
                'product_commission_rate' => $request->product_commission_rate,
                'course_commission_rate' => $request->course_commission_rate,
                'health_card_commission_rate' => $request->input('health_card_commission_rate', 20) ?? 20,
                'package_commission_rate' => $request->input('package_commission_rate', 20) ?? 20,
                'status' => $request->status,
            ]);

            DB::commit();
            return redirect()->route('admin.agents.index')->with('success', 'Agent updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to update agent: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        $agent = Agent::findOrFail($id);
        $user = $agent->user;

        DB::beginTransaction();
        try {
            $agent->delete();
            if ($user) {
                $user->delete();
            }
            DB::commit();
            return redirect()->route('admin.agents.index')->with('success', 'Agent deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('admin.agents.index')->with('error', 'Failed to delete agent: ' . $e->getMessage());
        }
    }

    public function payoutsIndex(Request $request)
    {
        $query = AgentTransaction::with('agent.user')
            ->where('type', 'payout_request');

        if ($request->filled('agent_id')) {
            $query->where('agent_id', $request->agent_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $payouts = (clone $query)->latest()->get();
        $totalRequestedAmount = $payouts->sum('amount');

        // Fetch corresponding approval transactions to display admin notes/details
        $refIds = $payouts->pluck('reference_id')->filter()->unique();
        $payoutIds = $payouts->pluck('id')->unique();
        
        $approvalLogs = AgentTransaction::where('type', 'payout_approved')
            ->where(function($q) use ($refIds, $payoutIds) {
                if ($refIds->isNotEmpty()) {
                    $q->whereIn('reference_id', $refIds);
                }
                $q->orWhereIn('reference_id', $payoutIds->map(fn($id) => (string)$id));
            })
            ->get();

        // Key logs by reference_id
        $approvalLogsMap = [];
        foreach ($approvalLogs as $log) {
            $approvalLogsMap[$log->reference_id] = $log;
        }

        $agents = Agent::with('user')->get();

        return view('agents::backend.payouts', compact('payouts', 'agents', 'totalRequestedAmount', 'approvalLogsMap'));
    }

    public function payoutsApprove(Request $request, $id)
    {
        $payoutRequest = AgentTransaction::findOrFail($id);
        $agent = $payoutRequest->agent;

        if (!$agent) {
            return back()->with('error', 'Agent not found for this payout request.');
        }

        if ($payoutRequest->status !== 'pending') {
            return back()->with('error', 'This payout request has already been processed.');
        }

        $request->validate([
            'transaction_number' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::beginTransaction();
        try {
            $txnNumber = $request->transaction_number;
            $notes = $request->notes;

            // Update original request to completed and store transaction number
            $payoutRequest->update([
                'status' => 'completed',
                'reference_id' => $txnNumber,
            ]);

            // Create description log for payout approval
            $description = 'Payout of TK ' . number_format($payoutRequest->amount, 2) . ' approved by Admin. Txn ID: ' . $txnNumber;
            if ($notes) {
                $description .= '. Note: ' . $notes;
            }

            // Create log for payout approval
            AgentTransaction::create([
                'agent_id' => $payoutRequest->agent_id,
                'type' => 'payout_approved',
                'amount' => $payoutRequest->amount,
                'description' => $description,
                'reference_id' => $txnNumber,
                'status' => 'completed',
            ]);

            DB::commit();
            return back()->with('success', 'Payout request approved successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Payout approval failed: ' . $e->getMessage(), [
                'exception' => $e,
                'payout_request_id' => $id
            ]);
            return back()->with('error', 'Failed to approve payout: ' . $e->getMessage());
        }
    }

    public function payoutsReject(Request $request, $id)
    {
        $payoutRequest = AgentTransaction::findOrFail($id);
        $agent = $payoutRequest->agent;

        if (!$agent) {
            return back()->with('error', 'Agent not found for this payout request.');
        }

        if ($payoutRequest->status !== 'pending') {
            return back()->with('error', 'This payout request has already been processed.');
        }

        DB::beginTransaction();
        try {
            // Refund the agent's wallet balance
            $agent->increment('wallet_balance', $payoutRequest->amount);

            $payoutRequest->update(['status' => 'rejected']);

            // Log rejection
            AgentTransaction::create([
                'agent_id' => $payoutRequest->agent_id,
                'type' => 'payout_rejected',
                'amount' => $payoutRequest->amount,
                'description' => 'Payout request rejected by Admin.',
                'reference_id' => $payoutRequest->id,
                'status' => 'rejected',
            ]);

            DB::commit();
            return back()->with('success', 'Payout request rejected successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Payout rejection failed: ' . $e->getMessage(), [
                'exception' => $e,
                'payout_request_id' => $id
            ]);
            return back()->with('error', 'Failed to reject payout: ' . $e->getMessage());
        }
    }
}
