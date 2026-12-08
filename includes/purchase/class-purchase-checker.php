<?php
defined('ABSPATH') || exit;

/**
 * Stop recovery emails when the customer already bought.
 *
 * Two layers:
 * 1. Listener: when an order becomes paid, open cases of that customer are resolved immediately (no extra queries later).
 * 2. Safety net: one wc_get_orders() query right before each email (manual orders, missed hooks).
 *
 * Paid = processing, completed, on-hold. pending/failed/cancelled never count.
 */
final class WCCR_Purchase_Checker
{
	private const PAID_STATUSES = array('processing', 'completed', 'on-hold');

	/**
	 * Margin (seconds) for a case created right after its own order: when the email is first given
	 * in the checkout request itself, the case can start a second or two after the order (QA 2026-11-27).
	 */
	public const ORDER_MATCH_WINDOW = 120;

	/**
	 * Whether an order can resolve a case: created after the case started, or at most
	 * ORDER_MATCH_WINDOW seconds before it.
	 */
	public static function order_counts_for_case(int $case_ts, int $order_ts): bool
	{
		return $order_ts >= $case_ts - self::ORDER_MATCH_WINDOW;
	}

	public function __construct(
		private WCCR_Cart_Repository $cart_repository
	) {}

	/**
	 * Register the real-time listener.
	 */
	public function register_hooks(): void
	{
		foreach (array('woocommerce_order_status_processing', 'woocommerce_order_status_completed', 'woocommerce_order_status_on-hold', 'woocommerce_payment_complete') as $hook) {
			add_action($hook, WCCR_Safe_Hooks::wrap(array($this, 'on_order_paid')), 25, 1);
		}
	}

	/**
	 * Resolve open cases of the buyer once an order is paid.
	 */
	public function on_order_paid(int $order_id): void
	{
		$order = wc_get_order($order_id);
		if (! $order instanceof WC_Order || $order->get_meta('_wccr_purchase_checked', true)) {
			return;
		}

		WCCR_Pending_Order_Detector::write_order_meta($order, '_wccr_purchase_checked', 1);

		$cases = $this->cart_repository->find_open_cases_for_customer((string) $order->get_billing_email(), absint($order->get_customer_id()));
		$order_ts = $order->get_date_created() ? $order->get_date_created()->getTimestamp() : time();

		foreach ($cases as $case) {
			if (! self::order_counts_for_case($this->case_timestamp($case), $order_ts)) {
				continue;
			}

			$this->apply($case, array($order));
		}
	}

	/**
	 * Safety net before sending: returns true when the case was closed/recovered and must not get an email.
	 *
	 * @param array<string, mixed> $case Hydrated cart row.
	 */
	public function resolve_before_send(array $case): bool
	{
		$orders = $this->find_later_paid_orders($case);
		if (empty($orders)) {
			return false;
		}

		return WCCR_Partial_Purchase_Rule::NONE !== $this->apply($case, $orders);
	}

	/**
	 * Apply the purchase rule to one case and persist the outcome.
	 *
	 * @param array<string, mixed> $case   Hydrated cart row.
	 * @param WC_Order[]           $orders Later paid orders of the same customer.
	 */
	private function apply(array $case, array $orders): string
	{
		$case_id = absint($case['id']);
		$lines   = WCCR_Line_Snapshot::normalize_all(json_decode((string) ($case['cart_payload'] ?? ''), true));
		$result  = WCCR_Partial_Purchase_Rule::evaluate($lines, $this->bought_lines($orders));
		$order   = $orders[0];

		if (WCCR_Partial_Purchase_Rule::NONE === $result['outcome']) {
			return $result['outcome'];
		}

		WCCR_Action_Scheduler::cancel_send($case_id);

		if (WCCR_Partial_Purchase_Rule::FULL === $result['outcome']) {
			$this->resolve_full($case, $order);
			return $result['outcome'];
		}

		$this->resolve_partial($case, $result['remaining'], (float) $result['remaining_total']);
		return $result['outcome'];
	}

