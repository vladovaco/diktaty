<?php

namespace App\Services;

use App\Core\Mailer;
use Stripe\StripeClient;

/** Platby cez Stripe: predplatné, jednorazové kredity, zákaznícky portál a spracovanie udalostí. */
final class Billing
{
    public static function enabled(): bool
    {
        return (string) config('stripe.secret_key') !== '';
    }

    private static function stripe(): StripeClient
    {
        return new StripeClient((string) config('stripe.secret_key'));
    }

    /** Spoločné údaje pre Checkout: zákazník, návratové adresy, jazyk. */
    private static function checkoutBase(array $user): array
    {
        $base = [
            'success_url' => absolute_url('/platba/hotovo?session_id={CHECKOUT_SESSION_ID}'),
            'cancel_url' => absolute_url('/cennik'),
            'client_reference_id' => (string) $user['id'],
            'locale' => 'sk',
        ];
        if (!empty($user['stripe_customer_id'])) {
            $base['customer'] = $user['stripe_customer_id'];
        } else {
            $base['customer_email'] = $user['email'];
        }
        return $base;
    }

    /** Adresa platobnej stránky pre predplatné, alebo null, ak balíček nemá v konfigurácii cenu. */
    public static function subscriptionCheckoutUrl(array $user, string $planKey, string $interval): ?string
    {
        $priceId = (string) config("plans.{$planKey}.stripe_price_{$interval}", '');
        if ($priceId === '') {
            return null;
        }
        $metadata = ['user_id' => (string) $user['id'], 'plan' => $planKey];
        $session = self::stripe()->checkout->sessions->create(self::checkoutBase($user) + [
            'mode' => 'subscription',
            'line_items' => [['price' => $priceId, 'quantity' => 1]],
            'metadata' => $metadata,
            'subscription_data' => ['metadata' => $metadata],
        ]);
        return $session->url;
    }

    public static function packCheckoutUrl(array $user, string $packKey): ?string
    {
        $priceId = (string) config("packs.{$packKey}.stripe_price", '');
        if ($priceId === '') {
            return null;
        }
        $session = self::stripe()->checkout->sessions->create(self::checkoutBase($user) + [
            'mode' => 'payment',
            'line_items' => [['price' => $priceId, 'quantity' => 1]],
            'metadata' => ['user_id' => (string) $user['id'], 'pack' => $packKey],
        ]);
        return $session->url;
    }

    /** Stránka Stripe, kde si zákazník zmení kartu, balíček alebo zruší predplatné. */
    public static function portalUrl(array $user): ?string
    {
        if (empty($user['stripe_customer_id'])) {
            return null;
        }
        return self::stripe()->billingPortal->sessions->create([
            'customer' => $user['stripe_customer_id'],
            'return_url' => absolute_url('/ucet'),
        ])->url;
    }

    /** Zruší bežiace predplatné (pri vymazaní účtu). */
    public static function cancelSubscriptions(int $userId): void
    {
        if (!self::enabled()) {
            return;
        }
        foreach (db()->all("SELECT stripe_subscription_id FROM subscriptions WHERE user_id = ? AND status <> 'canceled'", [$userId]) as $row) {
            try {
                self::stripe()->subscriptions->cancel($row['stripe_subscription_id']);
            } catch (\Throwable $error) {
                error_log('Stripe cancel failed: ' . $error->getMessage());
            }
        }
    }

    /** Po návrate z platby: načíta výsledok priamo zo Stripe, aby sa nečakalo na webhook. */
    public static function syncCheckout(string $sessionId, int $userId): void
    {
        $session = self::stripe()->checkout->sessions->retrieve($sessionId, ['expand' => ['subscription']]);
        if ((int) $session->client_reference_id !== $userId) {
            return;
        }
        $data = $session->toArray();
        self::onCheckoutCompleted($data, sendMail: false);
        if (is_array($data['subscription'] ?? null)) {
            self::onSubscriptionChanged($data['subscription']);
        }
    }

    /**
     * Spracuje overenú udalosť zo Stripe. Každá udalosť sa započíta len raz.
     * @param array $event udalosť ako pole (id, type, data.object)
     */
    public static function handleEvent(array $event): void
    {
        $inserted = db()->run(
            'INSERT IGNORE INTO stripe_events (id, type, received_at) VALUES (?, ?, ?)',
            [(string) $event['id'], (string) $event['type'], now()],
        )->rowCount();
        if ($inserted === 0) {
            return;
        }
        $object = $event['data']['object'] ?? [];
        match ($event['type']) {
            'checkout.session.completed' => self::onCheckoutCompleted($object, sendMail: true),
            'customer.subscription.created', 'customer.subscription.updated', 'customer.subscription.deleted' => self::onSubscriptionChanged($object),
            default => null,
        };
    }

