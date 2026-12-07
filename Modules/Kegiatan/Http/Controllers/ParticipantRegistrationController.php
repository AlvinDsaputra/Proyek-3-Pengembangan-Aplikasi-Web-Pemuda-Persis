<?php

namespace Modules\Kegiatan\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Modules\SharedCore\Models\ProvincialBranch;
use Modules\SharedCore\Models\Role;

class ParticipantRegistrationController extends Controller
{

    public function create(): View
    {
       
        $branches = ProvincialBranch::query()
            ->orderBy('name')
            ->get();

       
        return view('kegiatan.register-peserta', compact('branches'));
    }

    
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'npa'          => ['required', 'string', 'max:50', 'unique:users,npa'],
            'asal_pc_code' => ['required', 'string', 'exists:provincial_branches,code'],
            'email'        => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password'     => ['required', 'confirmed', Password::defaults()],
        ], [
            
            'npa.unique'          => 'Nomor Pokok Anggota (NPA) ini sudah terdaftar di sistem.',
            'email.unique'        => 'Alamat email ini sudah digunakan oleh akun lain.',
            'asal_pc_code.exists' => 'Pilihan Pimpinan Cabang tidak valid.',
            'password.confirmed'  => 'Konfirmasi password tidak cocok.',
        ]);

        $user = DB::transaction(function () use ($validated) {
            $newUser = User::create([
                'name'         => $validated['name'],
                'npa'          => trim($validated['npa']),
                'asal_pc_code' => $validated['asal_pc_code'],
                'email'        => strtolower(trim($validated['email'])),
                'password'     => $validated['password'],
                'is_active'    => true,
            ]);

            
            $anggotaRole = Role::where('slug', 'anggota')->firstOrFail();

            
            $newUser->roles()->attach($anggotaRole->id, [
                'assigned_by' => $newUser->id,
                'assigned_at' => now(),
            ]);

            return $newUser;
        });

        
        Auth::login($user);

        return redirect()
            ->route('kegiatan.index')
            ->with('success', 'Registrasi berhasil! Selamat datang, ' . $user->name . '. Anda sekarang dapat mendaftar kegiatan.');
    }
}