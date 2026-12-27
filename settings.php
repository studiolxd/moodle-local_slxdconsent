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

/**
 * Admin settings of local_slxdconsent.
 *
 * @package    local_slxdconsent
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_slxdconsent', new lang_string('pluginname', 'local_slxdconsent'));
    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configtext(
            'local_slxdconsent/termsurl',
            new lang_string('termsurl', 'local_slxdconsent'),
            new lang_string('termsurl_desc', 'local_slxdconsent'),
            '',
            PARAM_URL,
            60
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_slxdconsent/withdrawal',
            new lang_string('withdrawal', 'local_slxdconsent'),
            new lang_string('withdrawal_desc', 'local_slxdconsent'),
            0
        ));
    }
    $ADMIN->add('localplugins', $settings);
}

$ADMIN->add('reports', new admin_externalpage(
    'local_slxdconsent_consents',
    new lang_string('consents', 'local_slxdconsent'),
    new moodle_url('/local/slxdconsent/index.php'),
    'local/slxdconsent:view'
));
