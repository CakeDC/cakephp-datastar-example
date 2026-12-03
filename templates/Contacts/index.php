<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Contact> $contacts
 */
$this->assign('title', 'Contacts');
$this->append('css', '<style>
    .results #contact-list { transition: opacity .15s; }
    /* Only dim if the search takes longer than 200ms: no flicker on fast responses. */
    .results.is-searching #contact-list { opacity: .5; transition-delay: .2s; }
</style>');
?>
<div data-signals="{q: '', name: '', email: '', errors: {name: '', email: ''}, progress: 0}">
    <h1>Contacts</h1>

    <input type="search" placeholder="Search by name or email…"
           data-bind:q
           data-indicator:searching
           data-on:input__debounce.300ms="<?= $this->Datastar->get(['action' => 'search']) ?>">

    <div class="results" data-class:is-searching="$searching">
        <?= $this->element('Contacts/list', compact('contacts')) ?>
    </div>

    <h2>Add a contact</h2>
    <form data-on:submit__prevent="<?= $this->Datastar->post(['action' => 'add']) ?>"
          data-indicator:saving>
        <label>Name <input type="text" data-bind:name></label>
        <small class="error" data-text="$errors.name"></small>

        <label>Email <input type="text" data-bind:email></label>
        <small class="error" data-text="$errors.email"></small>

        <button type="submit" data-attr:disabled="$saving">Add</button>
    </form>

    <h2>A long-running job</h2>
    <button data-on:click="<?= $this->Datastar->post(['action' => 'recalculate']) ?>"
            data-indicator:working
            data-attr:disabled="$working">
        Recalculate everything
    </button>
    <progress max="100" data-attr:value="$progress"></progress>
    <span data-text="$progress + '%'"></span>
    <ol id="job-log"></ol>
    <p id="job-status"></p>
</div>
