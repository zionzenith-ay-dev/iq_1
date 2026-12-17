<?php
/**
 * IQSkool — Unit tests for invite links (PL-082, includes/invite_functions.php): the product list is cleaned (known
 * products only, no repeats, chosen order kept), the chosen products come first, and the link holds only the list.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class InviteTest extends TestCase
{
    public function test_product_list_is_cleaned(): void
    {
        $this->assertSame(['techkids', 'ednet'], invite_products('techkids,EDNET,techkids,hack'));
        $this->assertSame(['resources', 'studymate'], invite_products(['resources', 'studymate', '<x>']));
        $this->assertSame(['studymate', 'mindgames'], invite_products(null), 'default');
        $this->assertSame(['studymate', 'mindgames'], invite_products('nothing,known'));
    }

    public function test_chosen_products_come_first_then_the_rest(): void
    {
        $order = invite_order(['ednet', 'techkids']);
        $this->assertSame(['ednet', 'techkids', 'studymate', 'mindgames', 'resources'], array_column($order, 'key'));
        $this->assertSame([true, true, false, false, false], array_column($order, 'priority'));
        $this->assertSame('/resource-hub', $order[4]['href']);
    }

    public function test_link_holds_only_the_product_list(): void
    {
        $url = invite_url(['mindgames', 'techkids']);
        $this->assertStringEndsWith('/invite?for=mindgames,techkids', $url);
        $this->assertStringStartsWith(config('app.url'), $url);
    }
}
