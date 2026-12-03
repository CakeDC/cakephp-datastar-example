<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Response;

/**
 * @property \App\Model\Table\ContactsTable $Contacts
 * @property \App\Controller\Component\DatastarComponent $Datastar
 */
class ContactsController extends AppController
{
    /**
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();
        $this->loadComponent('Datastar');
    }

    /**
     * Full page: rendered normally, with layout.
     */
    public function index(): void
    {
        $contacts = $this->Contacts->find('search')->all();
        $this->set(compact('contacts'));
    }

    /**
     * Live search. Datastar accepts a plain text/html response and morphs
     * it into the element with the same id, so we just render an element.
     */
    public function search(): ?Response
    {
        $term = (string)($this->Datastar->signals()['q'] ?? '');
        $contacts = $this->Contacts->find('search', term: $term)->all();
        $this->set(compact('contacts'));
        $this->viewBuilder()->disableAutoLayout();

        return $this->render('/element/Contacts/list');
    }

    /**
     * Create a contact from the form signals. Responds with SSE events:
     * on success the refreshed list and a form reset, on failure the errors.
     */
    public function add(): Response
    {
        $this->request->allowMethod('post');
        $signals = $this->Datastar->signals();

        $contact = $this->Contacts->newEntity([
            'name' => $signals['name'] ?? '',
            'email' => $signals['email'] ?? '',
        ]);
        $saved = $this->Contacts->save($contact) !== false;

        $errors = [];
        foreach (['name', 'email'] as $field) {
            $errors[$field] = implode(' ', $contact->getError($field));
        }

        if (!$saved) {
            return $this->Datastar->respond($this->Datastar->patchSignals(['errors' => $errors]));
        }

        $contacts = $this->Contacts->find('search', term: (string)($signals['q'] ?? ''))->all();

        return $this->Datastar->respond(
            $this->Datastar->patchElements($this->Datastar->element('Contacts/list', compact('contacts'))),
            $this->Datastar->patchSignals(['name' => '', 'email' => '', 'errors' => $errors]),
        );
    }

    /**
     * Delete a row: a single event with mode "remove".
     */
    public function delete(int $id): Response
    {
        $this->request->allowMethod('delete');
        $this->Contacts->delete($this->Contacts->get($id));

        return $this->Datastar->respond(
            $this->Datastar->patchElements('', ['selector' => '#contact-' . $id, 'mode' => 'remove']),
        );
    }

    /**
     * A long-running task that streams progress while it works.
     */
    public function recalculate(): Response
    {
        $this->request->allowMethod('post');
        $contacts = $this->Contacts->find()->all()->toList();
        $total = count($contacts);

        return $this->Datastar->stream(function (callable $send) use ($contacts, $total): void {
            // Reset the UI from a previous run.
            $send($this->Datastar->patchSignals(['progress' => 0]));
            $send($this->Datastar->patchElements('<ol id="job-log"></ol>'));
            $send($this->Datastar->patchElements('<p id="job-status"></p>'));
            foreach ($contacts as $i => $contact) {
                usleep(400_000); // pretend this is expensive
                $send($this->Datastar->patchSignals(['progress' => (int)round(($i + 1) / $total * 100)]));
                $send($this->Datastar->patchElements(
                    '<li>Processed ' . h($contact->name) . '</li>',
                    ['selector' => '#job-log', 'mode' => 'append'],
                ));
            }
            $send($this->Datastar->patchElements('<p id="job-status">Done: ' . $total . ' contacts.</p>'));
        });
    }
}
