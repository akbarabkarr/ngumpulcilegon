<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AdminActivityLogger;
use App\Services\AuthException;
use App\Services\AuthService;
use App\Services\AvatarService;
use App\Services\GoogleOAuthService;
use App\Services\OAuthException;
use Throwable;

/**
 * Autentikasi Google OAuth 2.0:
 * - redirectToGoogle: memulai alur otorisasi (state, nonce, PKCE).
 * - callback: memvalidasi respons Google, membuat/menyinkronkan akun, membuat session.
 * - logout: mengakhiri session (POST + CSRF).
 * - me: profil pengguna login untuk API.
 */
final class AuthController extends Controller
{
    public function redirectToGoogle(Request $request): Response
    {
        $oauth = new GoogleOAuthService();

        if (!$oauth->isConfigured()) {
            Session::flashSet(
                'oauth_error',
                'Login dengan Google belum dikonfigurasi. Lengkapi kredensial OAuth di environment server.'
            );

            return redirect('/', 302);
        }

        try {
            return Response::redirect($oauth->authorizationUrl(), 302);
        } catch (OAuthException $exception) {
            Session::flashSet('oauth_error', $exception->getMessage());

            return redirect('/', 302);
        } catch (Throwable $exception) {
            Logger::error('Gagal membuat URL otorisasi Google.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            Session::flashSet('oauth_error', 'Terjadi kesalahan saat memulai login. Silakan coba lagi.');

            return redirect('/', 302);
        }
    }

    public function callback(Request $request): Response
    {
        $oauth = new GoogleOAuthService();

        $error = $request->query('error');

        if (is_string($error) && $error !== '') {
            $oauth->forgetPending();

            Session::flashSet(
                'oauth_error',
                $error === 'access_denied'
                    ? 'Login dengan Google dibatalkan. Anda dapat mencoba lagi kapan saja.'
                    : 'Login dengan Google gagal. Silakan coba lagi.'
            );

            return redirect('/', 302);
        }

        $code = $request->query('code');
        $state = $request->query('state');

        if (!is_string($code) || $code === '' || !is_string($state) || $state === '') {
            $oauth->forgetPending();
            Session::flashSet('oauth_error', 'Respons Google tidak lengkap. Silakan ulangi login.');

            return redirect('/', 302);
        }

        try {
            // Validasi state, tukar code, verifikasi tanda tangan & klaim ID token.
            $claims = $oauth->authenticate($code, $state);

            // Cari/buat akun berdasarkan Google ID terverifikasi.
            $user = AuthService::fromConfig()->resolveUser($claims);

            // Simpan tujuan awal sebelum login bila ada.
            $intended = Auth::pullIntended();

            // Regenerasi session ID, rotasi CSRF, simpan identitas pengguna.
            Auth::login($user);

            if (Auth::userIsAdmin($user)) {
                AdminActivityLogger::log(
                    'admin.login',
                    'user',
                    (int) $user['id'],
                    'Admin "' . (string) $user['name'] . '" masuk melalui Google OAuth.',
                    $request,
                );
            }

            $target = $intended ?? Auth::homePath($user);

            // Admin selalu masuk lewat halaman utama pengguna lebih dulu, bukan langsung ke panel admin.
            if (
                Auth::userIsAdmin($user)
                && is_string($target)
                && ($target === '/admin' || str_starts_with($target, '/admin/'))
            ) {
                $target = Auth::homePath($user);
            }

            return redirect($target, 302);
        } catch (OAuthException | AuthException $exception) {
            Session::flashSet('oauth_error', $exception->getMessage());

            return redirect('/', 302);
        } catch (Throwable $exception) {
            Logger::error('Kesalahan tak terduga pada callback OAuth Google.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile() . ':' . $exception->getLine(),
            ]);

            Session::flashSet('oauth_error', 'Terjadi kesalahan saat memproses login. Silakan coba lagi.');

            return redirect('/', 302);
        }
    }

    public function logout(Request $request): Response
    {
        $user = Auth::user();

        if ($user !== null && Auth::userIsAdmin($user)) {
            AdminActivityLogger::log(
                'admin.logout',
                'user',
                (int) $user['id'],
                'Admin "' . (string) $user['name'] . '" keluar dari sesi.',
                $request,
            );
        }

        Auth::logout();

        return redirect('/', 302);
    }

    public function me(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return $this->json([
                'error' => [
                    'status' => 401,
                    'message' => 'Anda harus masuk terlebih dahulu.',
                ],
            ], 401);
        }

        $avatar = AvatarService::resolve($user);

        return $this->json([
            'data' => [
                'id' => (int) $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'avatar' => (string) $avatar['url'],
                'avatar_source' => (string) $avatar['source'],
                'role' => $user['role'],
            ],
        ]);
    }
}
