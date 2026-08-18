<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NFB_Contact_Form {
	public static function init(): void {
		add_action( 'wp_ajax_nfb_contact', array( __CLASS__, 'handle' ) );
		add_action( 'wp_ajax_nopriv_nfb_contact', array( __CLASS__, 'handle' ) );
	}

	public static function recipient(): string {
		/**
		 * Filter contact form recipient.
		 *
		 * @param string $email Recipient email.
		 */
		return (string) apply_filters( 'nfb_contact_recipient', 'info@nemesfembiblia.hu' );
	}

	public static function handle(): void {
		check_ajax_referer( 'nfb_contact', 'nonce' );

		// Honeypot
		$company = isset( $_POST['company'] ) ? sanitize_text_field( wp_unslash( $_POST['company'] ) ) : '';
		if ( $company !== '' ) {
			wp_send_json_success(
				array(
					'message' => __( 'Köszönjük! Üzenetét megkaptuk, hamarosan válaszolunk.', 'nemesfem-biblia' ),
				)
			);
		}

		$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$subject = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		$consent = ! empty( $_POST['consent'] );

		if ( $name === '' || $email === '' || $message === '' || ! $consent ) {
			wp_send_json_error(
				array(
					'message' => __( 'Kérjük, töltse ki a kötelező mezőket, és fogadja el az adatkezelési tájékoztatót.', 'nemesfem-biblia' ),
				),
				400
			);
		}

		if ( ! is_email( $email ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Kérjük, adjon meg érvényes e-mail címet.', 'nemesfem-biblia' ),
				),
				400
			);
		}

		if ( mb_strlen( $message ) < 10 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Az üzenet túl rövid. Kérjük, írjon részletesebben.', 'nemesfem-biblia' ),
				),
				400
			);
		}

		$mail_subject = $subject !== ''
			? sprintf( '[Nemesfém Biblia] %s', $subject )
			: sprintf( '[Nemesfém Biblia] Üzenet: %s', $name );

		$body  = "Név: {$name}\n";
		$body .= "E-mail: {$email}\n";
		if ( $subject !== '' ) {
			$body .= "Tárgy: {$subject}\n";
		}
		$body .= "\nÜzenet:\n{$message}\n";
		$body .= "\n---\n";
		$body .= 'IP: ' . ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '-' ) . "\n";
		$body .= 'Idő: ' . gmdate( 'Y-m-d H:i:s' ) . " UTC\n";

		$headers = array(
			'Content-Type: text/plain; charset=UTF-8',
			'Reply-To: ' . $name . ' <' . $email . '>',
		);

		$sent = wp_mail( self::recipient(), $mail_subject, $body, $headers );

		if ( ! $sent ) {
			wp_send_json_error(
				array(
					'message' => __( 'Az üzenet küldése most nem sikerült. Kérjük, próbálja később, vagy írjon közvetlenül az info@nemesfembiblia.hu címre.', 'nemesfem-biblia' ),
				),
				500
			);
		}

		wp_send_json_success(
			array(
				'message' => __( 'Köszönjük! Üzenetét megkaptuk, hamarosan válaszolunk.', 'nemesfem-biblia' ),
			)
		);
	}
}
