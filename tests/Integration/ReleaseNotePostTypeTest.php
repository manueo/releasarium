<?php

class PostTypeTest extends WP_UnitTestCase
{
    public function test_post_type_is_registered(): void
    {
        $this->assertTrue(post_type_exists('releasarium_note'));
    }

    public function test_notes_are_private_but_editable_and_in_the_rest_api(): void
    {
        $type = get_post_type_object('releasarium_note');

        $this->assertFalse($type->public);
        $this->assertTrue($type->show_ui);
        $this->assertTrue($type->show_in_rest);
    }

    public function test_an_admin_can_create_a_note_via_the_rest_api(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));

        $request = new WP_REST_Request('POST', '/wp/v2/releasarium_note');
        $request->set_body_params(['title' => 'mano 0.1.1', 'status' => 'publish']);
        $response = rest_do_request($request);

        $this->assertSame(201, $response->get_status());
        $this->assertSame('mano 0.1.1', get_post($response->get_data()['id'])->post_title);
    }

    public function test_a_visitor_cannot_create_a_note(): void
    {
        $request = new WP_REST_Request('POST', '/wp/v2/releasarium_note');
        $request->set_body_params(['title' => 'spam']);
        $response = rest_do_request($request);

        $this->assertSame(401, $response->get_status());
    }
}