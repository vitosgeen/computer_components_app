<?php

namespace Tests\Feature\Prices;

use App\Models\Cpu;
use App\Services\Builder\PartPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OffersOnPageTest extends TestCase
{
    use RefreshDatabase;

    private Cpu $cpu;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Http::preventStrayRequests();
        config(['themes.frontend' => 'computer_components', 'shops.ebay.client_id' => 'id', 'shops.ebay.client_secret' => 'secret']);
        $this->cpu = Cpu::forceCreate(['key' => 'a', 'brand' => 'AMD', 'model' => '5600', 'name' => 'Ryzen 5 5600', 'socket' => 'AM4']);
    }

    public function test_the_page_asks_for_offers_only_when_there_are_keys(): void
    {
        $this->get(PartPage::url($this->cpu))->assertOk()->assertSee('Offers on eBay')
            ->assertSee('data-offers="'.url("/processors/{$this->cpu->id}/offers").'"', false)->assertSee('js/offers.js');
        Http::assertNothingSent();
        config(['shops.ebay.client_id' => null]);
        $this->get(PartPage::url($this->cpu))->assertOk()->assertDontSee('eBay')->assertDontSee('offers.js');
    }

    public function test_offers(): void
    {
        $item = fn (string $title, string $price, ?string $shipping) => ['title' => $title, 'itemWebUrl' => 'https://ebay.test/'.$price,
            'price' => ['value' => $price, 'currency' => 'USD'],
            'shippingOptions' => $shipping === null ? [] : [['shippingCost' => ['value' => $shipping, 'currency' => 'USD']]]];
        $this->answer(Http::response(['itemSummaries' => [
            $item('AMD Ryzen 5 5600 "Processor"', '1100.50', '0.00'), $item('AMD Ryzen 5 5600 CPU', '1090.00', '12.99'), $item('Ryzen 5 5600 New', '1000.00', null),
        ]]));
        $this->offers()->assertOk()->assertHeader('X-Robots-Tag', 'noindex')
            ->assertSeeInOrder(['https://ebay.test/1100.50', 'AMD Ryzen 5 5600 "Processor"', '$1,100.50', 'Free shipping', '$1,090.00', '+ $12.99 shipping', '$1,000.00', 'Shipping cost on eBay'])
            ->assertSee('_nkw=AMD%20Ryzen%205%205600"', false);
    }

    public function test_no_offers_and_no_answer(): void
    {
        $this->answer(Http::sequence()->push(['total' => 0])->push(['total' => 0])->push([], 500));
        $this->offers()->assertOk()->assertSee('We found no new one on eBay');
        Cache::forget("ebay-offers-2-cpu-{$this->cpu->id}");
        $this->offers()->assertOk()->assertSee('eBay does not answer now')->assertSee('Search eBay yourself');
        $sent = count(Http::recorded());
        $this->offers()->assertOk()->assertSee('eBay does not answer now');
        Http::assertSentCount($sent); // it rests for a minute
        Cache::put("ebay-offers-2-cpu-{$this->cpu->id}", []);
        $this->offers()->assertSee('We found no new one'); // what is known is shown meanwhile
        $this->get('/processors/999999/offers')->assertNotFound();
    }

    private function offers()
    {
        return $this->get("/processors/{$this->cpu->id}/offers");
    }

    private function answer($answer): void
    {
        Http::fake(['*/token' => Http::response(['access_token' => 'token', 'expires_in' => 7200]), '*item_summary*' => $answer]);
    }
}
