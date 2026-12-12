<?php
namespace verbb\formie\migrations;

use verbb\formie\helpers\Table;

use craft\db\Migration;

class m261212_000000_durable_staged_upload_budgets extends Migration
{
    // Public Methods
    // =========================================================================

    public function safeUp(): bool
    {
        if (!$this->db->columnExists(Table::FORMIE_PENDING_UPLOADS, 'sourceHash')) {
            $this->addColumn(Table::FORMIE_PENDING_UPLOADS, 'sourceHash', $this->char(64));
        }

        if (!$this->db->columnExists(Table::FORMIE_PENDING_UPLOADS, 'size')) {
            $this->addColumn(Table::FORMIE_PENDING_UPLOADS, 'size', $this->bigInteger());
        }

        $this->createIndex(null, Table::FORMIE_PENDING_UPLOADS, ['sourceHash', 'state']);
        $this->createIndex(null, Table::FORMIE_PENDING_UPLOADS, ['formId', 'state']);

        return true;
    }

    public function safeDown(): bool
    {
        return false;
    }
}
