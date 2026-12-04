<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Tests\Integration;

use Manueo\Releasarium\Model\ReleaseNotePostType;
use WP_REST_Request;
use WP_UnitTestCase;

final class ReleaseNotePostTypeTest extends WP_UnitTestCase
{
    private const string ROUTE = '/wp/v2/' . ReleaseNotePostType::NAME;

    public function test_is_registered(): void
    {
        $this->assertTrue(post_type_exists(ReleaseNotePostType::NAME));
    }

    public function test_notes_are_private_but_editable_and_in_the_rest_api(): void
    {
        $type = get_post_type_object(ReleaseNotePostType::NAME);

        $this->assertFalse($type->public);
        $this->assertTrue($type->show_ui);
        $this->assertTrue($type->show_in_rest);
    }

    public function test_an_admin_can_create_a_note_via_the_rest_api(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));

        $request = new WP_REST_Request('POST', self::ROUTE);
        $request->set_body_params(['title' => 'mano 0.1.1', 'status' => 'publish']);
        $response = rest_do_request($request);

        $this->assertSame(201, $response->get_status());
        $this->assertSame('mano 0.1.1', get_post($response->get_data()['id'])->post_title);
    }

    public function test_a_visitor_cannot_create_a_note(): void
    {
        $request = new WP_REST_Request('POST', self::ROUTE);
        $request->set_body_params(['title' => 'spam']);

        $this->assertSame(401, rest_do_request($request)->get_status());
    }
}