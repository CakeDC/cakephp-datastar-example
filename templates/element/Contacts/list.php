<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Contact> $contacts
 */
?>
<ul id="contact-list">
    <?php foreach ($contacts as $contact): ?>
        <li id="contact-<?= $contact->id ?>">
            <strong><?= h($contact->name) ?></strong> &lt;<?= h($contact->email) ?>&gt;
            <button class="button-clear"
                    data-on:click="<?= $this->Datastar->delete(['action' => 'delete', $contact->id]) ?>">
                delete
            </button>
        </li>
    <?php endforeach; ?>
    <?php if ($contacts->count() === 0): ?>
        <li id="contact-empty"><em>No contacts match.</em></li>
    <?php endif; ?>
</ul>
