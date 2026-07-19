<?php

namespace App\Http\Controllers\Sistem;

use App\Http\Controllers\Controller;
use App\Models\Fakultas;
use App\Models\ProgramStudi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class PenggunaController extends Controller
{
    public function index()
    {
        return view('sistem.pengguna.index', [
            'pengguna' => User::with(['roles', 'programStudi', 'fakultas'])
                ->when(request('cari'), fn ($q, $cari) => $q->where(fn ($w) => $w
                    ->where('name', 'ilike', "%{$cari}%")
                    ->orWhere('username', 'like', "%{$cari}%")
                    ->orWhere('email', 'ilike', "%{$cari}%")))
                ->when(request('peran'), fn ($q, $peran) => $q->role($peran))
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
            'daftarPeran' => Role::orderBy('name')->pluck('name'),
            'programStudi' => ProgramStudi::where('is_aktif', true)->orderBy('nama')->get(),
            'fakultas' => Fakultas::where('is_aktif', true)->orderBy('nama')->get(),
        ]);
    }

    private function aturanCakupan(): array
    {
        return [
            'program_studi_id' => ['nullable', 'exists:program_studi,id'],
            'fakultas_id' => ['nullable', 'exists:fakultas,id'],
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:30', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
            'is_aktif' => ['boolean'],
        ] + $this->aturanCakupan(), [], ['name' => 'nama', 'roles' => 'peran']);

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_aktif' => $data['is_aktif'] ?? true,
            'program_studi_id' => $data['program_studi_id'] ?? null,
            'fakultas_id' => $data['fakultas_id'] ?? null,
        ]);
        $user->syncRoles($data['roles']);

        return back()->with('sukses', "Pengguna {$user->name} berhasil dibuat.");
    }

    public function update(Request $request, User $pengguna)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:30', Rule::unique('users', 'username')->ignore($pengguna)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($pengguna)],
            'password' => ['nullable', 'string', 'min:8'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
            'is_aktif' => ['boolean'],
        ] + $this->aturanCakupan(), [], ['name' => 'nama', 'roles' => 'peran']);

        if ($pengguna->id === $request->user()->id && ! ($data['is_aktif'] ?? true)) {
            return back()->with('gagal', 'Anda tidak bisa menonaktifkan akun sendiri.');
        }

        $pengguna->update(array_filter([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'] ?? null,
            'is_aktif' => $data['is_aktif'] ?? $pengguna->is_aktif,
        ], fn ($v) => $v !== null));

        // Cakupan bisa dikosongkan, jadi diset eksplisit (bukan array_filter)
        $pengguna->update([
            'program_studi_id' => $data['program_studi_id'] ?? null,
            'fakultas_id' => $data['fakultas_id'] ?? null,
        ]);

        $pengguna->syncRoles($data['roles']);

        return back()->with('sukses', "Pengguna {$pengguna->name} diperbarui.");
    }
}
