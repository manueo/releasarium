<?php
/**
 * Block markup of the intro above the list in the monthly post: one paragraph block.
 *
 * @var string $intro The intro with its placeholders already replaced.
 */

declare(strict_types=1);

defined('ABSPATH') || exit;
?>
<!-- wp:paragraph --><p><?php echo esc_html($intro); ?></p><!-- /wp:paragraph -->
