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

namespace local_slxdconsent;

/**
 * Tests of what a buyer accepts before paying.
 *
 * @package    local_slxdconsent
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(consent::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(external\record::class)]
final class consent_test extends \advanced_testcase {
    /** @var \stdClass The course on sale. */
    private \stdClass $course;

    /** @var int The enrolment instance on sale. */
    private int $instanceid;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('termsurl', 'https://www.example.com/terms', 'local_slxdconsent');
        set_config('withdrawal', 1, 'local_slxdconsent');
        $account = $this->getDataGenerator()->get_plugin_generator('core_payment')->create_payment_account();
        $this->course = $this->getDataGenerator()->create_course(['fullname' => 'Course on sale']);
        $this->instanceid = enrol_get_plugin('fee')->add_instance($this->course, [
            'cost' => 10, 'currency' => 'EUR', 'customint1' => $account->get('id'),
        ]);
    }

    /**
     * The statements follow the settings.
     */
    public function test_statements(): void {
        $this->assertSame(['terms', 'withdrawal'], array_column(consent::statements(), 'name'));
        $this->assertStringContainsString('https://www.example.com/terms', consent::statements()[0]['text']);
        set_config('termsurl', '', 'local_slxdconsent');
        set_config('withdrawal', 0, 'local_slxdconsent');
        $this->assertSame([], consent::statements());
    }

    /**
     * The web service stores who, what, when and the exact text.
     */
    public function test_record(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $result = external\record::execute('enrol_fee', 'fee', $this->instanceid, ['terms', 'withdrawal']);
        $record = $DB->get_record(consent::TABLE, ['id' => $result['id']], '*', MUST_EXIST);
        $this->assertEquals($user->id, $record->userid);
        $this->assertEquals($this->course->id, $record->courseid);
        $this->assertSame('Course on sale', $record->coursename);
        $this->assertSame(consent::statements(), json_decode($record->statements, true));
        $this->assertGreaterThan(0, $record->timecreated);

        // Accepted but not enrolled (not paid): there is nothing to confirm.
        $this->assertNull(consent::get_for_enrolment($user->id, $this->course->id));
        $this->getDataGenerator()->enrol_user($user->id, $this->course->id, 'student', 'manual');
        $this->assertNull(consent::get_for_enrolment($user->id, $this->course->id));
        $instance = $DB->get_record('enrol', ['id' => $this->instanceid]);
        enrol_get_plugin('fee')->enrol_user($instance, $user->id);
        $this->assertSame(['terms', 'withdrawal'], consent::get_for_enrolment($user->id, $this->course->id)->names);
    }

    /**
     * Every statement has to be accepted.
     */
    public function test_missing_statement(): void {
        global $DB;
        $this->setUser($this->getDataGenerator()->create_user());
        try {
            external\record::execute('enrol_fee', 'fee', $this->instanceid, ['terms']);
            $this->fail('It was stored without the second statement.');
        } catch (\core\exception\moodle_exception $e) {
            $this->assertSame('missingstatement', $e->errorcode);
        }
        $this->assertSame(0, $DB->count_records(consent::TABLE));
    }

    /**
     * The guest user cannot accept anything.
     */
    public function test_guest(): void {
        $this->setGuestUser();
        $this->expectException(\core\exception\moodle_exception::class);
        external\record::execute('enrol_fee', 'fee', $this->instanceid, ['terms', 'withdrawal']);
    }

    /**
     * A user's records are exported and deleted, and only theirs.
     */
    public function test_privacy(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        foreach ([$user, $other] as $buyer) {
            consent::record($buyer->id, 'enrol_fee', 'fee', $this->instanceid, ['terms', 'withdrawal']);
        }
        $contextids = privacy\provider::get_contexts_for_userid($user->id)->get_contextids();
        $this->assertEquals([\core\context\system::instance()->id], $contextids);
        $approved = new \core_privacy\local\request\approved_contextlist($user, 'local_slxdconsent', $contextids);
        privacy\provider::export_user_data($approved);
        $data = \core_privacy\local\request\writer::with_context(\core\context\system::instance())
            ->get_data([get_string('pluginname', 'local_slxdconsent')]);
        $this->assertCount(1, $data->consents);
        privacy\provider::delete_data_for_user($approved);
        $this->assertSame([(string) $other->id], array_map('strval', $DB->get_fieldset(consent::TABLE, 'userid', [])));
    }
}
