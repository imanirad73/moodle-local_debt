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
 * Form to give one or more users a discount.
 *
 * @package    local_debt
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class discount_form extends \moodleform {
    /** @var string Discount on what is left of one fee. */
    public const SCOPE_FEE = 'fee';

    /** @var string Discount on everything left to pay in a currency. */
    public const SCOPE_ALL = 'all';

    /** @var string A percentage of what is left. */
    public const TYPE_PERCENT = 'percent';

    /** @var string A fixed amount. */
    public const TYPE_AMOUNT = 'amount';

    #[\Override]
    public function definition(): void {
        $mform = $this->_form;

        $mform->addElement('static', 'selectedusers', get_string('selectedusers', 'local_debt'), $this->_customdata['who']);
        $mform->addElement('static', 'discountinfo', '', get_string('discountinfo', 'local_debt'));

        $fees = fee::get_menu();
        if ($fees) {
            $scopes = [
                $mform->createElement('radio', 'scope', '', get_string('discountscope_fee', 'local_debt'), self::SCOPE_FEE),
                $mform->createElement('radio', 'scope', '', get_string('discountscope_all', 'local_debt'), self::SCOPE_ALL),
            ];
            $label = get_string('discountscope', 'local_debt');
            $mform->addGroup($scopes, 'scopegroup', $label, \html_writer::empty_tag('br'), false);
            $mform->setDefault('scope', self::SCOPE_FEE);

            $mform->addElement('select', 'feeid', get_string('fee', 'local_debt'), $fees);
            $mform->hideIf('feeid', 'scope', 'neq', self::SCOPE_FEE);
        } else {
            $mform->addElement('hidden', 'scope', self::SCOPE_ALL);
        }
        $mform->setType('scope', PARAM_ALPHA);

        $mform->addElement('select', 'currency', get_string('currency', 'local_debt'), manager::get_currency_menu());
        $mform->setDefault('currency', manager::get_default_currency());
        $mform->hideIf('currency', 'scope', 'neq', self::SCOPE_ALL);

        $types = [
            $mform->createElement('radio', 'type', '', get_string('discounttype_percent', 'local_debt'), self::TYPE_PERCENT),
            $mform->createElement('radio', 'type', '', get_string('discounttype_amount', 'local_debt'), self::TYPE_AMOUNT),
        ];
        $mform->addGroup($types, 'typegroup', get_string('discounttype', 'local_debt'), \html_writer::empty_tag('br'), false);
        $mform->setDefault('type', self::TYPE_PERCENT);
        $mform->setType('type', PARAM_ALPHA);

        $mform->addElement('float', 'value', get_string('discountvalue', 'local_debt'));
        $mform->addHelpButton('value', 'discountvalue', 'local_debt');

        $mform->addElement('textarea', 'note', get_string('reason', 'local_debt'), ['rows' => 2, 'cols' => 50]);
        $mform->setType('note', PARAM_TEXT);
        $mform->addRule('note', null, 'required', null, 'client');

        $this->add_action_buttons(true, get_string('givediscount', 'local_debt'));
    }

    #[\Override]
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $scope = $data['scope'] ?? '';
        if ($scope === self::SCOPE_FEE) {
            if (!array_key_exists((int) ($data['feeid'] ?? 0), fee::get_menu())) {
                $errors['feeid'] = get_string('required');
            }
        } else if ($scope !== self::SCOPE_ALL) {
            $errors['scopegroup'] = get_string('required');
        } else if (!manager::is_valid_currency($data['currency'] ?? '')) {
            $errors['currency'] = get_string('invalidcurrency', 'local_debt');
        }
        $value = (float) ($data['value'] ?? 0);
        $percent = ($data['type'] ?? '') === self::TYPE_PERCENT;
        if (!is_finite($value) || $value <= 0 || ($percent && $value > 100)) {
            $errors['value'] = get_string($percent ? 'invalidpercent' : 'invalidamount', 'local_debt');
        }
        if (trim($data['note'] ?? '') === '') {
            $errors['note'] = get_string('required');
        }
        return $errors;
    }
}
