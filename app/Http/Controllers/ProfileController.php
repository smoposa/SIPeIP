<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\AuditoriaAdministracionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly AuditoriaAdministracionService $auditoria) {}

    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $usuario = $request->user();
            $actor = $this->auditoria->actor($usuario);
            $antes = $this->auditoria->datos($usuario);
            $usuario->fill($request->validated());
            if ($usuario->isDirty('email')) { $usuario->email_verified_at = null; }
            if (!$usuario->save()) { throw new \RuntimeException('No se pudo actualizar el perfil.'); }
            $usuario->refresh();
            $this->auditoria->registrar($usuario, 'editar_perfil', 'El usuario actualizó su perfil.', $actor, $antes, $this->auditoria->datos($usuario), $usuario->entidad_id);
        });
        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', ['password' => ['required', 'current_password']]);
        $usuario = $request->user();
        DB::transaction(function () use ($usuario) {
            $actor = $this->auditoria->actor($usuario);
            $antes = $this->auditoria->datos($usuario);
            $entidadId = $usuario->entidad_id;
            $this->auditoria->registrar($usuario, 'eliminar_cuenta', 'El usuario eliminó su propia cuenta.', $actor, $antes, null, $entidadId);
            Auth::logout();
            if (!$usuario->delete()) { throw new \RuntimeException('No se pudo eliminar la cuenta.'); }
        });
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return Redirect::to('/');
    }
}
