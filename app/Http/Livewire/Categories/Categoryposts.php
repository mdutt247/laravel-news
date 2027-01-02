<?php

namespace App\Http\Livewire\Categories;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class Categoryposts extends Component
{
    use WithPagination;

    public $title, $content, $category, $post_id;
    public $tagids = array();
    public $isOpen = 0;

    public $cid;

    public function mount($id)
    {
        $this->cid = $id;
    }

    public function render()
    {
        return view('livewire.posts.posts', [
            'posts' => Post::where('category_id', $this->cid)->orderBy('id', 'desc')->paginate(),
            'categories' => Category::all(),
            'tags' => Tag::all(),
        ])->layout('layouts.app');
    }

    public function store()
    {
        $this->validate([
            'title' => 'required',
            'content' => 'required',
            'category' => 'required|integer|exists:categories,id',
            'post_id' => 'nullable|integer',
            'tagids' => 'array',
            'tagids.*' => 'integer|exists:tags,id',
        ]);

        $post = new Post();
        if ($this->post_id !== null && $this->post_id !== '') {
            $post = Post::findOrFail($this->post_id);
            Gate::authorize('manage-post', $post);
        } else {
            $post->author_id = Auth::id();
        }
        $post->fill([
            'title' => $this->title,
            'content' => $this->content,
            'category_id' => intVal($this->category),
        ])->save();

        if (count($this->tagids) > 0) {

            DB::table('post_tag')->where('post_id', $post->id)->delete();

            foreach ($this->tagids as $tagid) {
                DB::table('post_tag')->insert([
                    'post_id' => $post->id,
                    'tag_id' => intVal($tagid),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        session()->flash(
            'message',
            $this->post_id ? 'Post Updated Successfully.' : 'Post Created Successfully.'
        );

        $this->closeModal();
        $this->resetInputFields();
    }

    public function delete($id)
    {
        $post = Post::findOrFail($id);
        Gate::authorize('manage-post', $post);
        $post->delete();
        session()->flash('message', 'Post Deleted Successfully.');
    }

    public function edit($id)
    {
        $post = Post::with('tags')->findOrFail($id);
        Gate::authorize('manage-post', $post);

        $this->post_id = $id;
        $this->title = $post->title;
        $this->content = $post->content;
        $this->category = $post->category_id;
        $this->tagids = $post->tags->pluck('id');

        $this->openModal();
    }

    public function create()
    {
        $this->resetInputFields();
        $this->openModal();
    }

    public function openModal()
    {
        $this->isOpen = true;
    }

    public function closeModal()
    {
        $this->isOpen = false;
    }

    private function resetInputFields()
    {
        $this->title = '';
        $this->content = '';
        $this->category = null;
        $this->tagids = [];
        $this->post_id = '';
    }
}
