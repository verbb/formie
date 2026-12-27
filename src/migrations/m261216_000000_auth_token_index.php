<?php
namespace verbb\formie\migrations;

use craft\db\Migration;

use verbb\auth\Auth;

/**
 * Runs Auth's pending migrations, which add an index to its token table. Craft only runs plugin migrations on update,
 * so Auth's own only run when a plugin that uses it asks for them.
 */
class m261216_000000_auth_token_index extends Migration
{
    // Public Methods
    // =========================================================================

    public function safeUp(): bool
    {
        Auth::getInstance()->migrator->up();

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261216_000000_auth_token_index cannot be reverted.\n";

        return false;
    }
}
