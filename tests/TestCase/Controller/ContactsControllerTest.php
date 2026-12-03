<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

class ContactsControllerTest extends TestCase
{
    use IntegrationTestTrait;

    protected array $fixtures = ['app.Contacts'];

    /**
     * @return void
     */
    public function testAddShowsValidationErrors(): void
    {
        $this->enableCsrfToken();
        // enableCsrfToken() injects the token into array data, so post the
        // signals as an array: the controller reads them via getData() either way.
        $this->configRequest(['headers' => ['Datastar-Request' => 'true']]);
        $this->post('/contacts/add', ['name' => '', 'email' => 'bad']);

        $this->assertResponseOk();
        $this->assertContentType('text/event-stream');
        $this->assertResponseContains('event: datastar-patch-signals');
        $this->assertResponseContains('Name is required.');
    }

    /**
     * @return void
     */
    public function testSearchReturnsFragment(): void
    {
        $this->get('/contacts/search?datastar=' . urlencode('{"q":"ADA"}'));

        $this->assertResponseOk();
        $this->assertResponseContains('<ul id="contact-list">');
        $this->assertResponseContains('Ada Lovelace');
        $this->assertResponseNotContains('Alan Turing');
    }
}
