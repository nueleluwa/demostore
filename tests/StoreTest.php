<?php

namespace App\Tests;

class StoreTest extends StoreTestCase
{
    public function testHomePageLoads(): void
    {
        $this->client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Good things for ordinary days');
        $this->assertSelectorCount(4, '.product-card');
        $this->assertSelectorCount(4, '.category-tile');
    }

    public function testProductListHasPages(): void
    {
        $this->client->request('GET', '/products');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'All products');
        $this->assertSelectorCount(6, '.product-card');
        $this->assertSelectorCount(2, '.page-item');
    }

    public function testProductCanBeAddedToCart(): void
    {
        $this->client->request('GET', '/product/ceramic-mug');
        $this->client->submitForm('Add to cart', ['quantity' => 2]);
        $this->client->followRedirect();

        $this->assertSelectorTextContains('.alert-success', 'Ceramic Mug was added to your cart.');
        $this->assertSelectorTextContains('tbody', 'Ceramic Mug');
        $this->assertSelectorTextContains('.navbar .badge', '2');
    }

    public function testNormalUserCannotOpenAdmin(): void
    {
        $this->logInAs('user@demo.test');

        $this->client->request('GET', '/admin/product');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testSearchFindsMatchingProducts(): void
    {
        $this->client->request('GET', '/products?q=MUG');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(1, '.product-card');
        $this->assertSelectorTextContains('.product-card', 'Ceramic Mug');
    }

    public function testAdminProductListHasPages(): void
    {
        $this->logInAs('admin@demo.test');
        $this->client->request('GET', '/admin/product?page=2');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(2, 'tbody tr');
        $this->assertSelectorTextContains('.page-item.active', '2');
    }

    public function testVisitorCanSignUp(): void
    {
        $this->client->request('GET', '/register');
        $this->client->submitForm('Create account', [
            'registration[displayName]' => 'Bola',
            'registration[email]' => 'bola@demo.test',
            'registration[plainPassword][first]' => 'long-password',
            'registration[plainPassword][second]' => 'long-password',
        ]);
        $this->client->followRedirect();

        $this->assertSelectorTextContains('.alert-success', 'Your account is ready.');
        $this->assertSelectorTextContains('.navbar', 'Log out');
    }

    public function testCustomerCanBuyAProduct(): void
    {
        $this->logInAs('user@demo.test');
        $this->client->request('GET', '/product/ceramic-mug');
        $this->client->submitForm('Add to cart', ['quantity' => 2]);
        $this->client->request('GET', '/checkout');
        $this->client->submitForm('Place order', [
            'checkout[customerName]' => 'Tolu Example',
            'checkout[address]' => '1 Example Street, Lagos',
            'checkout[phone]' => '+234 800 000 0000',
        ]);
        $this->client->followRedirect();
        $this->client->submitForm('Pay now (demo)');
        $this->client->followRedirect();

        $this->assertSelectorTextContains('.status', 'Paid');
        $this->client->request('GET', '/account/orders');
        $this->assertSelectorTextContains('tbody', '₦5,000.00');
        $this->client->request('GET', '/product/ceramic-mug');
        $this->assertSelectorTextContains('main', '58 in stock');
    }
}
