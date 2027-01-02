<?php
/**
 * @author MDITech <mditech.net@gmail.com>
 */

namespace App\Http\Livewire\Tags;

use App\Models\Tag;
use Livewire\Component;
use Illuminate\Support\Facades\Gate;

class Tags extends Component
{
    public $tags, $title, $tag_id;
    public $isOpen = 0;

    public function render()
    {
        $this->tags = Tag::all();
        return view('livewire.tags.tags')->layout('layouts.app');
    }

    public function store()
    {
        Gate::authorize('manage-taxonomy');
        $this->validate([
            'title' => 'required',
        ]);

        Tag::updateOrCreate(['id' => $this->tag_id], [
            'title' => $this->title,
        ]);

        session()->flash('message',
            $this->tag_id ? 'Tag Updated Successfully.' : 'Tag Created Successfully.');

        $this->closeModal();
        $this->resetInputFields();
    }

    public function delete($id)
    {
        Gate::authorize('manage-taxonomy');
        Tag::findOrFail($id)->delete();
        session()->flash('message', 'Tag Deleted Successfully.');
    }

    public function edit($id)
    {
        Gate::authorize('manage-taxonomy');
        $tag = Tag::findOrFail($id);
        $this->tag_id = $id;
        $this->title = $tag->title;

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

    private function resetInputFields(){
        $this->title = '';
        $this->tag_id = '';
    }
}
