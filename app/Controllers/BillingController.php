<?php

namespace App\Controllers;

use App\Core\App;
use App\Core\Http;
use App\Core\View;
use App\Services\Billing;
use App\Services\Entitlements;

/** Platby: presmerovanie na Stripe, návrat z platby a príjem udalostí (webhook). */
final class BillingController
{
    private function requireReady(): void
    {
        if (!Billing::enabled()) {
            Http::flash('Platby ešte nie sú zapnuté.', 'error');
            Http::redirect('/cennik');
        }
        if (!Http::input('consent')) {
            Http::flash('Na objednávku treba zaškrtnúť súhlas s obchodnými podmienkami.', 'error');
            Http::redirect('/cennik');
        }
        db()->update('users', ['checkout_consent_at' => now()], 'id = ?', [(int) App::$user['id']]);
    }

    private function toStripe(callable $makeUrl): never
    {
        try {
            $url = $makeUrl();
        } catch (\Throwable $error) {
            error_log('Stripe checkout failed: ' . $error->getMessage());
            $url = null;
        }
        if (!$url) {
            Http::flash('Platbu sa nepodarilo otvoriť. Skúste to o chvíľu znova.', 'error');
            Http::redirect('/cennik');
        }
        Http::redirect($url);
    }

    public function subscribe(): void
    {
        $this->requireReady();
        $plan = Http::str('plan', 30);
        $interval = Http::str('interval', 5) === 'year' ? 'year' : 'month';
        if (Entitlements::subscription((int) App::$user['id'])) {
            Http::flash('Predplatné už máte. Zmeniť ho môžete v správe predplatného.');
            Http::redirect('/ucet');
        }
        $this->toStripe(fn () => Billing::subscriptionCheckoutUrl(App::$user, $plan, $interval));
    }

    public function buyPack(): void
    {
        $this->requireReady();
        $this->toStripe(fn () => Billing::packCheckoutUrl(App::$user, Http::str('pack', 30)));
    }

    public function portal(): void
    {
        if (!Billing::enabled()) {
            Http::redirect('/ucet');
        }
        $this->toStripe(fn () => Billing::portalUrl(App::$user));
    }

    /** Návrat zo Stripe po zaplatení. */
    public function done(): void
    {
        $sessionId = Http::query('session_id');
        if ($sessionId !== '' && Billing::enabled()) {
            try {
                Billing::syncCheckout($sessionId, (int) App::$user['id']);
            } catch (\Throwable $error) {
                error_log('Stripe sync failed: ' . $error->getMessage());
            }
        }
        View::show('billing/done', ['title' => 'Ďakujeme', 'state' => Entitlements::state((int) App::$user['id'])]);
    }

    /** Udalosti zo Stripe. Prijme sa len požiadavka s platným podpisom. */
    public function webhook(): void
    {
        $payload = (string) file_get_contents('php://input');
        try {
            $event = \Stripe\Webhook::constructEvent($payload, (string) ($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? ''), (string) config('stripe.webhook_secret'));
        } catch (\Throwable $error) {
            Http::jsonResponse(['error' => 'Neplatný podpis.'], 400);
        }
        Billing::handleEvent($event->toArray());
        Http::jsonResponse(['received' => true]);
    }
}
