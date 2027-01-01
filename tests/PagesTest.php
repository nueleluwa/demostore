<?php

namespace App\Tests;

class PagesTest extends StoreTestCase
{
    public function testAccountPageHasLoginAndSignUpTabs(): void
    {
        foreach (['/login' => 'Log in', '/register' => 'Sign up'] as $url => $activeTab) {
            $this->client->request('GET', $url);

            $this->assertResponseIsSuccessful();
            $this->assertSelectorCount(2, '[role="tab"]');
            $this->assertSelectorTextContains('[role="tab"].active', $activeTab);
            $this->assertSelectorExists('#login-panel input[name="_password"]');
            $this->assertSelectorExists('#signup-panel form[action="/register"]');
        }
    }

    public function testWrongPasswordShowsAnError(): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Log in', ['_username' => 'user@demo.test', '_password' => 'wrong']);
        $this->client->followRedirect();

        $this->assertSelectorTextContains('#login-panel.active .alert-danger', 'Invalid credentials.');
        $this->assertInputValueSame('_username', 'user@demo.test');
    }

    public function testSignUpErrorsOpenTheSignUpTab(): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Create account', [
            'registration[displayName]' => 'Bola',
            'registration[email]' => 'user@demo.test',
            'registration[plainPassword][first]' => 'long-password',
            'registration[plainPassword][second]' => 'long-password',
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('#signup-panel.active .invalid-feedback', 'There is already an account with this email.');
    }

    public function testProductPageShowsFeaturesAndRelatedProducts(): void
    {
        $this->client->request('GET', '/product/ceramic-mug');

        $this->assertSelectorTextContains('main', 'Dishwasher safe');
        $this->assertSelectorTextContains('main', 'More in Homeware');
        $this->assertSelectorCount(2, '.product-card');
    }

    public function testEveryProductPhotoExistsAndIsCredited(): void
    {
        $crawler = $this->client->request('GET', '/photo-credits');

        $this->assertSelectorCount(12, '.credits li');
        $this->assertSelectorCount(12, '.credits a[href^="https://stocksnap.io/photo/"]');

        foreach ($crawler->filter('.credits img')->extract(['src']) as $image) {
            $this->assertFileExists(dirname(__DIR__) . '/public' . $image);
        }
    }

    public function testAdminCannotSaveAnUnsafePhotoLink(): void
    {
        $this->logInAs('admin@demo.test');
        $this->client->request('GET', '/admin/product');
        $this->client->clickLink('Edit');
        $this->client->submitForm('Save', ['product[photoUrl]' => 'javascript:alert(1)']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('.invalid-feedback', 'This value is not a valid URL.');
    }

    public function testAdminCanReadAContactMessage(): void
    {
        $this->client->request('GET', '/contact');
        $this->client->submitForm('Send message', [
            'contact[name]' => 'Bola',
            'contact[email]' => 'bola@demo.test',
            'contact[message]' => 'Is the mug <b>heavy</b>?',
        ]);
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert-success', 'Your message was sent.');

        $this->logInAs('admin@demo.test');
        $this->client->request('GET', '/admin/message');
        $this->assertSelectorTextContains('.review', 'Is the mug <b>heavy</b>?');
    }

    public function testEmptyContactMessageIsRejected(): void
    {
        $this->client->request('GET', '/contact');
        $this->client->submitForm('Send message');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('.invalid-feedback', 'Please enter your name.');
    }

    public function testCustomerCannotReadMessages(): void
    {
        $this->logInAs('user@demo.test');
        $this->client->request('GET', '/admin/message');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testAdminCanChangeACategoryIcon(): void
    {
        $this->logInAs('admin@demo.test');
        $this->client->request('GET', '/admin/category');
        $this->client->clickLink('Edit');
        $this->client->submitForm('Save', ['category[icon]' => 'gift']);
        $this->client->followRedirect();

        $this->assertSelectorExists('tbody .bi-gift');
    }

    public function testFooterLinksWork(): void
    {
        $links = $this->client->request('GET', '/about')->filter('.site-footer a')->extract(['href']);
        $this->assertCount(9, $links);

        foreach ($links as $link) {
            $this->client->request('GET', $link);
            $this->assertLessThan(400, $this->client->getResponse()->getStatusCode(), $link);
        }
    }
}
