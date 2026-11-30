<?php

namespace App\Controllers;

use App\Core\Http;
use App\Core\RateLimiter;
use App\Core\Signer;
use App\Core\View;
use App\Services\Auth;

/** Prihlásenie a registrácia kódom z e-mailu, výmena zariadenia pri prekročení limitu. */
final class AuthController
{
    private const LOGIN_COOKIE = 'dk_login';       // e-mail, ktorému sme poslali kód
    private const PENDING_COOKIE = 'dk_pending';   // overený používateľ čakajúci na voľné miesto pre zariadenie

    public function form(array $data = []): void
    {
        View::show('auth/login', $data + ['title' => 'Prihlásenie', 'email' => '', 'error' => ''], 'site');
    }

    public function sendCode(): void
    {
        $email = Auth::normalizeEmail(Http::str('email', 190));
        if ($error = Auth::sendCode($email)) {
            $this->form(['email' => $email, 'error' => $error]);
            return;
        }
        Http::setCookie(self::LOGIN_COOKIE, Signer::pack(['email' => $email], 1200), 1200);
        Http::redirect('/prihlasenie/kod');
    }

    private function pendingEmail(): string
    {
        $data = Signer::unpack((string) ($_COOKIE[self::LOGIN_COOKIE] ?? ''));
        if (!$data) {
            Http::redirect('/prihlasenie');
        }
        return (string) $data['email'];
    }

    public function codeForm(string $error = ''): void
    {
        $email = $this->pendingEmail();
        View::show('auth/code', [
            'title' => 'Zadajte kód',
            'email' => $email,
            'isNew' => Auth::userByEmail($email) === null,
            'error' => $error,
            'minutes' => (int) config('limits.login_code_minutes'),
        ], 'site');
    }

    public function verify(): void
    {
        $email = $this->pendingEmail();
        if (!RateLimiter::allow('verify-ip:' . Http::ip(), 40, 3600)) {
            $this->codeForm('Priveľa pokusov. Skús to znova o hodinu.');
            return;
        }
        $user = Auth::userByEmail($email);
        if (!$user && !Http::input('terms')) {
            $this->codeForm('Na vytvorenie účtu treba súhlasiť s obchodnými podmienkami.');
            return;
        }
        if (!Auth::verifyCode($email, Http::str('code', 12))) {
            $this->codeForm('Kód nesedí alebo už neplatí. Skontroluj ho, prípadne si nechaj poslať nový.');
            return;
        }
        $user ??= Auth::createUser($email);
        Http::clearCookie(self::LOGIN_COOKIE);

        if (!Auth::hasFreeDeviceSlot((int) $user['id'])) {
            Http::setCookie(self::PENDING_COOKIE, Signer::pack(['uid' => (int) $user['id']], 900), 900);
            Http::redirect('/prihlasenie/zariadenia');
        }
        Auth::signIn($user);
        Http::redirect('/katalog');
    }

    private function pendingUserId(): int
    {
        $data = Signer::unpack((string) ($_COOKIE[self::PENDING_COOKIE] ?? ''));
        if (!$data) {
            Http::redirect('/prihlasenie');
        }
        return (int) $data['uid'];
    }

    /** Účet je už prihlásený na maximálnom počte zariadení: vyber, ktoré odhlásiť. */
    public function deviceLimit(): void
    {
        $userId = $this->pendingUserId();
        View::show('auth/devices', [
            'title' => 'Priveľa zariadení',
            'devices' => Auth::devices($userId),
            'limit' => (int) config('limits.devices'),
        ], 'site');
    }

    public function replaceDevice(): void
    {
        $userId = $this->pendingUserId();
        db()->run('DELETE FROM devices WHERE id = ? AND user_id = ?', [Http::int('device'), $userId]);
        if (!Auth::hasFreeDeviceSlot($userId)) {
            Http::redirect('/prihlasenie/zariadenia');
        }
        Http::clearCookie(self::PENDING_COOKIE);
        Auth::signIn(db()->one('SELECT * FROM users WHERE id = ?', [$userId]));
        Http::flash('Hotovo, toto zariadenie je prihlásené.');
        Http::redirect('/katalog');
    }

    public function logout(): void
    {
        Auth::signOut();
        Http::redirect('/');
    }
}
