<?php

/**
 * app/Controllers/Blog/BlogController.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Controllers\Blog;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\JsonLdBuilder;
use App\Services\SeoMetaBuilder;

/**
 * BlogController class implementation.
 */
final class BlogController
{
    /**
     * Execute the file operation.
     *
     * @return mixed
     */
    private function file(): string
    {
        return dirname(__DIR__, 3) . '/storage/blog/posts.json';
    }

    /**
     * Execute the posts operation.
     *
     * @return mixed
     */
    private function posts(): array
    {
        $posts = is_file($this->file()) ? json_decode((string) file_get_contents($this->file()), true) : [];
        return is_array($posts) ? $posts : [];
    }

    /**
     * Execute the index operation.
     *
     * @return mixed
     */
    public function index(Request $request): Response
    {
        $posts = array_values(array_filter($this->posts(), static fn(array $post): bool => ($post['status'] ?? 'draft') === 'published'));
        return (new Response())->json(['posts' => $posts, 'categories' => [], 'tags' => []]);
    }

    /**
     * Execute the post operation.
     *
     * @return mixed
     */
    public function post(Request $request): Response
    {
        $slug = (string) $request->input('slug', $request->query('slug', ''));
        $post = null;
        foreach ($this->posts() as $candidate) {
            if (($candidate['slug'] ?? '') === $slug) {
                $post = $candidate;
                break;
            }
        }
        if (!is_array($post)) {
            return (new Response())->json(['error' => 'Post not found'], 404);
        }
        $meta = (new SeoMetaBuilder())->build(['title' => $post['title'], 'description' => $post['excerpt']]);
        $jsonLd = (new JsonLdBuilder())->article($post);
        return (new Response())->json(['post' => $post, 'meta' => $meta, 'json_ld' => json_decode($jsonLd, true)]);
    }

    /**
     * Execute the related operation.
     *
     * @return mixed
     */
    public function related(Request $request): Response
    {
        $slug = (string) $request->input('slug', $request->query('slug', ''));
        $category = null;
        foreach ($this->posts() as $post) {
            if (($post['slug'] ?? '') === $slug) {
                $category = $post['category'] ?? null;
                break;
            }
        }
        $related = array_values(array_filter($this->posts(), static fn(array $post) => ($post['slug'] ?? '') !== $slug && ($post['category'] ?? null) === $category));
        return (new Response())->json(['related' => array_slice($related, 0, 5)]);
    }

    /**
     * Execute the save operation.
     *
     * @return mixed
     */
    public function save(Request $request): Response
    {
        $post = (array) $request->input('post', []);
        $title = trim((string) ($post['title'] ?? ''));
        $slug = trim((string) ($post['slug'] ?? ''));
        if ($title === '' || $slug === '' || !preg_match('/^[a-z0-9-]+$/', $slug)) {
            return (new Response())->json(['error' => 'Title and valid slug are required'], 422);
        }
        $posts = $this->posts();
        $post['title'] = $title;
        $post['slug'] = $slug;
        $post['updated_at'] = gmdate(DATE_ATOM);
        $found = false;
        foreach ($posts as &$candidate) {
            if (($candidate['slug'] ?? '') === $slug) {
                $candidate = array_merge($candidate, $post);
                $found = true;
                break;
            }
        }
        unset($candidate);
        if (!$found) {
            $posts[] = $post;
        }
        if (!is_dir(dirname($this->file()))) {
            mkdir(dirname($this->file()), 0700, true);
        }
        file_put_contents($this->file(), json_encode($posts, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        return (new Response())->json(['status' => 'saved', 'slug' => $slug]);
    }
}
