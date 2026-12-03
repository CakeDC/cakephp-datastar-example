<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\Database\Expression\QueryExpression;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class ContactsTable extends Table
{
    /**
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setDisplayField('name');
        $this->addBehavior('Timestamp');
    }

    /**
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->notEmptyString('name', 'Name is required.')
            ->maxLength('name', 100)
            ->email('email', false, 'That does not look like an email address.')
            ->notEmptyString('email', 'Email is required.');
    }

    /**
     * Case-insensitive search on name and email.
     *
     * @param \Cake\ORM\Query\SelectQuery $query The query.
     * @param string $term Search term.
     * @return \Cake\ORM\Query\SelectQuery
     */
    public function findSearch(SelectQuery $query, string $term = ''): SelectQuery
    {
        $term = trim($term);
        if ($term !== '') {
            // LOWER() on both sides: LIKE is case-sensitive on Postgres.
            $like = '%' . mb_strtolower(addcslashes($term, '%_\\')) . '%';
            $query->where(fn(QueryExpression $exp, SelectQuery $q) => $exp->or([
                $exp->like($q->func()->lower(['Contacts.name' => 'identifier']), $like),
                $exp->like($q->func()->lower(['Contacts.email' => 'identifier']), $like),
            ]));
        }

        return $query->orderBy(['Contacts.name' => 'ASC'])->limit(50);
    }
}
