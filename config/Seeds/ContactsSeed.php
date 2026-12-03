<?php
declare(strict_types=1);

use Migrations\BaseSeed;

class ContactsSeed extends BaseSeed
{
    /**
     * Only seed an empty table, so the DDEV post-start hook can run it every time.
     *
     * @return bool
     */
    public function shouldExecute(): bool
    {
        $row = $this->fetchRow('SELECT COUNT(*) AS total FROM contacts');

        return (int)($row['total'] ?? 0) === 0;
    }

    /**
     * @return void
     */
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');
        $rows = [];
        $names = [
            'Ada Lovelace', 'Alan Turing', 'Grace Hopper', 'Linus Torvalds',
            'Margaret Hamilton', 'Rasmus Lerdorf', 'Barbara Liskov', 'Ken Thompson',
        ];
        foreach ($names as $name) {
            $rows[] = [
                'name' => $name,
                'email' => strtolower(str_replace(' ', '.', $name)) . '@example.com',
                'created' => $now,
                'modified' => $now,
            ];
        }
        $this->table('contacts')->insert($rows)->save();
    }
}
