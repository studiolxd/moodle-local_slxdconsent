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

namespace local_slxdconsent\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_slxdconsent\consent;

/**
 * Web service: stores what the current user accepts before paying.
 *
 * @package    local_slxdconsent
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class record extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'component' => new external_value(PARAM_COMPONENT, 'Component of what is paid'),
            'paymentarea' => new external_value(PARAM_AREA, 'Payment area'),
            'itemid' => new external_value(PARAM_INT, 'Item id'),
            'accepted' => new external_multiple_structure(new external_value(PARAM_ALPHA, 'Name of a statement accepted')),
        ]);
    }

    /**
     * Stores it.
     *
     * @param string $component
     * @param string $paymentarea
     * @param int $itemid
     * @param string[] $accepted
     * @return array
     */
    public static function execute(string $component, string $paymentarea, int $itemid, array $accepted): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'accepted' => $accepted,
        ]);
        self::validate_context(\core\context\system::instance());
        if (isguestuser()) {
            throw new \core\exception\moodle_exception('noguest');
        }
        return ['id' => consent::record(
            (int) $USER->id,
            $params['component'],
            $params['paymentarea'],
            $params['itemid'],
            $params['accepted']
        )];
    }

    /**
     * What it returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure(['id' => new external_value(PARAM_INT, 'Id of the record')]);
    }
}
