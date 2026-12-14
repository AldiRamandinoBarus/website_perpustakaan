<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status', 'all');

        $membersQuery = User::query()
            ->where('role', 'member')
            ->withCount([
                'activeLoanItems as active_loans_count',
                'loans as total_loans_count',
            ])
            ->withSum(['unpaidFines as unpaid_fines_total'], 'amount');

        if ($search !== '') {
            $membersQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('member_code', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $membersQuery->where('is_active', true);
        } elseif ($status === 'inactive') {
            $membersQuery->where('is_active', false);
        }

        $members = $membersQuery->orderByDesc('created_at')->get();

        $totalMembers = User::where('role', 'member')->count();
        $activeMembers = User::where('role', 'member')->where('is_active', true)->count();
        $inactiveMembers = $totalMembers - $activeMembers;

        return view('admin.members', compact(
            'members',
            'search',
            'status',
            'totalMembers',
            'activeMembers',
            'inactiveMembers'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'member_code' => ['nullable', 'string', 'max:32', 'unique:users,member_code'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap anggota wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Alamat email sudah terdaftar.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'member_code.unique' => 'Kode anggota sudah digunakan.',
        ]);

        $memberCode = ! empty($validated['member_code'])
            ? strtoupper(trim($validated['member_code']))
            : $this->generateMemberCode();

        $member = User::create([
            'member_code' => $memberCode,
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => 'member',
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.members.index')
            ->with('success', "Anggota baru {$member->name} ({$member->member_code}) berhasil ditambahkan.");
    }

    public function update(Request $request, User $member): RedirectResponse
    {
        if ($member->isAdmin()) {
            return back()->with('error', 'Akun pustakawan tidak dapat diubah melalui menu ini.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($member->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap anggota wajib diisi.',
            'email.unique' => 'Alamat email sudah digunakan anggota lain.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
        ]);

        $updateData = [
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $member->update($updateData);

        return redirect()
            ->route('admin.members.index')
            ->with('success', "Data anggota {$member->name} ({$member->member_code}) berhasil diperbarui.");
    }

    public function toggleStatus(User $member): RedirectResponse
    {
        if ($member->isAdmin()) {
            return back()->with('error', 'Status akun pustakawan tidak dapat diubah.');
        }

        $member->update(['is_active' => ! $member->is_active]);
        $statusText = $member->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun anggota {$member->name} berhasil {$statusText}.");
    }

    public function destroy(User $member): RedirectResponse
    {
        if ($member->isAdmin()) {
            return back()->with('error', 'Akun pustakawan tidak dapat dihapus.');
        }

        if ($member->activeLoanItems()->exists()) {
            return back()->with('error', "Gagal menghapus: {$member->name} masih memiliki buku yang sedang dipinjam.");
        }

        if ($member->unpaidFines()->exists()) {
            return back()->with('error', "Gagal menghapus: {$member->name} masih memiliki denda yang belum dilunasi.");
        }

        // Jika sudah memiliki riwayat peminjaman/denda/reservasi, nonaktifkan agar integritas riwayat tetap terjaga
        $hasHistory = $member->loans()->exists() || $member->fines()->exists() || $member->reservations()->exists();
        if ($hasHistory) {
            $member->update(['is_active' => false]);

            return back()->with('error', "Akun {$member->name} memiliki riwayat transaksi sehingga tidak dihapus permanen, namun telah dinonaktifkan agar tidak dapat meminjam lagi.");
        }

        $name = $member->name;
        $code = $member->member_code;
        $member->delete();

        return redirect()
            ->route('admin.members.index')
            ->with('success', "Akun anggota {$name} ({$code}) berhasil dihapus dari sistem.");
    }

    protected function generateMemberCode(): string
    {
        $prefix = 'LIB-'.now()->format('Y').'-';
        $lastMember = User::where('member_code', 'like', $prefix.'%')
            ->orderByDesc('member_code')
            ->first();

        $nextNumber = 1;
        if ($lastMember) {
            $lastSeq = (int) substr($lastMember->member_code, strlen($prefix));
            $nextNumber = $lastSeq + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }
}
