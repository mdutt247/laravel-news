<?php

namespace Tests\Feature;

use App\Http\Livewire\Categories\Categories;
use App\Http\Livewire\Categories\Categoryposts;
use App\Http\Livewire\Posts\Posts;
use App\Http\Livewire\Tags\Tagposts;
use App\Http\Livewire\Tags\Tags;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_requires_verified_login(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        foreach (['posts', 'posts/1', 'tags', 'categories', 'tags/1/posts', 'categories/1/posts'] as $path) {
            $this->get('/dashboard/' . $path)->assertRedirect('/login');
        }
        $this->actingAs(User::factory()->create(['email_verified_at' => null]))
            ->get('/dashboard/posts')->assertRedirect('/email/verify');
        $this->get('/email/verify')->assertOk();
    }

    public function test_ownership_and_safe_rendering(): void
    {
        $owner = User::factory()->create();
        $category = Category::create(['title' => 'News', 'color' => 'blue']);
        $tag = Tag::create(['title' => 'Local']);
        $post = Post::create([
            'title' => 'News',
            'content' => '<b>Text</b>',
            'author_id' => $owner->id,
            'category_id' => $category->id
        ]);
        $post->tags()->attach($tag);
        $this->actingAs(User::factory()->create());
        $this->get('/dashboard/posts/' . $post->id)->assertOk()->assertSee('&lt;b&gt;Text&lt;/b&gt;', false);
        foreach (['dashboard', 'dashboard/posts', 'dashboard/categories', 'dashboard/tags', 'user/profile'] as $path) {
            $this->get('/' . $path)->assertOk();
        }
        foreach (
            [
                Posts::class => [],
                Categoryposts::class => ['id' => $category->id],
                Tagposts::class => ['id' => $tag->id]
            ] as $component => $params
        ) {
            Livewire::test($component, $params)->call('delete', $post->id)->assertForbidden();
            Livewire::test($component, $params)->set('post_id', $post->id)->set('title', 'Changed')
                ->set('content', 'Changed')->set('category', $category->id)->call('store')->assertForbidden();
        }
        Livewire::test(Categories::class)->call('delete', $category->id)->assertForbidden();
        Livewire::test(Tags::class)->call('delete', $tag->id)->assertForbidden();
        $this->actingAs(User::factory()->create(['user_type' => 'admin']));
        Livewire::test(Tags::class)->set('title', 'Sports')->call('store')->assertHasNoErrors();
        $this->assertDatabaseHas('tags', ['title' => 'Sports']);
        $this->actingAs($owner);
        Livewire::test(Posts::class)->call('edit', $post->id)->set('title', 'Updated')->call('store')->assertHasNoErrors();
        $this->assertSame('Updated', $post->refresh()->title);
    }

    public function test_api_privacy_and_password_rules(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->getJson('/api/authors/' . $user->id)->assertOk()->assertJsonMissingPath('data.author_email');
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertCreated()->assertJsonStructure(['data' => ['token']])->assertJsonMissingPath('data.author_email');
        $this->getJson('/api/posts')->assertOk()->assertJsonMissingPath('data.0.author.author_email');
        $response = $this->postJson('/api/forgot-password', ['email' => $user->email])->assertStatus(202);
        Notification::assertSentTo($user, ResetPassword::class);
        $this->postJson('/api/forgot-password', ['email' => 'unknown@example.com'])->assertStatus(202)
            ->assertExactJson($response->json());
        $this->postJson('/api/registration', ['password' => 'short1', 'password_confirmation' => 'short1'])
            ->assertJsonValidationErrors('password');
    }

    public function test_reset_links_use_the_configured_origin(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->withHeaders(['Host' => 'other.example', 'X-Forwarded-Proto' => 'https'])
            ->postJson('/api/forgot-password', ['email' => $user->email])->assertStatus(202);
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            return str_starts_with($notification->toMail($user)->actionUrl, config('app.url') . '/reset-password/');
        });
    }
}
