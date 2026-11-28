<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\HelpArticle;
use App\Models\HelpPage;
use App\Models\HelpTopic;
use App\Services\HelpContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HelpController extends Controller
{
    public function edit(HelpContent $helpContent): View
    {
        if (! $helpContent->available()) {
            return view('admin.help.setup');
        }

        return view('admin.help.edit', [
            'page' => HelpPage::findOrFail(1),
            'topics' => HelpTopic::orderBy('position')->orderBy('id')->paginate(15, pageName: 'topics'),
            'articles' => HelpArticle::with('topic')->orderBy('position')->orderBy('id')->paginate(15, pageName: 'articles'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'heading_en' => 'required|string|max:180', 'heading_ar' => 'required|string|max:180',
            'intro_en' => 'required|string|max:500', 'intro_ar' => 'required|string|max:500',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'remove_image' => 'sometimes|boolean',
        ]);
        $page = HelpPage::findOrFail(1);
        unset($data['image'], $data['remove_image']);
        if ($request->boolean('remove_image')) {
            $data['image'] = null;
        }

        $uploaded = null;
        try {
            if ($request->hasFile('image')) {
                $uploaded = $request->file('image')->store('help', 'public');
                abort_if($uploaded === false, 500);
                $data['image'] = $uploaded;
            }
            $this->save($page, $data, 'help.page.saved');
        } catch (\Throwable $exception) {
            if ($uploaded) {
                Storage::disk('public')->delete($uploaded);
            }
            throw $exception;
        }

        return $this->saved(__('Help page saved.'));
    }

    public function topicForm(?HelpTopic $topic = null): View
    {
        return view('admin.help.topic', ['topic' => $topic ?? new HelpTopic(['position' => 100])]);
    }

    public function saveTopic(Request $request, ?HelpTopic $topic = null): RedirectResponse
    {
        $topic ??= new HelpTopic;
        $rules = [
            'label_en' => 'required|string|max:100', 'label_ar' => 'required|string|max:100',
            'position' => 'required|integer|between:0,999', 'published' => 'required|boolean',
        ];
        if (! $topic->exists) {
            $rules['code'] = ['required', 'string', 'max:48', 'regex:/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/', 'unique:help_topics,code'];
        }

        $this->save($topic, $request->validate($rules), 'help.topic.saved');

        return $this->saved(__('Help topic saved.'));
    }

    public function deleteTopic(HelpTopic $topic): RedirectResponse
    {
        $this->delete($topic, 'help.topic.deleted');

        return $this->saved(__('Help topic deleted.'));
    }

    public function articleForm(?HelpArticle $article = null): View
    {
        return view('admin.help.article', [
            'article' => $article ?? new HelpArticle(['position' => (HelpArticle::max('position') ?? 0) + 1]),
            'topics' => HelpTopic::orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function saveArticle(Request $request, ?HelpArticle $article = null): RedirectResponse
    {
        $published = $request->boolean('published');
        $data = $request->validate([
            'help_topic_id' => [Rule::requiredIf($published), 'nullable', 'integer', 'exists:help_topics,id'],
            'title_en' => 'required|string|max:180', 'title_ar' => 'required|string|max:180',
            'text_en' => [Rule::requiredIf($published), 'nullable', 'string', 'max:1500'],
            'text_ar' => [Rule::requiredIf($published), 'nullable', 'string', 'max:1500'],
            'position' => 'required|integer|between:0,999', 'published' => 'required|boolean',
        ]);

        $this->save($article ?? new HelpArticle, $data, 'help.article.saved');

        return $this->saved(__('Help article saved.'));
    }

    public function deleteArticle(HelpArticle $article): RedirectResponse
    {
        $this->delete($article, 'help.article.deleted');

        return $this->saved(__('Help article deleted.'));
    }

    private function save(Model $entry, array $data, string $action): void
    {
        DB::transaction(function () use ($entry, $data, $action) {
            $record = $entry->exists ? $entry->newQuery()->lockForUpdate()->findOrFail($entry->getKey()) : $entry;
            $before = $record->exists ? $record->only(array_keys($data)) : [];
            $record->fill($data)->save();
            AdminAction::record($action, $record, 'Updated Help content.', [
                'before' => $before,
                'after' => $record->only(array_keys($data)),
            ]);
        });
    }

    private function delete(Model $entry, string $action): void
    {
        DB::transaction(function () use ($entry, $action) {
            $record = $entry->newQuery()->lockForUpdate()->findOrFail($entry->getKey());
            AdminAction::record($action, $record, 'Deleted Help content.', ['before' => $record->toArray()]);
            $record->delete();
        });
    }

    private function saved(string $message): RedirectResponse
    {
        return to_route('admin.help.edit')->with('success', $message);
    }
}
