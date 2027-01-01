<?php

namespace App\Tests;

use App\Repository\ReviewRepository;

class ReviewTest extends StoreTestCase
{
    public function testCustomerCanPostAReview(): void
    {
        $this->logInAs('user@demo.test');
        $this->client->request('GET', '/product/ceramic-mug');
        $this->client->submitForm('Post review', ['review[rating]' => 4, 'review[comment]' => 'A very good mug.']);
        $this->client->followRedirect();

        $this->assertSelectorTextContains('.review', 'A very good mug.');
        $this->assertSelectorNotExists('form[name="review"]');
    }

    public function testEmptyReviewIsRejected(): void
    {
        $this->logInAs('user@demo.test');
        $this->client->request('GET', '/product/ceramic-mug');
        $this->client->submitForm('Post review', ['review[comment]' => '']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('.invalid-feedback', 'Please choose a rating.');
    }

    public function testSecondReviewIsRejected(): void
    {
        $this->logInAs('user@demo.test');
        $this->client->request('GET', '/product/ceramic-mug');
        $form = $this->client->getCrawler()->selectButton('Post review')->form(['review[rating]' => 4, 'review[comment]' => 'First review.']);
        $this->client->submit($form);
        $this->client->submit($form);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('.invalid-feedback', 'You have already reviewed this product.');
    }

    public function testAuthorCanEditAndDeleteOwnReview(): void
    {
        $this->logInAs('ada@demo.test');
        $this->client->request('GET', '/review/' . $this->mugReviewId() . '/edit');
        $this->client->submitForm('Save review', ['review[comment]' => 'Changed my mind.']);
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.review', 'Changed my mind.');

        $this->client->submitForm('Delete review');
        $this->client->followRedirect();
        $this->assertSelectorNotExists('.review');
    }

    public function testCustomerCannotChangeSomeoneElsesReview(): void
    {
        $id = $this->mugReviewId();
        $this->logInAs('user@demo.test');

        $this->client->request('GET', '/product/ceramic-mug');
        $this->assertSelectorNotExists('.review a');
        $this->assertSelectorNotExists('.review button');

        $this->client->request('GET', '/review/' . $id . '/edit');
        $this->assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/product/ceramic-mug');
        $this->client->submitForm('Post review', ['review[rating]' => 4, 'review[comment]' => 'My own review.']);
        $this->client->followRedirect();
        $token = $this->client->getCrawler()->filter('.review input[name="_token"]')->attr('value');
        $this->client->request('POST', '/review/' . $id . '/delete', ['_token' => $token]);
        $this->assertResponseStatusCodeSame(403);
    }

    public function testAdminCanDeleteButNotEditAReview(): void
    {
        $this->logInAs('admin@demo.test');
        $this->client->request('GET', '/review/' . $this->mugReviewId() . '/edit');
        $this->assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/product/ceramic-mug');
        $this->client->submitForm('Delete review');
        $this->client->followRedirect();
        $this->assertSelectorNotExists('.review');
    }

    public function testVisitorIsSentToLogin(): void
    {
        $this->client->request('GET', '/review/' . $this->mugReviewId() . '/edit');

        $this->assertResponseRedirects('/login');
    }

    private function mugReviewId(): int
    {
        return static::getContainer()->get(ReviewRepository::class)->findOneBy(['comment' => 'Keeps my tea warm and feels solid in the hand.'])->getId();
    }
}
