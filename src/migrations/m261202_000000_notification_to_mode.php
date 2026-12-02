<?php
namespace verbb\formie\migrations;

use verbb\formie\helpers\Table;

use craft\db\Migration;

class m261202_000000_notification_to_mode extends Migration
{
    // Public Methods
    // =========================================================================

    public function safeUp(): bool
    {
        // How Recipient Emails combine with conditional recipients. Existing notifications stay without a mode,
        // so conditional ones keep sending only to matched conditions.
        if (!$this->db->columnExists(Table::FORMIE_NOTIFICATIONS, 'toMode')) {
            $this->addColumn(Table::FORMIE_NOTIFICATIONS, 'toMode', $this->string(20)->after('toConditions'));
        }

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261202_000000_notification_to_mode cannot be reverted.\n";

        return false;
    }
}
