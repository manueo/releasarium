<?php
/**
 * Block markup of the list in the monthly post: one group block with a heading per
 * release note, followed by its content.
 *
 * @var list<\Manueo\Releasarium\Model\ReleaseNote> $notes
 */

declare(strict_types=1);

defined('ABSPATH') || exit;
?>
<!-- wp:group {"metadata":{"name":"Release notes"},"className":"releasarium-notes","lock":{"move":true,"remove":true},"templateLock":"all"} -->
<div class="wp-block-group releasarium-notes">
<?php foreach ($notes as $note): ?>
<!-- wp:heading --><h2 class="wp-block-heading"><?php echo esc_html($note->title); ?></h2><!-- /wp:heading -->
<?php echo wp_kses_post($note->content); ?>
<?php endforeach; ?>
</div>
<!-- /wp:group -->
