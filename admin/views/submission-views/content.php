<?php
/**
 * Template admin/views/submission-views/content.php
 *
 * @package Forminator
 */

// Without the Views add-on, show how to get it.
if ( has_action( 'forminator_submission_views_content' ) ) {
	do_action( 'forminator_submission_views_content' );
} else {
	$this->template( 'submission-views/content-empty' );
}
