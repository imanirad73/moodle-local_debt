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

namespace local_debt\form;

use local_debt\fee;
use local_debt\manager;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to charge one or more users a fee or a one-off amount.
 *
 * @package    local_debt
 * @copyright  2025 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class charge_form extends \moodleform {
    /** @var string Charge a fee. */
    public const TYPE_FEE = 'fee';

    /** @var string Charge a one-off amount. */
    public const TYPE_ONEOFF = 'oneoff';

    #[\Override]
    public function definition(): void {
        $mform = $this->_form;

        $mform->addElement('static', 'selectedusers', get_string('selectedusers', 'local_debt'), $this->_customdata['who']);

        $fees = fee::get_menu();
        if ($fees) {
            $types = [
                $mform->createElement('radio', 'type', '', get_string('chargetype_fee', 'local_debt'), self::TYPE_FEE),
                $mform->createElement('radio', 'type', '', get_string('chargetype_oneoff', 'local_debt'), self::TYPE_ONEOFF),
            ];
            $mform->addGroup($types, 'typegroup', get_string('chargetype', 'local_debt'), \html_writer::empty_tag('br'), false);
            $mform->setDefault('type', self::TYPE_FEE);

            $mform->addElement('select', 'feeid', get_string('fee', 'local_debt'), $fees);
            $mform->addHelpButton('feeid', 'fee', 'local_debt');
            $mform->hideIf('feeid', 'type', 'neq', self::TYPE_FEE);
        } else {
            $mform->addElement('hidden', 'type', self::TYPE_ONEOFF);
            $mform->addElement('static', 'nofees', '', get_string(
                'nofeesyet',
                'local_debt',
                (new \moodle_url('/local/debt/fees.php'))->out()
            ));
        }
        $mform->setType('type', PARAM_ALPHA);

        $mform->addElement('text', 'title', get_string('itemtitle', 'local_debt'), ['size' => 50]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addHelpButton('title', 'itemtitle', 'local_debt');
        $mform->hideIf('title', 'type', 'neq', self::TYPE_ONEOFF);

        $mform->addElement('float', 'amount', get_string('amount', 'local_debt'));
        $mform->hideIf('amount', 'type', 'neq', self::TYPE_ONEOFF);

        $mform->addElement('select', 'currency', get_string('currency', 'local_debt'), manager::get_currency_menu());
        $mform->setDefault('currency', manager::get_default_currency());
        $mform->hideIf('currency', 'type', 'neq', self::TYPE_ONEOFF);

        $mform->addElement('date_selector', 'duedate', get_string('duedate', 'local_debt'));
        $mform->addHelpButton('duedate', 'duedate', 'local_debt');
        $mform->hideIf('duedate', 'type', 'neq', self::TYPE_ONEOFF);

        $mform->addElement('textarea', 'note', get_string('note', 'local_debt'), ['rows' => 2, 'cols' => 50]);
        $mform->setType('note', PARAM_TEXT);
        $mform->addHelpButton('note', 'note', 'local_debt');

        $this->add_action_buttons(true, get_string('chargeusers', 'local_debt'));
    }

    #[\Override]
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (($data['type'] ?? '') === self::TYPE_FEE) {
            if (!array_key_exists((int) ($data['feeid'] ?? 0), fee::get_menu())) {
                $errors['feeid'] = get_string('required');
            }
            return $errors;
        }
        if (trim($data['title'] ?? '') === '') {
            $errors['title'] = get_string('required');
        }
        $amount = (float) ($data['amount'] ?? 0);
        if (!is_finite($amount) || $amount <= 0) {
            $errors['amount'] = get_string('invalidamount', 'local_debt');
        }
        if (!manager::is_valid_currency($data['currency'] ?? '')) {
            $errors['currency'] = get_string('invalidcurrency', 'local_debt');
        }
        return $errors;
    }
}
