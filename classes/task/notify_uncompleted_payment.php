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

namespace paygw_stripe\task;

use paygw_stripe\local\repository\checkout_session_repository;
use paygw_stripe\local\service\delivery_failure_notifier;

defined('MOODLE_INTERNAL') || die();

/**
 * Recheck a Stripe Checkout completion after a grace period and alert if it was never delivered.
 *
 * @package    paygw_stripe
 * @copyright  2026 Moodle Stripe contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class notify_uncompleted_payment extends \core\task\adhoc_task {
    /**
     * Execute the task.
     *
     * @return void
     */
    public function execute() {
        $data = (array)$this->get_custom_data();
        $sessionid = (string)($data['sessionid'] ?? '');
        if ($sessionid === '') {
            return;
        }

        $record = (new checkout_session_repository())->find_by_sessionid($sessionid);
        if ($record && $record->delivered) {
            return;
        }

        delivery_failure_notifier::notify('completion_without_delivery', $data);
    }
}
