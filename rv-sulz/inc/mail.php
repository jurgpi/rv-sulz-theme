<?php
/**
 * Mailversand über den Webserver: Umschlag-Absender (Return-Path) = sichtbarer Absender.
 *
 * Ohne diese Einstellung verschickt PHP mit dem Server-Benutzer als technischem Absender
 * (z. B. benutzer@server.secureserver.net). Dann prüft SPF nur den Server, nicht die eigene Domain,
 * und Microsoft/Gmail stufen die Mails eher als Spam ein. Mit gleichem Umschlag-Absender passt
 * der SPF-Eintrag von rv-sulz.at („v=spf1 include:secureserver.net ~all“).
 *
 * Greift nur, wenn der Absender eine Adresse der eigenen Domain ist (z. B. formular@rv-sulz.at)
 * und noch kein Umschlag-Absender gesetzt wurde (z. B. durch ein SMTP-Plugin).
 *
 * @package rv-sulz
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Umschlag-Absender setzen.
 *
 * @param PHPMailer\PHPMailer\PHPMailer $mailer Mailer.
 */
function rv_sulz_mail_envelope_sender( $mailer ) {
	if ( ! empty( $mailer->Sender ) || empty( $mailer->From ) ) {
		return;
	}
	if ( preg_match( '/@rv-sulz\.at$/i', $mailer->From ) ) {
		$mailer->Sender = $mailer->From;
	}
}
add_action( 'phpmailer_init', 'rv_sulz_mail_envelope_sender' );
