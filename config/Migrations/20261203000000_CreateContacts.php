<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateContacts extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('contacts')
            ->addColumn('name', 'string', ['limit' => 100, 'null' => false])
            ->addColumn('email', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('created', 'datetime', ['null' => true])
            ->addColumn('modified', 'datetime', ['null' => true])
            ->create();
    }
}
