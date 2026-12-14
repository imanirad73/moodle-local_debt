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

namespace local_debt\local;

use local_debt\manager;

/**
 * Tests for reading charges from CSV rows.
 *
 * @package    local_debt
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_debt\local\importer
 */
final class importer_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('currency', 'USD', 'local_debt');
        set_config('notifyusers', 0, 'local_debt');
    }

    public function test_columns(): void {
        $importer = new importer('username');
        $this->assertNull($importer->set_columns(['User', ' TITLE ', 'amount', 'extra']));
        $this->assertStringContainsString('amount', $importer->set_columns(['user', 'title']));
    }

    public function test_read_and_import_rows(): void {
        $student = $this->getDataGenerator()->create_user(['username' => 'student1', 'email' => 'Student1@Example.com']);
        $this->getDataGenerator()->create_user(['email' => 'same@example.com']);
        $this->getDataGenerator()->create_user(['email' => 'same@example.com']);

        $importer = new importer('username');
        $importer->set_columns(['note', 'user', 'title', 'amount', 'currency', 'duedate']);
        $good = $importer->read_row(['First term', 'Student1', 'Books', '1,250.50', 'eur', '2026-09-23']);
        $this->assertSame([], $good->errors);
        $this->assertEquals($student->id, $good->userid);
        $this->assertEqualsWithDelta(1250.5, $good->amount, 0.00001);
        $this->assertSame('EUR', $good->currency);
        $this->assertSame(make_timestamp(2026, 9, 23), $good->duedate);

        $defaults = $importer->read_row(['', 'student1', 'Trip', '40', '', '']);
        $this->assertSame([], $defaults->errors);
        $this->assertSame('USD', $defaults->currency);
        $this->assertSame(usergetmidnight(time()), $defaults->duedate);

        $bad = $importer->read_row(['', 'nobody', '', '-3', 'XYZ', '2026-02-30']);
        $this->assertCount(5, $bad->errors);

        $byemail = new importer('email');
        $byemail->set_columns(['user', 'title', 'amount']);
        $this->assertEquals($student->id, $byemail->read_row(['student1@example.com', 'A', '1'])->userid);
        $this->assertSame(
            [get_string('importmanyusers', 'local_debt')],
            $byemail->read_row(['same@example.com', 'A', '1'])->errors
        );

        $this->assertSame(2, importer::import([$good, $defaults, $bad]));
        $this->assertEqualsWithDelta(1250.5, manager::get_balance($student->id, 'EUR'), 0.00001);
        $this->assertEqualsWithDelta(40, manager::get_balance($student->id, 'USD'), 0.00001);
    }

    public function test_parse_date(): void {
        $this->assertSame(make_timestamp(2027, 1, 5), importer::parse_date('2027/1/5'));
        $this->assertNull(importer::parse_date('5/1/2027'));
        $this->assertNull(importer::parse_date('2027-13-01'));
        $this->assertNull(importer::parse_date('2027-02-29'));
        $this->assertSame(make_timestamp(2028, 2, 29), importer::parse_date('2028-02-29'));
    }
}
