<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\Domain;
use App\Models\Invoice;
use App\Models\ModuleAction;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductPricing;
use App\Models\Server;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessibilityComplianceTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_admin_and_client_pages_have_accessible_structure_and_names(): void
    {
        [$admin, $client, $service, $invoice, $domain, $ticket, $order] = $this->seedAccessibilityFixtures();

        $pages = [
            'admin dashboard' => [$admin, route('admin.dashboard')],
            'admin order detail' => [$admin, route('admin.orders.show', $order)],
            'admin invoice detail' => [$admin, route('admin.invoices.show', $invoice)],
            'admin ticket queue' => [$admin, route('admin.tickets.index')],
            'admin ticket detail' => [$admin, route('admin.tickets.show', $ticket)],
            'admin settings' => [$admin, route('admin.settings')],
            'admin marketplace' => [$admin, route('admin.module-marketplace.index')],
            'client dashboard' => [$client, route('dashboard')],
            'client service detail' => [$client, route('client.services.show', $service)],
            'client invoice detail' => [$client, route('client.invoices.show', $invoice)],
            'client ticket detail' => [$client, route('client.tickets.show', $ticket)],
            'client domain dns' => [$client, route('client.domains.dns', $domain)],
            'client api tokens' => [$client, route('client.api-tokens.index')],
            'client sub-accounts' => [$client, route('client.sub-accounts.index')],
        ];

        foreach ($pages as $label => [$user, $url]) {
            $html = $this->actingAs($user)->get($url)->assertOk()->getContent();
            $this->writeAccessibilityArtifact($label, $html);

            $dom = $this->loadHtml($html);
            $xpath = new DOMXPath($dom);

            $this->assertNotSame('', trim((string) $dom->getElementsByTagName('title')->item(0)?->textContent), "{$label} must have a document title.");
            $this->assertSame(1, $xpath->query('//main')->length, "{$label} must expose one main landmark.");
            $this->assertGreaterThanOrEqual(1, $xpath->query('//nav')->length, "{$label} must expose navigation landmarks.");
            $this->assertGreaterThanOrEqual(1, $xpath->query('//h1[normalize-space()]')->length, "{$label} must expose a visible h1.");

            $emptyHeadings = $this->emptyHeadings($xpath);
            $unnamedControls = $this->unnamedInteractiveControls($xpath);
            $unlabeledFields = $this->formControlsWithoutLabels($xpath);

            $this->assertEmpty($emptyHeadings, "{$label} has empty headings: ".implode(', ', $emptyHeadings));
            $this->assertEmpty($unnamedControls, "{$label} has interactive controls without accessible names: ".implode(', ', $unnamedControls));
            $this->assertEmpty($unlabeledFields, "{$label} has form controls without labels: ".implode(', ', $unlabeledFields));
        }
    }

    public function test_keyboard_focus_and_contrast_guardrails_are_present(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $js = file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString(':focus-visible', $css);
        $this->assertStringContainsString('prefers-contrast: more', $css);
        $this->assertStringContainsString("Escape", $js);
        $this->assertStringContainsString('firstFocusable.focus', $js);
    }

    public function test_rendered_core_pages_do_not_introduce_keyboard_traps_or_inline_handlers(): void
    {
        [$admin, $client, $service, $invoice, $domain, $ticket, $order] = $this->seedAccessibilityFixtures();

        $pages = [
            [$admin, route('admin.orders.show', $order)],
            [$admin, route('admin.invoices.show', $invoice)],
            [$admin, route('admin.tickets.show', $ticket)],
            [$client, route('client.services.show', $service)],
            [$client, route('client.invoices.show', $invoice)],
            [$client, route('client.domains.dns', $domain)],
        ];

        foreach ($pages as [$user, $url]) {
            $html = $this->actingAs($user)->get($url)->assertOk()->getContent();

            $this->assertStringNotContainsString('tabindex="1"', $html, "{$url} must not force a positive tab order.");
            $this->assertStringNotContainsString('tabindex="2"', $html, "{$url} must not force a positive tab order.");
            $this->assertStringNotContainsString('onclick=', $html, "{$url} must not use inline click handlers.");
            $this->assertStringNotContainsString('onsubmit=', $html, "{$url} must not use inline submit handlers.");
            $this->assertStringNotContainsString('javascript:', $html, "{$url} must not use JavaScript URLs.");
        }
    }

    private function loadHtml(string $html): DOMDocument
    {
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $dom;
    }

    private function writeAccessibilityArtifact(string $label, string $html): void
    {
        $directory = storage_path('framework/testing/accessibility');

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $fileName = preg_replace('/[^a-z0-9]+/', '-', strtolower($label));
        file_put_contents("{$directory}/{$fileName}.html", $html);
    }

    private function emptyHeadings(DOMXPath $xpath): array
    {
        $failures = [];

        foreach ($xpath->query('//h1|//h2|//h3|//h4|//h5|//h6') as $heading) {
            if ($heading instanceof DOMElement && ! $this->isHidden($heading) && trim($heading->textContent) === '') {
                $failures[] = $this->describeElement($heading);
            }
        }

        return $failures;
    }

    private function unnamedInteractiveControls(DOMXPath $xpath): array
    {
        $failures = [];

        foreach ($xpath->query('//a[@href]|//button') as $element) {
            if (! $element instanceof DOMElement || $this->isHidden($element)) {
                continue;
            }

            if (trim($this->accessibleName($element, $xpath)) === '') {
                $failures[] = $this->describeElement($element);
            }
        }

        return $failures;
    }

    private function formControlsWithoutLabels(DOMXPath $xpath): array
    {
        $failures = [];

        foreach ($xpath->query('//input|//select|//textarea') as $element) {
            if (! $element instanceof DOMElement || $this->isHidden($element)) {
                continue;
            }

            $type = strtolower($element->getAttribute('type'));
            if (in_array($type, ['hidden', 'submit', 'button'], true) || $element->hasAttribute('disabled')) {
                continue;
            }

            if (trim($this->accessibleName($element, $xpath)) === '') {
                $failures[] = $this->describeElement($element);
            }
        }

        return $failures;
    }

    private function accessibleName(DOMElement $element, DOMXPath $xpath): string
    {
        foreach (['aria-label', 'title', 'alt'] as $attribute) {
            if (trim($element->getAttribute($attribute)) !== '') {
                return trim($element->getAttribute($attribute));
            }
        }

        if ($element->hasAttribute('aria-labelledby')) {
            $parts = [];
            foreach (preg_split('/\s+/', trim($element->getAttribute('aria-labelledby'))) as $id) {
                $node = $xpath->query("//*[@id='{$id}']")->item(0);
                if ($node) {
                    $parts[] = trim($node->textContent);
                }
            }

            if ($parts !== []) {
                return trim(implode(' ', $parts));
            }
        }

        if ($element->hasAttribute('id')) {
            $id = $element->getAttribute('id');
            $label = $xpath->query("//label[@for='{$id}']")->item(0);
            if ($label) {
                return trim($label->textContent);
            }
        }

        for ($parent = $element->parentNode; $parent instanceof DOMElement; $parent = $parent->parentNode) {
            if (strtolower($parent->tagName) === 'label') {
                return trim($parent->textContent);
            }
        }

        if (in_array(strtolower($element->tagName), ['a', 'button'], true)) {
            return trim($element->textContent);
        }

        return '';
    }

    private function isHidden(DOMElement $element): bool
    {
        for ($node = $element; $node instanceof DOMElement; $node = $node->parentNode) {
            $classes = preg_split('/\s+/', $node->getAttribute('class'));

            if ($node->getAttribute('aria-hidden') === 'true' || in_array('hidden', $classes, true)) {
                return true;
            }
        }

        return false;
    }

    private function describeElement(DOMElement $element): string
    {
        $attributes = [];

        foreach (['id', 'name', 'type', 'class', 'href'] as $attribute) {
            if ($element->hasAttribute($attribute)) {
                $attributes[] = "{$attribute}=\"{$element->getAttribute($attribute)}\"";
            }
        }

        return '<'.$element->tagName.($attributes === [] ? '' : ' '.implode(' ', $attributes)).'>';
    }

    private function seedAccessibilityFixtures(): array
    {
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);

        $admin = User::factory()->create([
            'name' => 'Accessibility Admin',
            'email' => 'accessibility-admin@example.test',
        ]);
        $admin->assignRole('super-admin');

        $client = User::factory()->create([
            'name' => 'Accessibility Client',
            'email' => 'accessibility-client@example.test',
            'referral_code' => 'ACCESS42',
        ]);
        $client->assignRole('client');

        $product = Product::create([
            'name' => 'Accessible Hosting',
            'type' => 'hosting',
            'description' => 'Accessibility audit hosting plan.',
            'pricing_type' => 'recurring',
            'require_domain' => true,
            'auto_setup' => 'payment',
            'is_active' => true,
            'whm_package' => 'accessible_basic',
        ]);
        ProductPricing::create([
            'product_id' => $product->id,
            'currency_code' => 'USD',
            'setup_fee' => 0,
            'monthly' => 25,
            'quarterly' => 75,
            'semi_annually' => 150,
            'annually' => 250,
            'biennially' => 500,
            'triennially' => 750,
        ]);
        ProductPricing::create([
            'product_id' => Product::create([
                'name' => 'Accessible Hosting Plus',
                'type' => 'hosting',
                'description' => 'Accessibility audit upgrade plan.',
                'pricing_type' => 'recurring',
                'require_domain' => true,
                'auto_setup' => 'payment',
                'is_active' => true,
                'whm_package' => 'accessible_plus',
            ])->id,
            'currency_code' => 'USD',
            'setup_fee' => 0,
            'monthly' => 45,
            'quarterly' => 135,
            'semi_annually' => 270,
            'annually' => 450,
            'biennially' => 900,
            'triennially' => 1350,
        ]);

        $server = Server::create([
            'name' => 'Accessible cPanel',
            'hostname' => 'mockhost.accessible.local',
            'ip_address' => '198.51.100.35',
            'type' => 'cpanel',
            'username' => 'root',
            'api_token' => Crypt::encryptString('mock-token'),
            'max_accounts' => 100,
            'active_accounts' => 1,
            'status' => 'active',
        ]);

        $service = ClientService::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'server_id' => $server->id,
            'username' => 'accessible',
            'password' => Crypt::encryptString('secret'),
            'domain' => 'accessible-client.test',
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 25,
            'next_due_date' => now()->addMonth()->toDateString(),
        ]);
        ModuleAction::create([
            'client_service_id' => $service->id,
            'user_id' => $admin->id,
            'action' => 'provision',
            'status' => ModuleAction::STATUS_FAILED,
            'source' => 'admin',
            'last_error' => 'Mock provider timeout during accessibility acceptance.',
            'payload' => ['domain' => 'accessible-client.test'],
            'last_attempted_at' => now(),
        ]);

        $invoice = Invoice::create([
            'user_id' => $client->id,
            'invoice_number' => 'INV-ACCESSIBILITY-001',
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);
        $invoice->items()->create([
            'description' => 'Accessible Hosting - accessible-client.test',
            'amount' => 25,
        ]);

        $domain = Domain::create([
            'user_id' => $client->id,
            'domain_name' => 'accessible-client.test',
            'registrar' => 'namecheap',
            'status' => 'active',
            'registration_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
            'auto_renew' => true,
            'nameservers' => ['ns1.example.test', 'ns2.example.test'],
            'dns_records' => [
                ['type' => 'A', 'host' => '@', 'value' => '198.51.100.35', 'ttl' => 1800],
            ],
            'recurring_amount' => 12,
        ]);

        $ticket = Ticket::create([
            'user_id' => $client->id,
            'department' => 'technical',
            'subject' => 'Accessibility ticket',
            'status' => 'open',
            'priority' => 'medium',
            'first_response_due_at' => now()->addHours(12),
            'resolution_due_at' => now()->addHours(48),
            'sla_status' => 'pending',
        ]);
        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $client->id,
            'message' => 'Initial accessibility audit ticket message.',
        ]);

        $order = Order::create([
            'order_number' => 'ORD-ACCESSIBILITY-001',
            'user_id' => $client->id,
            'product_id' => $product->id,
            'client_service_id' => $service->id,
            'invoice_id' => $invoice->id,
            'status' => Order::STATUS_PENDING_PAYMENT,
            'total_amount' => 25,
            'ip_address' => '127.0.0.1',
        ]);

        return [$admin, $client, $service, $invoice, $domain, $ticket, $order];
    }
}
