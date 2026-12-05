<?php
/**
 * Block markup of the monthly post: a heading per release note, followed by its content.
 *
 * @var list<\Manueo\Releasarium\Model\ReleaseNote> $notes
 */

declare(strict_types=1);

defined('ABSPATH') || exit;
?>
<?php foreach ($notes as $note): ?>
<!-- wp:heading --><h2 class="wp-block-heading"><?php echo esc_html($note->title); ?></h2><!-- /wp:heading -->
<?php echo wp_kses_post($note->content); ?>
<?php endforeach; ?>