<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    public function index()
    {
        $items = MenuItem::with('parent')->orderBy('location')->orderBy('parent_id')->orderBy('sort_order')->get()->groupBy('location');
        $parents = MenuItem::whereNull('parent_id')->where('location', 'header')->orderBy('sort_order')->get();

        return view('admin.menus.index', compact('items', 'parents'));
    }

    public function store(Request $request)
    {
        $item = MenuItem::create($this->validated($request));
        ActivityLogger::log('menu.created', "Menu item added: {$item->label}", $item);

        return back()->with('success', 'Menu item added.');
    }

    public function update(Request $request, MenuItem $menuItem)
    {
        $menuItem->update($this->validated($request, $menuItem));
        ActivityLogger::log('menu.updated', "Menu item updated: {$menuItem->label}", $menuItem);

        return back()->with('success', 'Menu item updated.');
    }

    public function destroy(MenuItem $menuItem)
    {
        $menuItem->delete();
        ActivityLogger::log('menu.deleted', "Menu item deleted: {$menuItem->label}");

        return back()->with('success', 'Menu item deleted.');
    }

    protected function validated(Request $request, ?MenuItem $item = null): array
    {
        $data = $request->validate([
            'location' => ['required', Rule::in(array_keys(MenuItem::LOCATIONS))],
            'label' => ['required', 'string', 'max:80'],
            'url' => ['required', 'string', 'max:255', 'regex:#^(/|https?://|mailto:|tel:)#i'],
            'parent_id' => ['nullable', 'integer', Rule::exists('menu_items', 'id')->whereNull('parent_id'), Rule::notIn([$item?->id])],
            'new_tab' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], ['url.regex' => 'The link must start with "/" (website page) or with https://, mailto: or tel:']);

        $data['new_tab'] = $request->boolean('new_tab');
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
