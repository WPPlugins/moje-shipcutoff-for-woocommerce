<?php
/**
 * Timezone-aware shipping cut-off & delivery date estimator.
 *
 * @package Moje_ShipCutoff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Moje_SC_Calculator {

	/**
	 * Parse HH:MM into validated [hour, minute].
	 *
	 * @param string $time_str Time string.
	 * @return array{0:int, 1:int}
	 */
	public static function parse_cutoff( $time_str ) {
		if ( preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', trim( (string) $time_str ), $m ) ) {
			return array( (int) $m[1], (int) $m[2] );
		}
		return array( 14, 0 );
	}

	/**
	 * Add business/delivery days to a DateTimeImmutable.
	 *
	 * @param DateTimeImmutable $start             Start date.
	 * @param int               $days              Number of transit days to add.
	 * @param bool              $saturday_delivery Whether Saturday counts as a delivery day.
	 * @return DateTimeImmutable
	 */
	public static function add_delivery_days( DateTimeImmutable $start, $days, $saturday_delivery = false ) {
		$days    = max( 0, (int) $days );
		$current = $start;
		$added   = 0;
		$guard   = 0;

		while ( $added < $days && $guard < 60 ) {
			$current = $current->modify( '+1 day' );
			$dow     = (int) $current->format( 'N' ); // 1 Mon .. 7 Sun.
			++$guard;
			if ( 7 === $dow ) {
				continue;
			}
			if ( 6 === $dow && ! $saturday_delivery ) {
				continue;
			}
			++$added;
		}

		return $current;
	}

	/**
	 * Compute initial dispatch & delivery estimate for server-side fallback rendering.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return array<string, mixed>
	 */
	public static function compute( array $settings ) {
		$tz = wp_timezone();
		$now = new DateTimeImmutable( 'now', $tz );

		list( $cut_h, $cut_m ) = self::parse_cutoff( (string) ( $settings['cutoff_time'] ?? '14:00' ) );

		$shipping_days = isset( $settings['shipping_days'] ) && is_array( $settings['shipping_days'] )
			? array_values( array_unique( array_map( 'intval', $settings['shipping_days'] ) ) )
			: array( 1, 2, 3, 4, 5 );

		$shipping_days = array_values(
			array_filter(
				$shipping_days,
				function ( $d ) {
					return $d >= 1 && $d <= 7;
				}
			)
		);
		if ( empty( $shipping_days ) ) {
			$shipping_days = array( 1, 2, 3, 4, 5 );
		}

		$transit_min = max( 0, min( 30, absint( $settings['transit_min'] ?? 1 ) ) );
		$transit_max = max( $transit_min, min( 30, absint( $settings['transit_max'] ?? 2 ) ) );
		$sat_deliv   = ! empty( $settings['saturday_delivery'] );

		// Find the next valid dispatch cutoff datetime.
		$candidate = $now->setTime( $cut_h, $cut_m, 0 );
		$is_today  = false;

		for ( $i = 0; $i < 14; $i++ ) {
			$dow = (int) $candidate->format( 'N' );
			if ( in_array( $dow, $shipping_days, true ) && $candidate > $now ) {
				$is_today = ( $candidate->format( 'Y-m-d' ) === $now->format( 'Y-m-d' ) );
				break;
			}
			$candidate = $candidate->modify( '+1 day' )->setTime( $cut_h, $cut_m, 0 );
		}

		$diff_sec = max( 0, $candidate->getTimestamp() - $now->getTimestamp() );
		$hours    = (int) floor( $diff_sec / 3600 );
		$minutes  = (int) floor( ( $diff_sec % 3600 ) / 60 );
		$seconds  = (int) ( $diff_sec % 60 );

		$deliv_min = self::add_delivery_days( $candidate, $transit_min, $sat_deliv );
		$deliv_max = self::add_delivery_days( $candidate, $transit_max, $sat_deliv );

		$fmt = 'D, M j';
		$dispatch_label = wp_date( 'l, M j', $candidate->getTimestamp(), $tz );
		if ( $candidate->format( 'Y-m-d' ) === $now->modify( '+1 day' )->format( 'Y-m-d' ) ) {
			$dispatch_label = __( 'tomorrow', 'moje-shipcutoff-for-woocommerce' ) . ' (' . wp_date( $fmt, $candidate->getTimestamp(), $tz ) . ')';
		}

		$min_str = wp_date( $fmt, $deliv_min->getTimestamp(), $tz );
		$max_str = wp_date( $fmt, $deliv_max->getTimestamp(), $tz );
		$range   = ( $min_str === $max_str ) ? $min_str : ( $min_str . ' – ' . $max_str );

		$countdown_str = ! empty( $settings['show_seconds'] )
			? sprintf( '%dh %02dm %02ds', $hours, $minutes, $seconds )
			: sprintf( '%dh %02dm', $hours, $minutes );

		return array(
			'is_today'           => $is_today,
			'cutoff_timestamp'   => $candidate->getTimestamp(),
			'utc_offset_minutes' => (int) round( $tz->getOffset( $now ) / 60 ),
			'countdown_text'     => $countdown_str,
			'dispatch_label'     => $dispatch_label,
			'delivery_range'     => $range,
		);
	}
}
