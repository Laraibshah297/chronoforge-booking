<?php
/**
 * Branded HTML email templates.
 *
 * Every notification the plugin sends has a default subject and body (translatable) that the site
 * owner can override in Settings → Email templates. Templates use {placeholders}; values are
 * HTML-escaped before they are inserted, and the result is wrapped in a responsive, branded layout.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Emails {

	/**
	 * Notification types with their default content.
	 *
	 * @return array<string, array{label:string, recipient:string, subject:string, body:string}>
	 */
	public static function definitions() {
		$defs = array(
			'customer_confirmed'   => array(
				'label'     => __( 'Booking confirmed (customer)', 'chronoforge-booking' ),
				'recipient' => 'customer',
				'subject'   => __( '[{business_name}] Booking Confirmed — {service} ({booking_code})', 'chronoforge-booking' ),
				'body'      => __( "Hello {first_name},\n\nYour appointment with {business_name} is confirmed.\n\n{booking_details}\n\n{payment_instructions}\n\n{manage_button}\n\nThank you,\n{business_name}", 'chronoforge-booking' ),
			),
			'customer_rescheduled' => array(
				'label'     => __( 'Booking rescheduled (customer)', 'chronoforge-booking' ),
				'recipient' => 'customer',
				'subject'   => __( '[{business_name}] Booking Rescheduled — {service} ({booking_code})', 'chronoforge-booking' ),
				'body'      => __( "Hello {first_name},\n\nYour appointment has been moved to {date} at {time}.\n\n{booking_details}\n\n{manage_button}\n\nThank you,\n{business_name}", 'chronoforge-booking' ),
			),
			'customer_reminder'    => array(
				'label'     => __( 'Appointment reminder, 24 hours before (customer)', 'chronoforge-booking' ),
				'recipient' => 'customer',
				'subject'   => __( '[{business_name}] Reminder: {service} on {date} at {time}', 'chronoforge-booking' ),
				'body'      => __( "Hello {first_name},\n\nThis is a friendly reminder of your upcoming appointment.\n\n{booking_details}\n\n{manage_button}\n\nSee you soon,\n{business_name}", 'chronoforge-booking' ),
			),
			'customer_cancelled'   => array(
				'label'     => __( 'Booking cancelled (customer)', 'chronoforge-booking' ),
				'recipient' => 'customer',
				'subject'   => __( '[{business_name}] Booking Cancelled — {service} ({booking_code})', 'chronoforge-booking' ),
				'body'      => __( "Hello {first_name},\n\nYour appointment {booking_code} ({service} on {date} at {time}) has been cancelled.\n\n{refund_note}\n\nWe hope to see you again soon,\n{business_name}", 'chronoforge-booking' ),
			),
			'event_ticket'         => array(
				'label'     => __( 'Event ticket (customer)', 'chronoforge-booking' ),
				'recipient' => 'customer',
				'subject'   => __( '[{business_name}] Your ticket for {event} ({ticket_code})', 'chronoforge-booking' ),
				'body'      => __( "Hello {customer_name},\n\nYou're booked!\n\nEvent: {event}\nDate: {date}\nTime: {time} – {end_time}\nTickets: {tickets}\nTicket code: {ticket_code}\nTotal: {total} ({payment_state})\n\n{payment_instructions}\n\nSee you there,\n{business_name}", 'chronoforge-booking' ),
			),
			'waitlist'             => array(
				'label'     => __( 'Waitlist: a spot opened (customer)', 'chronoforge-booking' ),
				'recipient' => 'customer',
				'subject'   => __( '[{business_name}] A spot just opened for {service} on {date}!', 'chronoforge-booking' ),
				'body'      => __( "Hello {customer_name},\n\nGood news! {time} just opened up for {service} on {date}.\n\nBook it before someone else does: {booking_url}\n\n{business_name}", 'chronoforge-booking' ),
			),
			'admin_new_booking'    => array(
				'label'     => __( 'New booking (business)', 'chronoforge-booking' ),
				'recipient' => 'admin',
				'subject'   => __( '[{business_name}] New booking {booking_code}', 'chronoforge-booking' ),
				'body'      => __( "New booking {booking_code} ({booking_state}).\n\nCustomer: {customer_name} ({customer_email}) {customer_phone}\n\n{booking_details}\n\nPayment method: {payment_method}", 'chronoforge-booking' ),
			),
			'admin_cancelled'      => array(
				'label'     => __( 'Booking cancelled (business)', 'chronoforge-booking' ),
				'recipient' => 'admin',
				'subject'   => __( '[{business_name}] Cancelled: {booking_code}', 'chronoforge-booking' ),
				'body'      => __( 'Booking {booking_code} for {customer_name} ({service} on {date} at {time}) was cancelled.', 'chronoforge-booking' ),
			),
			'admin_payment_review' => array(
				'label'     => __( 'Payment needs review (business)', 'chronoforge-booking' ),
				'recipient' => 'admin',
				'subject'   => __( '[{business_name}] Action needed: payment for expired booking {booking_code}', 'chronoforge-booking' ),
				'body'      => __( "A payment of {amount} was received for {booking_code} after its reservation had expired and the time was taken by someone else.\n\nPlease contact the customer to rebook, or refund the payment from Bookings → Coupons & Payments.", 'chronoforge-booking' ),
			),
		);
		/**
		 * Filters the notification definitions (add your own types or change defaults).
		 *
		 * @param array $defs Definitions.
		 */
		return apply_filters( 'chronoforge_email_definitions', $defs );
	}

	/**
	 * Placeholders shown as help in the template editor.
	 *
	 * @return string[]
	 */
	public static function placeholders() {
		return array( '{business_name}', '{business_phone}', '{business_email}', '{first_name}', '{customer_name}', '{customer_email}', '{customer_phone}', '{booking_code}', '{service}', '{employee}', '{date}', '{time}', '{end_time}', '{duration}', '{location}', '{meeting_url}', '{total}', '{paid}', '{balance}', '{payment_method}', '{payment_instructions}', '{manage_url}', '{manage_button}', '{booking_details}', '{refund_note}', '{event}', '{ticket_code}', '{tickets}', '{booking_url}' );
	}

	/**
	 * A template with the owner's overrides applied.
	 *
	 * @param string $type Type.
	 * @return array{enabled:bool, subject:string, body:string}
	 */
	public static function get( $type ) {
		$defs = self::definitions();
		$def  = $defs[ $type ] ?? array(
			'subject' => '',
			'body'    => '',
		);
		$saved = CF_DB::get_settings()['email_templates'] ?? array();
		$over  = is_array( $saved ) && isset( $saved[ $type ] ) && is_array( $saved[ $type ] ) ? $saved[ $type ] : array();
		return array(
			'enabled' => ! isset( $over['enabled'] ) || ! empty( $over['enabled'] ),
			'subject' => isset( $over['subject'] ) && '' !== trim( $over['subject'] ) ? $over['subject'] : $def['subject'],
			'body'    => isset( $over['body'] ) && '' !== trim( $over['body'] ) ? $over['body'] : $def['body'],
		);
	}

	/**
	 * All templates for the settings screen (defaults + overrides).
	 *
	 * @return array
	 */
	public static function for_admin() {
		$out = array();
		foreach ( self::definitions() as $type => $def ) {
			$cur          = self::get( $type );
			$out[ $type ] = array(
				'label'           => $def['label'],
				'recipient'       => $def['recipient'],
				'enabled'         => $cur['enabled'],
				'subject'         => $cur['subject'],
				'body'            => $cur['body'],
				'default_subject' => $def['subject'],
				'default_body'    => $def['body'],
			);
		}
		return $out;
	}

	/**
	 * Sanitize template overrides from the settings screen. Text equal to the default is not stored,
	 * so future translations and improvements of the default still reach the site.
	 *
	 * @param mixed $raw Raw value.
	 * @return array
	 */
	public static function sanitize_templates( $raw ) {
		$clean = array();
		if ( ! is_array( $raw ) ) {
			return $clean;
		}
		$defs = self::definitions();
		foreach ( $raw as $type => $tpl ) {
			$type = sanitize_key( $type );
			if ( ! isset( $defs[ $type ] ) || ! is_array( $tpl ) ) {
				continue;
			}
			$subject = sanitize_text_field( (string) ( $tpl['subject'] ?? '' ) );
			$body    = wp_kses_post( (string) ( $tpl['body'] ?? '' ) );
			$row     = array( 'enabled' => empty( $tpl['enabled'] ) ? 0 : 1 );
			if ( '' !== $subject && $subject !== $defs[ $type ]['subject'] ) {
				$row['subject'] = $subject;
			}
			if ( '' !== trim( $body ) && $body !== $defs[ $type ]['body'] ) {
				$row['body'] = $body;
			}
			$clean[ $type ] = $row;
		}
		return $clean;
	}

	/**
	 * Format money with the configured symbol.
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	public static function money( $amount ) {
		$s = CF_DB::get_settings();
		return $s['currency_symbol'] . number_format_i18n( (float) $amount, 2 );
	}

	/**
	 * Replace {placeholders}. Values are escaped; values whose key ends in "_html" are trusted HTML.
	 *
	 * @param string $text Template text.
	 * @param array  $vars Values.
	 * @param bool   $html Whether the output is HTML.
	 * @return string
	 */
	public static function fill( $text, $vars, $html ) {
		return preg_replace_callback(
			'/\{([a-z_]+)\}/',
			static function ( $m ) use ( $vars, $html ) {
				$key = $m[1];
				if ( $html && isset( $vars[ $key . '_html' ] ) ) {
					return $vars[ $key . '_html' ];
				}
				if ( ! array_key_exists( $key, $vars ) ) {
					return $m[0];
				}
				return $html ? esc_html( (string) $vars[ $key ] ) : (string) $vars[ $key ];
			},
			(string) $text
		);
	}

	/**
	 * Render a notification.
	 *
	 * @param string $type Type.
	 * @param array  $vars Placeholder values.
	 * @return array{enabled:bool, subject:string, html:string}
	 */
	public static function render( $type, $vars ) {
		$s    = CF_DB::get_settings();
		$vars = array_merge(
			array(
				'business_name'  => $s['business_name'],
				'business_email' => $s['business_email'],
				'business_phone' => $s['business_phone'],
			),
			$vars
		);
		$tpl     = self::get( $type );
		$subject = wp_strip_all_tags( html_entity_decode( self::fill( $tpl['subject'], $vars, false ), ENT_QUOTES, 'UTF-8' ) );
		$body    = self::fill( $tpl['body'], $vars, true );
		// Collapse blank paragraphs left by empty placeholders, then turn line breaks into HTML.
		$body = preg_replace( "/\n{3,}/", "\n\n", str_replace( "\r", '', $body ) );
		$body = wpautop( trim( $body ) );
		return array(
			'enabled' => $tpl['enabled'],
			'subject' => $subject,
			'html'    => self::layout( $body, $vars ),
		);
	}

	/**
	 * Wrap content in the branded, email-client-safe layout.
	 *
	 * @param string $content Body HTML.
	 * @param array  $vars    Values.
	 * @return string
	 */
	public static function layout( $content, $vars ) {
		$s      = CF_DB::get_settings();
		$accent = sanitize_hex_color( $s['accent_color'] ) ? $s['accent_color'] : '#2563eb';
		$name   = esc_html( $s['business_name'] );
		$footer = array_filter( array( esc_html( $s['business_email'] ), esc_html( $s['business_phone'] ) ) );
		$html   = '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
			. '<body style="margin:0;padding:0;background:#f1f5f9;">'
			. '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f5f9;padding:24px 12px;"><tr><td align="center">'
			. '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">'
			. '<tr><td style="background:' . esc_attr( $accent ) . ';padding:18px 28px;color:#ffffff;font:600 18px/1.3 -apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif;">' . $name . '</td></tr>'
			. '<tr><td style="padding:28px;color:#0f172a;font:400 15px/1.6 -apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif;">' . $content . '</td></tr>'
			. '<tr><td style="padding:16px 28px;background:#f8fafc;color:#64748b;font:400 12px/1.5 -apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif;">' . $name . ( $footer ? ' · ' . implode( ' · ', $footer ) : '' ) . '</td></tr>'
			. '</table></td></tr></table></body></html>';
		/**
		 * Filters the final HTML of a notification email.
		 *
		 * @param string $html    Email HTML.
		 * @param string $content Body HTML.
		 * @param array  $vars    Placeholder values.
		 */
		return apply_filters( 'chronoforge_email_html', $html, $content, $vars );
	}

	/**
	 * A call-to-action button for emails.
	 *
	 * @param string $url   URL.
	 * @param string $label Label.
	 * @return string
	 */
	public static function button( $url, $label ) {
		if ( '' === (string) $url ) {
			return '';
		}
		$s      = CF_DB::get_settings();
		$accent = sanitize_hex_color( $s['accent_color'] ) ? $s['accent_color'] : '#2563eb';
		return '<a href="' . esc_url( $url ) . '" style="display:inline-block;background:' . esc_attr( $accent ) . ';color:#ffffff;text-decoration:none;font-weight:600;padding:11px 20px;border-radius:8px;">' . esc_html( $label ) . '</a>';
	}

	/**
	 * A key/value detail table for emails.
	 *
	 * @param array $rows Label => value (plain text).
	 * @return string
	 */
	public static function details_table( $rows ) {
		$out = '<table role="presentation" cellspacing="0" cellpadding="0" style="width:100%;border-collapse:collapse;background:#f8fafc;border-radius:8px;">';
		foreach ( $rows as $label => $value ) {
			if ( '' === (string) $value ) {
				continue;
			}
			$out .= '<tr><td style="padding:8px 14px;color:#64748b;font-size:13px;white-space:nowrap;vertical-align:top;">' . esc_html( $label ) . '</td>'
				. '<td style="padding:8px 14px;color:#0f172a;font-size:14px;font-weight:600;">' . esc_html( $value ) . '</td></tr>';
		}
		return $out . '</table>';
	}

	/**
	 * Render and send a notification.
	 *
	 * @param string $to          Recipient.
	 * @param string $type        Notification type.
	 * @param array  $vars        Placeholder values.
	 * @param array  $context     Row passed to filters.
	 * @param array  $attachments Extra attachments: filename => contents.
	 * @return bool
	 */
	public static function send( $to, $type, $vars, $context = array(), $attachments = array() ) {
		if ( ! is_email( $to ) ) {
			return false;
		}
		$msg = self::render( $type, $vars );
		if ( ! $msg['enabled'] ) {
			return false;
		}
		$s       = CF_DB::get_settings();
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		if ( is_email( $s['business_email'] ) ) {
			$headers[] = 'Reply-To: ' . str_replace( array( "\r", "\n", '<', '>' ), '', $s['business_name'] ) . ' <' . $s['business_email'] . '>';
		}

		$files = array();
		foreach ( $attachments as $filename => $contents ) {
			$dir  = get_temp_dir() . 'cf-' . wp_generate_password( 12, false ) . '/';
			$path = $dir . sanitize_file_name( $filename );
			if ( wp_mkdir_p( $dir ) && false !== file_put_contents( $path, $contents ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
				$files[] = $path;
			}
		}

		$mail = apply_filters(
			'chronoforge_email',
			array(
				'to'          => $to,
				'subject'     => $msg['subject'],
				'body'        => $msg['html'],
				'headers'     => $headers,
				'attachments' => $files,
			),
			$type,
			$context
		);
		$sent = wp_mail( $mail['to'], $mail['subject'], $mail['body'], $mail['headers'], $mail['attachments'] ?? array() );

		foreach ( $files as $path ) {
			wp_delete_file( $path );
			@rmdir( dirname( $path ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		}
		return $sent;
	}
}
