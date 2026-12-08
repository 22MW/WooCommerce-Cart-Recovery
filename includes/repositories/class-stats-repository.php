<?php
defined( 'ABSPATH' ) || exit;

/**
 * Store archived recovery statistics outside operational cart rows.
 */
final class WCCR_Stats_Repository {
	private const OPTION_KEY = 'wccr_archived_stats';

	/**
	 * Return archived counters.
	 *
	 * @return array<string, float|int>
	 */
	public function get(): array {
		$defaults = array(
			'abandoned'   => 0,
			'clicked'     => 0,
			'recovered'   => 0,
			'revenue'     => 0.0,
			'emails_sent' => 0,
		);

		$stats = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $stats ) ) {
			return $defaults;
		}

		return wp_parse_args( $stats, $defaults );
	}

	/**
	 * Archive metrics for a deleted operational recovery row.
	 *
	 * @param array<string, mixed> $cart Recovery row.
	 */
	public function archive_cart_metrics( array $cart, int $sent_emails ): void {
		$this->archive_batch( array( $cart ), $sent_emails );
	}

	/**
	 * Archive the metrics of several recovery rows with a single option write.
	 *
	 * @param array<int, array<string, mixed>> $carts       Recovery rows.
	 * @param int                              $sent_emails Emails sent by all of them.
	 */
	public function archive_batch( array $carts, int $sent_emails ): void {
		$stats = $this->get();

		foreach ( $carts as $cart ) {
			$status = (string) ( $cart['status'] ?? '' );

			if ( 'abandoned' === $status ) {
				$stats['abandoned'] = (int) $stats['abandoned'] + 1;
			}

			if ( ! empty( $cart['clicked_at_gmt'] ) ) {
				$stats['clicked'] = (int) $stats['clicked'] + 1;
			}

			if ( 'recovered' === $status ) {
				$stats['recovered'] = (int) $stats['recovered'] + 1;
				// Same rule as the live figure: the amount paid, or the cart total on old rows.
				$stats['revenue']   = (float) $stats['revenue'] + (float) ( $cart['recovered_total'] ?? $cart['cart_total'] ?? 0 );
			}
		}

		$stats['emails_sent'] = (int) $stats['emails_sent'] + $sent_emails;

		update_option( self::OPTION_KEY, $stats, false );
	}
}
