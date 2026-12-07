<?php

namespace App\Http\Controllers;

use App\Commerce\Models\Category;
use App\Commerce\Models\Order;
use App\Commerce\Models\Product;
use App\Commerce\Online\Cart;
use App\Commerce\Online\CartException;
use App\Commerce\Online\Catalog;
use App\Commerce\Online\Gateway;
use App\Commerce\Online\GatewayException;
use App\Commerce\Online\Gateways;
use App\Commerce\Online\Orders;
use App\Commerce\Online\Storefront;
use App\Models\Page;
use App\Models\Setting;
use App\Site\Permalinks;
use App\Site\SiteContext;
use App\Site\SiteResponder;
use App\Templates\DemoShop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Boutique en ligne du site public. Pages (appelées par PublicPageController pour les adresses
 * /boutique…, /panier, /commande…) et actions : panier, commande, paiement, notifications des
 * passerelles. Tout est fermé (404) tant que la vente en ligne n'est pas ouverte.
 */
class StorefrontController extends Controller
{
    private const SORTS = ['recent', 'price_asc', 'price_desc', 'name'];

    /** Page de la boutique pour ces segments d'adresse, ou null si l'adresse n'est pas à elle. */
    public function page(array $segments, string $locale, Request $request, SiteResponder $responder): ?Response
    {
        if (! $segments || ! Storefront::open()) {
            return null;
        }
        $word = fn (string $w) => Permalinks::word($locale, $w);

        if ($segments === [$word('cart')]) {
            return $this->private($responder->respond($this->context(SiteContext::CART, $locale, ['cart' => Cart::summary()])));
        }
        if ($segments === [$word('checkout')]) {
            $summary = Cart::summary();
            if (! $summary['lines']) {
                return redirect(Permalinks::cart($locale));
            }

            return $this->private($responder->respond($this->context(SiteContext::CHECKOUT, $locale, $this->checkoutData($summary))));
        }
        if (count($segments) === 2 && $segments[0] === $word('checkout')) {
            $order = Order::query()->with('lines')->where('token', $segments[1])->first();
            if (! $order) {
                return null;
            }
            // Retour de la passerelle : le paiement est vérifié auprès d'elle, jamais cru sur parole.
            if ($request->query('paiement') === 'retour' && Gateways::get($order->payment_method)) {
                Orders::syncGateway($order);
                $order->refresh()->load('lines');
            }

            return $this->private($responder->respond($this->context(SiteContext::ORDER, $locale, [
                'order' => $order,
                'gateway' => Gateways::ready($order->payment_method) ? Gateways::get($order->payment_method) : null,
                'instructions' => Storefront::config()['manual_instructions'],
            ])));
        }
        if ($segments[0] !== $word('shop')) {
            return null;
        }
        $rest = array_slice($segments, 1);

        if ($rest === []) {
            // Une page publiée qui porte l'adresse de la boutique l'emporte (grilles de produits…).
            // (Démonstration d'un modèle : ses pages sont cherchées avant, dans son archive.)
            $page = DemoShop::active() ? null : Page::query()->where('locale', $locale)->where('slug', $segments[0])->first();
            if ($page && ($page->isPublished() || $request->user())) {
                return null;
            }

            return $responder->respond($this->listing(null, $locale, $request));
        }
        if (count($rest) === 2 && $rest[0] === $word('category')) {
            $category = Category::query()->where('slug', $rest[1])->first();

            return $category ? $responder->respond($this->listing($category, $locale, $request)) : null;
        }
        if (count($rest) === 1) {
            $product = Catalog::query()->with(['category', 'variants.media'])->where('slug', $rest[0])->first();
            if (! $product) {
                // Adresse d'une variante : la fiche de son modèle, variante choisie.
                $variant = Product::query()->active()->where('online', true)->whereNotNull('parent_id')->where('slug', $rest[0])->first();

                return $variant && Catalog::sellable($variant->id) ? redirect(Permalinks::product($variant, $locale), 301) : null;
            }

            return $responder->respond($this->context(SiteContext::PRODUCT, $locale, $this->productData($product, $request)));
        }

        return null;
    }

