<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

class ContactsFixture extends TestFixture
{
    /**
     * @return void
     */
    public function init(): void
    {
        $this->records = [
            ['name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'created' => '2026-01-01 00:00:00', 'modified' => '2026-01-01 00:00:00'],
            ['name' => 'Alan Turing', 'email' => 'alan@example.com', 'created' => '2026-01-01 00:00:00', 'modified' => '2026-01-01 00:00:00'],
        ];
        parent::init();
    }
}
