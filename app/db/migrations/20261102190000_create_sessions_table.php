<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateSessionsTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('sessions', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'string', ['limit' => 128])
            ->addColumn('data', 'text')
            ->addColumn('expires_at', 'integer', ['signed' => false])
            ->addIndex(['expires_at'])
            ->create();
    }
}