    private function context(string $kind, string $locale, array $shop): SiteContext
    {
        $site = new SiteContext($kind, $locale);
        $site->shop = $shop;
        $site->library = DemoShop::$library;

        return $site;
    }

    /** Ni cache partagé ni indexation : panier, commande, suivi. */
    private function private(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }

    private function listing(?Category $category, string $locale, Request $request): SiteContext
    {
        $sort = in_array($request->query('tri'), self::SORTS, true) ? $request->query('tri') : 'recent';
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $products = Catalog::listing($category, $search, $sort)->paginate(Storefront::config()['per_page'])->withQueryString();

        return $this->context(SiteContext::SHOP, $locale, [
            'category' => $category,
            'categories' => Catalog::categories(),
            'products' => $products,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    private function productData(Product $product, Request $request): array
    {
        $variants = $product->isModel() ? $product->variants->values() : collect();
        $chosen = $variants->firstWhere('id', (int) $request->query('variante'))
            ?? $variants->first(fn ($v) => Catalog::inStock($v)) ?? $variants->first();
        $related = $product->category_id
            ? Catalog::query()->where('category_id', $product->category_id)->whereKeyNot($product->id)->inRandomOrder()->limit(4)->get()
            : collect();

        return [
            'product' => $product,
            'variants' => $variants,
            'chosen' => $chosen,
            'images' => Catalog::images($product),
            'related' => $related,
        ];
    }

    private function checkoutData(array $summary): array
    {
        $config = Storefront::config();

        return [
            'cart' => $summary,
            'methods' => Storefront::deliveryMethods(),
            'pickups' => Storefront::pickupLocations(),
            'payments' => Storefront::paymentMethods(),
            'min_order' => $config['min_order'],
            'instructions' => $config['manual_instructions'],
        ];
    }

    /** Panier : ajouter, changer une quantité, retirer. Répond en JSON au script du site. */
    public function cart(Request $request)
    {
        abort_unless(Storefront::open(), 404);
        $this->speak($request);
        $data = $request->validate([
            'action' => ['required', Rule::in(['add', 'set', 'remove'])],
            'product' => ['required', 'integer'],
            'quantity' => ['nullable', 'numeric', 'min:0', 'max:'.Cart::MAX_QUANTITY],
            'locale' => ['nullable', 'string', 'max:10'],
        ]);
        $locale = $this->locale($data['locale'] ?? null);
        $message = null;
        $error = null;
        try {
            if ($data['action'] === 'remove') {
                Cart::remove((int) $data['product']);
            } else {
                $product = Catalog::sellable((int) $data['product']);
                if (! $product) {
                    throw new CartException(__('Ce produit n’est plus en vente.', [], $locale));
                }
                $quantity = (float) ($data['quantity'] ?? 1);
                if ($data['action'] === 'add') {
                    Cart::add($product, max($quantity, 0.001));
                    $message = __('« :name » ajouté au panier.', ['name' => $product->name], $locale);
                } else {
                    Cart::set($product, $quantity);
                }
            }
        } catch (CartException $e) {
            $error = $e->getMessage();
        }

        if ($request->wantsJson()) {
            return response()->json(['count' => Cart::count(), 'message' => $error ?? $message, 'error' => (bool) $error, 'cart' => Permalinks::cart($locale), 'link' => __('Voir le panier', [], $locale)], $error ? 422 : 200);
        }

        return ($data['action'] === 'add' && ! $error ? redirect(Permalinks::cart($locale)) : back())
            ->with($error ? 'shop_error' : 'shop_status', $error ?? $message);
    }

    /** Passe la commande, puis envoie le client payer en ligne ou vers sa page de suivi. */
    public function checkout(Request $request)
    {
        abort_unless(Storefront::open(), 404);
        $this->speak($request);
        $data = $request->validate([
            'locale' => ['nullable', 'string', 'max:10'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required_without:phone', 'nullable', 'email', 'max:190'],
            'phone' => ['required_without:email', 'nullable', 'string', 'max:40', 'regex:/^[0-9 +().-]{6,40}$/'],
            // « m0 » : méthode de livraison n° 0 ; « p3 » : retrait au magasin n° 3.
            'delivery_choice' => ['required', 'string', 'regex:/^[mp][0-9]{1,9}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'size:2'],
            'note' => ['nullable', 'string', 'max:1000'],
            'payment' => ['required', 'string', 'max:20'],
            'website' => ['nullable', 'max:0'], // piège à robots
        ]);
        $locale = $this->locale($data['locale'] ?? null);
        $choice = (int) substr($data['delivery_choice'], 1);
        $data += $data['delivery_choice'][0] === 'p'
            ? ['delivery' => Order::PICKUP, 'pickup' => $choice]
            : ['delivery' => Order::DELIVERY, 'method' => $choice];
        try {
            $order = Orders::place($data, $locale);
        } catch (CartException $e) {
            return back()->withInput()->with('shop_error', $e->getMessage());
        }

        return Gateways::get($order->payment_method) ? $this->startPayment($order) : redirect(Permalinks::order($order));
    }

    /** Relance le paiement en ligne d'une commande non payée (page de suivi). */
    public function pay(string $token)
    {
        $order = Order::query()->where('token', $token)->firstOrFail();
        abort_unless(Gateways::get($order->payment_method), 404);
        if ($order->isPaid() || $order->status === Order::CANCELLED) {
            return redirect(Permalinks::order($order));
        }

        return $this->startPayment($order);
    }

    private function startPayment(Order $order)
    {
        $gateway = Gateways::get($order->payment_method);
        if (! Gateways::ready($gateway->key())) {
            return redirect(Permalinks::order($order))->with('shop_error', __('Le paiement en ligne est indisponible pour le moment.', [], $order->locale));
        }
        $return = Permalinks::order($order).'?paiement=retour';
        try {
            return redirect()->away($gateway->start($order, Gateways::config($gateway->key()), $return, route('shop.webhook', $gateway->key())));
        } catch (GatewayException $e) {
            return redirect(Permalinks::order($order))->with('shop_error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::warning('Boutique : passerelle injoignable', ['order' => $order->number, 'gateway' => $gateway->key(), 'error' => $e->getMessage()]);

            return redirect(Permalinks::order($order))->with('shop_error', __('Le paiement en ligne n’a pas pu démarrer. Réessayez ou choisissez un autre moyen de paiement.', [], $order->locale));
        }
    }

    /**
     * Notification d'une passerelle : on n'y lit que la référence, puis on demande l'état du
     * paiement à la passerelle elle-même (une notification forgée ne paie rien).
     */
    public function webhook(Request $request, string $gateway)
    {
        $handler = Gateways::get($gateway);
        abort_unless($handler && Gateways::ready($gateway), 404);
        $reference = $handler->reference($request);
        $order = $reference ? Order::query()->where('payment_method', $gateway)->where('payment_reference', $reference)->first() : null;
        if ($order) {
            $state = Orders::syncGateway($order);

            return response()->json(['received' => true, 'paid' => $state === Gateway::PAID]);
        }

        return response()->json(['received' => true]);
    }

    /** Messages et erreurs du panier et de la commande : dans la langue de la page, pas dans celle du navigateur. */
    private function speak(Request $request): void
    {
        $locale = $request->input('locale');
        app()->setLocale($this->locale(is_string($locale) ? $locale : null));
    }

    private function locale(?string $locale): string
    {
        $locales = (array) Setting::read('locales', ['fr']);

        return in_array($locale, $locales, true) ? $locale : Permalinks::defaultLocale();
    }
}
