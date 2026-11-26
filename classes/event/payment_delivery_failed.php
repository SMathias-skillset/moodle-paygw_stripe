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

namespace paygw_stripe\event;

defined('MOODLE_INTERNAL') || die();

/**
 * Event fired when a paid Stripe payment was not delivered to the purchasing component.
 *
 * @package    paygw_stripe
 * @copyright  2026 Moodle Stripe contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class payment_delivery_failed extends \core\event\base {
    /**
     * Initialise the event.
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objectid'] = 0;
    }

    /**
     * Get the event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventpaymentdeliveryfailed', 'paygw_stripe');
    }

    /**
     * Get the event description for the log.
     *
     * @return string
     */
    public function get_description() {
        $other = (array)$this->data['other'];
        $reason = (string)($other['reason'] ?? 'unknown');
        $sessionid = (string)($other['sessionid'] ?? '');
        $component = (string)($other['component'] ?? '');
        $itemid = (string)($other['itemid'] ?? '');

        return "Stripe payment delivery failure ({$reason}): session {$sessionid}, component {$component}, item {$itemid}.";
    }
}