    private static function onCheckoutCompleted(array $session, bool $sendMail): void
    {
        $userId = (int) ($session['client_reference_id'] ?? 0);
        $user = db()->one('SELECT * FROM users WHERE id = ?', [$userId]);
        if (!$user) {
            return;
        }
        $customerId = is_array($session['customer'] ?? null) ? $session['customer']['id'] : ($session['customer'] ?? null);
        if ($customerId) {
            db()->update('users', ['stripe_customer_id' => $customerId], 'id = ?', [$userId]);
        }

        $what = '';
        if (($session['mode'] ?? '') === 'payment' && ($session['payment_status'] ?? '') === 'paid') {
            $pack = config('packs.' . ($session['metadata']['pack'] ?? ''));
            if ($pack) {
                // Jedinečný odkaz na platbu zabráni dvojitému pripísaniu.
                db()->run(
                    "INSERT IGNORE INTO credits (user_id, delta, reason, ref, created_at) VALUES (?, ?, 'purchase', ?, ?)",
                    [$userId, (int) $pack['credits'], (string) $session['id'], now()],
                );
                $what = $pack['name'];
            }
        } elseif (($session['mode'] ?? '') === 'subscription') {
            $what = 'predplatné ' . (config('plans.' . ($session['metadata']['plan'] ?? '') . '.name') ?? '');
        }
        if ($sendMail && $what !== '') {
            self::sendConfirmation($user['email'], $what, (int) ($session['amount_total'] ?? 0));
        }
    }

    private static function onSubscriptionChanged(array $subscription): void
    {
        $userId = (int) ($subscription['metadata']['user_id'] ?? 0);
        if (!$userId) {
            $customerId = is_array($subscription['customer'] ?? null) ? $subscription['customer']['id'] : ($subscription['customer'] ?? '');
            $userId = (int) db()->value('SELECT id FROM users WHERE stripe_customer_id = ?', [(string) $customerId]);
        }
        if (!$userId || !db()->value('SELECT 1 FROM users WHERE id = ?', [$userId])) {
            return;
        }

        $item = $subscription['items']['data'][0] ?? [];
        $priceId = (string) ($item['price']['id'] ?? '');
        [$plan, $interval] = self::planForPrice($priceId) ?? [(string) ($subscription['metadata']['plan'] ?? ''), 'month'];
        // Koniec obdobia je v novších verziách API na položke predplatného, v starších priamo na predplatnom.
        $periodEnd = $item['current_period_end'] ?? $subscription['current_period_end'] ?? null;

        $fields = [
            'user_id' => $userId,
            'plan' => $plan,
            'billing_interval' => $interval,
            'status' => (string) $subscription['status'],
            'current_period_end' => $periodEnd ? date('Y-m-d H:i:s', (int) $periodEnd) : null,
            'cancel_at_period_end' => !empty($subscription['cancel_at_period_end']) || !empty($subscription['cancel_at']) ? 1 : 0,
            'updated_at' => now(),
        ];
        $existing = db()->value('SELECT id FROM subscriptions WHERE stripe_subscription_id = ?', [(string) $subscription['id']]);
        if ($existing) {
            db()->update('subscriptions', $fields, 'id = ?', [(int) $existing]);
        } else {
            db()->insert('subscriptions', $fields + ['stripe_subscription_id' => (string) $subscription['id'], 'created_at' => now()]);
        }
    }

    /** @return array{0: string, 1: string}|null kľúč balíčka a interval podľa ID ceny v Stripe */
    private static function planForPrice(string $priceId): ?array
    {
        if ($priceId === '') {
            return null;
        }
        foreach (config('plans') as $key => $plan) {
            foreach (['month', 'year'] as $interval) {
                if (($plan["stripe_price_{$interval}"] ?? '') === $priceId) {
                    return [$key, $interval];
                }
            }
        }
        return null;
    }

    /** Potvrdenie zmluvy e-mailom, ako ho sľubujú obchodné podmienky. */
    private static function sendConfirmation(string $email, string $what, int $amountCents): void
    {
        $app = config('app.name');
        $text = "Dobrý deň,\n\nďakujeme za objednávku v aplikácii {$app}.\n\n"
            . "Objednané: {$what}\n"
            . 'Zaplatené: ' . money($amountCents / 100) . " vrátane DPH\n\n"
            . "Pri objednávke ste súhlasili s obchodnými podmienkami a výslovne požiadali, aby sa služba začala poskytovať ihneď, "
            . "teda pred uplynutím 14-dňovej lehoty na odstúpenie od zmluvy. Od zmluvy môžete odstúpiť do 14 dní; "
            . "za službu poskytnutú do odstúpenia sa platí pomerná časť ceny.\n\n"
            . 'Obchodné podmienky vrátane poučenia o odstúpení a vzorového formulára: ' . absolute_url('/obchodne-podmienky') . "\n"
            . 'Predplatné spravujete a zrušíte v časti Účet: ' . absolute_url('/ucet') . "\n\n"
            . 'Otázky: ' . config('app.support_email') . "\n\n{$app}";
        Mailer::send($email, "Potvrdenie objednávky – {$app}", $text);
    }
}