	/**
	 * Full purchase: recovered if the case was already abandoned, otherwise simply closed as a normal purchase.
	 *
	 * @param array<string, mixed> $case Case row.
	 */
	private function resolve_full(array $case, WC_Order $order): void
	{
		$case_id = absint($case['id']);

		if ('active' === (string) ($case['status'] ?? '')) {
			$this->cart_repository->close_case($case_id, 'purchased');
			return;
		}

		$this->cart_repository->mark_recovered_order($case_id, absint($order->get_id()), (float) $order->get_total('edit'));
		$this->cart_repository->mark_sequence_done($case_id);
		do_action('wccr_cart_recovered', $case_id, absint($order->get_id()));
	}

	/**
	 * Partial purchase: keep only what is left; one final reminder without coupon in 24 h, or close if too small.
	 *
	 * @param array<string, mixed>             $case      Case row.
	 * @param array<int, array<string, mixed>> $remaining Remaining lines.
	 */
	private function resolve_partial(array $case, array $remaining, float $remaining_total): void
	{
		$case_id = absint($case['id']);
		$minimum = (float) apply_filters('wccr_partial_min_remaining', 10.0, $case);

		if ($remaining_total < $minimum || ! empty($case['final_reminder'])) {
			$this->cart_repository->close_case($case_id, 'partial_purchase');
			do_action('wccr_cart_partially_purchased', $case_id, $remaining);
			return;
		}

		if ('active' === (string) ($case['status'] ?? '')) {
			$this->cart_repository->mark_ids_abandoned(array($case_id));
		}

		$this->cart_repository->set_pending_lines_for_final_reminder($case_id, $remaining, $remaining_total);
		$send_at = time() + (int) apply_filters('wccr_final_reminder_delay', DAY_IN_SECONDS);
		WCCR_Action_Scheduler::schedule_send($case_id, $send_at);
		$this->cart_repository->set_next_email_at($case_id, $send_at);
		do_action('wccr_cart_partially_purchased', $case_id, $remaining);
	}

	/**
	 * Find paid orders of the same customer created after the case started.
	 *
	 * @param array<string, mixed> $case Case row.
	 * @return WC_Order[]
	 */
	private function find_later_paid_orders(array $case): array
	{
		$customer = array_values(array_filter(array(sanitize_email((string) ($case['email'] ?? '')), absint($case['user_id'] ?? 0))));
		if (empty($customer)) {
			return array();
		}

		$orders = wc_get_orders(
			array(
				'customer'     => $customer,
				'status'       => self::PAID_STATUSES,
				'date_created' => '>=' . ($this->case_timestamp($case) - self::ORDER_MATCH_WINDOW),
				'limit'        => 5,
				'orderby'      => 'date',
				'order'        => 'ASC',
			)
		);

		return array_values(array_filter((array) $orders, static fn($order): bool => $order instanceof WC_Order));
	}

	/**
	 * Extract product/variation/quantity lines from orders.
	 *
	 * @param WC_Order[] $orders Orders.
	 * @return array<int, array<string, int>>
	 */
	private function bought_lines(array $orders): array
	{
		$lines = array();
		foreach ($orders as $order) {
			foreach ($order->get_items() as $item) {
				if (! $item instanceof WC_Order_Item_Product) {
					continue;
				}

				$lines[] = array(
					'product_id'   => absint($item->get_product_id()),
					'variation_id' => absint($item->get_variation_id()),
					'quantity'     => absint($item->get_quantity()),
				);
			}
		}

		return $lines;
	}

	/**
	 * Moment the case started (creation of the captured cart).
	 *
	 * @param array<string, mixed> $case Case row.
	 */
	private function case_timestamp(array $case): int
	{
		$created = strtotime((string) ($case['created_at_gmt'] ?? '') . ' UTC');
		return $created ? (int) $created : time();
	}
}
