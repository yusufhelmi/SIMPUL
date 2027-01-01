<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Instruktur;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class AkunInstrukturController extends Controller
{
    /**
     * Menampilkan halaman Kelola Akun Pengurus & Data Instruktur Racana (2 tab).
     */
    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'akun');
        if (! in_array($tab, ['akun', 'instruktur'], true)) {
            $tab = 'akun';
        }

        $akunPengurus = User::whereIn('role', ['admin', 'super_admin'])
            ->orderByRaw("CASE WHEN role = 'super_admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        $instrukturs = Instruktur::orderByDesc('aktif')
            ->orderBy('nama')
            ->get();

        return view('super_admin.akun_instruktur.index', compact(
            'tab',
            'akunPengurus',
            'instrukturs',
        ));
    }

    /**
     * Tambah akun pengurus baru (admin / super_admin).
     */
    public function storeAkun(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['nullable', 'string', 'max:30', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'super_admin'])],
            'id_instruktur' => ['nullable', 'string', 'max:50', 'unique:users,id_instruktur'],
            'password' => ['required', 'string', 'min:8'],
            'daftarkan_instruktur' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung (-), dan garis bawah (_).',
            'username.unique' => 'Username ini sudah digunakan.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'role.required' => 'Role wajib dipilih.',
            'role.in' => 'Role hanya boleh Admin atau Super Admin.',
            'id_instruktur.max' => 'ID Instruktur maksimal 50 karakter.',
            'id_instruktur.unique' => 'ID Instruktur ini sudah terhubung dengan akun lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $kodeInstruktur = trim((string) ($validated['id_instruktur'] ?? ''));
        $kodeInstruktur = $kodeInstruktur !== '' ? $kodeInstruktur : null;

        DB::transaction(function () use ($validated, $kodeInstruktur, $request) {
            $user = User::create([
                'name' => trim($validated['name']),
                'username' => ! empty($validated['username']) ? trim($validated['username']) : null,
                'email' => trim($validated['email']),
                'role' => $validated['role'],
                'id_instruktur' => $kodeInstruktur,
                'aktif' => true,
                'password' => Hash::make($validated['password']),
            ]);

            if ($kodeInstruktur !== null && $request->boolean('daftarkan_instruktur')) {
                $this->syncInstrukturRecord($kodeInstruktur, $user->name);
            }
        });

        return redirect()
            ->route('super_admin.akun_instruktur.index', ['tab' => 'akun'])
            ->with('success', 'Akun pengurus berhasil ditambahkan.');
    }

    /**
     * Perbarui akun pengurus (admin / super_admin).
     */
    public function updateAkun(Request $request, User $user): RedirectResponse
    {
        if (! in_array($user->role, ['admin', 'super_admin'], true)) {
            return redirect()
                ->route('super_admin.akun_instruktur.index', ['tab' => 'akun'])
                ->with('error', 'Akun publik tidak dapat dikelola dari halaman ini.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['nullable', 'string', 'max:30', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'super_admin'])],
            'id_instruktur' => ['nullable', 'string', 'max:50', Rule::unique('users', 'id_instruktur')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'daftarkan_instruktur' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung (-), dan garis bawah (_).',
            'username.unique' => 'Username ini sudah digunakan.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'role.required' => 'Role wajib dipilih.',
            'role.in' => 'Role hanya boleh Admin atau Super Admin.',
            'id_instruktur.max' => 'ID Instruktur maksimal 50 karakter.',
            'id_instruktur.unique' => 'ID Instruktur ini sudah terhubung dengan akun lain.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        // Safeguard: SuperAdmin tidak boleh menurunkan role dirinya sendiri
        if ($user->id === Auth::id() && $validated['role'] !== 'super_admin') {
            return redirect()
                ->route('super_admin.akun_instruktur.index', ['tab' => 'akun'])
                ->with('error', 'Anda tidak dapat menurunkan role akun Anda sendiri dari Super Admin.');
        }

        $kodeInstruktur = trim((string) ($validated['id_instruktur'] ?? ''));
        $kodeInstruktur = $kodeInstruktur !== '' ? $kodeInstruktur : null;

        DB::transaction(function () use ($user, $validated, $kodeInstruktur, $request) {
            $dataUpdate = [
                'name' => trim($validated['name']),
                'username' => ! empty($validated['username']) ? trim($validated['username']) : null,
                'email' => trim($validated['email']),
                'role' => $validated['role'],
                'id_instruktur' => $kodeInstruktur,
            ];

            if (! empty($validated['password'])) {
                $dataUpdate['password'] = Hash::make($validated['password']);
            }

            $user->update($dataUpdate);

            if ($kodeInstruktur !== null && $request->boolean('daftarkan_instruktur')) {
                $this->syncInstrukturRecord($kodeInstruktur, $user->name);
            }
        });

        return redirect()
            ->route('super_admin.akun_instruktur.index', ['tab' => 'akun'])
            ->with('success', 'Data akun pengurus berhasil diperbarui.');
    }

    /**
     * Toggle status aktif / nonaktif akun pengurus.
     */
    public function toggleAkun(User $user): RedirectResponse
    {
        if (! in_array($user->role, ['admin', 'super_admin'], true)) {
            return redirect()
                ->route('super_admin.akun_instruktur.index', ['tab' => 'akun'])
                ->with('error', 'Akun publik tidak dapat dikelola dari halaman ini.');
        }

        // Safeguard: SuperAdmin tidak boleh menonaktifkan dirinya sendiri
        if ($user->id === Auth::id()) {
            return redirect()
                ->route('super_admin.akun_instruktur.index', ['tab' => 'akun'])
                ->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $statusBaru = ! ($user->aktif ?? true);
        $user->update(['aktif' => $statusBaru]);

        $pesan = $statusBaru
            ? "Akun {$user->name} berhasil diaktifkan kembali."
            : "Akun {$user->name} berhasil dinonaktifkan.";

        return redirect()
            ->route('super_admin.akun_instruktur.index', ['tab' => 'akun'])
            ->with('success', $pesan);
    }

    /**
     * Tambah data instruktur racana baru.
     */
    public function storeInstruktur(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_instruktur' => ['required', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'id_instruktur.required' => 'ID Instruktur wajib diisi.',
            'id_instruktur.max' => 'ID Instruktur maksimal 50 karakter.',
            'nama.required' => 'Nama lengkap instruktur wajib diisi.',
            'nama.max' => 'Nama lengkap maksimal 100 karakter.',
            'catatan.max' => 'Catatan maksimal 255 karakter.',
        ]);

        $kode = trim($validated['id_instruktur']);
        $nama = trim($validated['nama']);
        $catatan = isset($validated['catatan']) && trim($validated['catatan']) !== '' ? trim($validated['catatan']) : null;

        $existing = Instruktur::withTrashed()->where('id_instruktur', $kode)->first();
        if ($existing) {
            if (! $existing->trashed()) {
                return redirect()
                    ->route('super_admin.akun_instruktur.index', ['tab' => 'instruktur'])
                    ->withInput()
                    ->withErrors(['id_instruktur' => 'ID Instruktur sudah terdaftar.']);
            }

            // Pulihkan bila sebelumnya pernah di-soft-delete dengan ID yang sama
            $existing->restore();
            $existing->update([
                'nama' => $nama,
                'catatan' => $catatan,
                'aktif' => true,
            ]);

            return redirect()
                ->route('super_admin.akun_instruktur.index', ['tab' => 'instruktur'])
                ->with('success', 'Data instruktur berhasil dipulihkan dan diperbarui.');
        }

        Instruktur::create([
            'id_instruktur' => $kode,
            'nama' => $nama,
            'catatan' => $catatan,
            'aktif' => true,
        ]);

        return redirect()
            ->route('super_admin.akun_instruktur.index', ['tab' => 'instruktur'])
            ->with('success', 'Data instruktur berhasil ditambahkan.');
    }

    /**
     * Perbarui data instruktur racana.
     */
    public function updateInstruktur(Request $request, Instruktur $instruktur): RedirectResponse
    {
        $validated = $request->validate([
            'id_instruktur' => ['required', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'id_instruktur.required' => 'ID Instruktur wajib diisi.',
            'id_instruktur.max' => 'ID Instruktur maksimal 50 karakter.',
            'nama.required' => 'Nama lengkap instruktur wajib diisi.',
            'nama.max' => 'Nama lengkap maksimal 100 karakter.',
            'catatan.max' => 'Catatan maksimal 255 karakter.',
        ]);

        $kode = trim($validated['id_instruktur']);
        $conflict = Instruktur::withTrashed()
            ->where('id_instruktur', $kode)
            ->where('id', '!=', $instruktur->id)
            ->exists();

        if ($conflict) {
            return redirect()
                ->route('super_admin.akun_instruktur.index', ['tab' => 'instruktur'])
                ->withInput()
                ->withErrors(['id_instruktur' => 'ID Instruktur sudah digunakan oleh data lain (termasuk arsip).']);
        }

        $instruktur->update([
            'id_instruktur' => $kode,
            'nama' => trim($validated['nama']),
            'catatan' => isset($validated['catatan']) && trim($validated['catatan']) !== '' ? trim($validated['catatan']) : null,
        ]);

        return redirect()
            ->route('super_admin.akun_instruktur.index', ['tab' => 'instruktur'])
            ->with('success', 'Data instruktur berhasil diperbarui.');
    }

    /**
     * Toggle status aktif / nonaktif data instruktur racana.
     */
    public function toggleInstruktur(Instruktur $instruktur): RedirectResponse
    {
        $statusBaru = ! $instruktur->aktif;
        $instruktur->update(['aktif' => $statusBaru]);

        $pesan = $statusBaru
            ? "Instruktur {$instruktur->nama} berhasil diaktifkan kembali."
            : "Instruktur {$instruktur->nama} berhasil dinonaktifkan.";

        return redirect()
            ->route('super_admin.akun_instruktur.index', ['tab' => 'instruktur'])
            ->with('success', $pesan);
    }

    /**
     * Soft delete data instruktur racana agar riwayat transaksi lama tetap aman.
     */
    public function destroyInstruktur(Instruktur $instruktur): RedirectResponse
    {
        try {
            $nama = $instruktur->nama;
            $instruktur->delete();

            return redirect()
                ->route('super_admin.akun_instruktur.index', ['tab' => 'instruktur'])
                ->with('success', "Data instruktur {$nama} berhasil dihapus.");
        } catch (Throwable $e) {
            Log::error('Gagal menghapus data instruktur', [
                'instruktur_id' => $instruktur->id,
                'message' => $e->getMessage(),
            ]);

            return redirect()
                ->route('super_admin.akun_instruktur.index', ['tab' => 'instruktur'])
                ->with('error', 'Terjadi kesalahan saat menghapus data instruktur.');
        }
    }

    /**
     * Sinkronkan ID Instruktur dari akun pengurus ke tabel instrukturs (memulihkan bila soft-deleted).
     */
    private function syncInstrukturRecord(string $kodeInstruktur, string $nama): void
    {
        $existing = Instruktur::withTrashed()->where('id_instruktur', $kodeInstruktur)->first();

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->update([
                'nama' => $nama,
                'aktif' => true,
            ]);

            return;
        }

        Instruktur::create([
            'id_instruktur' => $kodeInstruktur,
            'nama' => $nama,
            'aktif' => true,
        ]);
    }
}
