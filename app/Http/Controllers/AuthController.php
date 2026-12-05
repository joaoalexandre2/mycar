<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\SessaoCookie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Autentica o usuário e emite um novo token de acesso.
     */
    public function login(Request $request)
    {
        $dados = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $dados['email'])->first();

        if (!$user || !Hash::check($dados['password'], $user->password)) {
            $this->registrarLoginRecusado($request, $dados['email'], 'credenciais');

            throw ValidationException::withMessages([
                'email' => ['Credenciais inválidas.'],
            ]);
        }

        if (!$user->email_verified_at) {
            $this->registrarLoginRecusado($request, $dados['email'], 'email_nao_confirmado');

            throw ValidationException::withMessages([
                'email' => ['Confirme seu e-mail antes de entrar. Verifique sua caixa de entrada.'],
            ]);
        }

        // Um token por aparelho: entrar aqui não derruba a sessão aberta em outro.
        $token = $user->abrirSessao($request->userAgent());

        Log::info('Login', ['user_id' => $user->id, 'ip' => $request->ip()]);

        // O token vai só no cookie HttpOnly: não aparece no corpo da resposta.
        return response()->json([
            'user' => $user->dadosPublicos(),
        ])->withCookie(SessaoCookie::criar($token));
    }

    /**
     * Encerra só a sessão deste aparelho; as outras continuam abertas.
     */
    public function logout(Request $request)
    {
        $hash = (string) $request->attributes->get('token_hash');
        $user = $request->user();

        $user->tokensAcesso()->where('token_hash', $hash)->delete();

        return response()->json([
            'message' => 'Logout realizado com sucesso.',
        ])->withCookie(SessaoCookie::esquecer());
    }

    /**
     * Tentativa de login recusada, para achar ataque de senha no log. O e-mail
     * vai como hash: dá para agrupar tentativas sem gravar o endereço.
     */
    private function registrarLoginRecusado(Request $request, string $email, string $motivo): void
    {
        Log::warning('Login recusado', [
            'motivo' => $motivo,
            'email_hash' => hash('sha256', mb_strtolower(trim($email))),
            'ip' => $request->ip(),
        ]);
    }

    /**
     * Retorna os dados do usuário autenticado.
     */
    public function me(Request $request)
    {
        return response()->json($request->user()->dadosPublicos());
    }
}
