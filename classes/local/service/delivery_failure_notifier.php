<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

declare(strict_types=1);

namespace paygw_stripe\local\service;

use core_user;

defined('MOODLE_INTERNAL') || die();

/**
 * Logs and emails an alert when a paid Stripe payment is not delivered locally.
 *
 * The notification covers the boundary where paygw_stripe calls the core payment
 * API. A failing callback there means components such as local_shopping_cart
 * never receive the order and the user is not enrolled.
 *
 * @package    paygw_stripe
 * @copyright  2026 Moodle Stripe contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delivery_failure_notifier {
    /**
     * Log and email a delivery failure.
     *
     * @param string $reason Short machine-readable reason code.
     * @param array $context Payment details (sessionid, userid, component, paymentarea, itemid, paymentid, details).
     * @return void
     */
    public static function notify(string $reason, array $context = []): void {
        $context = array_merge([
            'reason' => $reason,
            'sessionid' => '',
            'userid' => 0,
            'component' => '',
            'paymentarea' => '',
            'itemid' => 0,
            'paymentid' => 0,
            'details' => '',
            'time' => date('c'),
        ], $context);

        // Normalise values so the event 'other' data contains scalars only.
        foreach ($context as $key => $value) {
            if (!is_scalar($value)) {
                $context[$key] = '';
            }
        }

        $event = \paygw_stripe\event\payment_delivery_failed::create([
            'userid' => (int)$context['userid'],
            'other' => $context,
        ]);
        // The event is the persistent log entry; email is the active alert.
        $event->trigger();

        self::send_email($context);
    }

    /**
     * Email the configured recipients, falling back to the primary site admin.
     *
     * @param array $context Payment details.
     * @return void
     */
    private static function send_email(array $context): void {
        $recipients = self::get_recipients();
        if (!$recipients) {
            return;
        }

        $subject = get_string('deliveryfailed:subject', 'paygw_stripe');
        $message = get_string('deliveryfailed:message', 'paygw_stripe', $context);
        $from = core_user::get_noreply_user();

        foreach ($recipients as $user) {
            email_to_user($user, $from, $subject, $message);
        }
    }

    /**
     * Resolve the admin users who should receive delivery failure alerts.
     *
     * @return \stdClass[] Moodle user records.
     */
    private static function get_recipients(): array {
        $users = [];
        $configured = (string)get_config('paygw_stripe', 'deliveryfailureemails');

        if ($configured !== '') {
            foreach (explode(',', $configured) as $email) {
                $email = trim($email);
                if ($email === '' || !validate_email($email)) {
                    continue;
                }
                $user = core_user::get_user_by_email($email);
                if ($user) {
                    $users[(int)$user->id] = $user;
                }
            }
        }

        if (!$users) {
            $admin = get_admin();
            if ($admin && !empty($admin->email)) {
                $users[(int)$admin->id] = $admin;
            }
        }

        return array_values($users);
    }
}
