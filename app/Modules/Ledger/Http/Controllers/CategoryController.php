<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Ledger\Data\CategoriesPageData;
use App\Modules\Ledger\Data\CategoryData;
use App\Modules\Ledger\Http\Requests\CategoryRequest;
use App\Modules\Ledger\Models\Category;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class CategoryController extends Controller
{
    public function index(#[CurrentUser] User $user): Response
    {
        return Inertia::render('settings/Categories', new CategoriesPageData(
            categories: CategoryData::listFor($user),
        ));
    }

    public function store(CategoryRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $user->categories()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category added.')]);

        return back();
    }

    public function update(CategoryRequest $request, Category $category, #[CurrentUser] User $user): RedirectResponse
    {
        $this->ensureEditable($category, $user);

        $category->fill($request->validated());

        if ($category->isDirty('name')) {
            $category->translation_key = null;
        }

        $category->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category updated.')]);

        return back();
    }

    public function destroy(Category $category, #[CurrentUser] User $user): RedirectResponse
    {
        $this->ensureEditable($category, $user);

        if ($category->expenses()->exists() || $category->recurringExpenses()->exists()) {
            throw ValidationException::withMessages([
                'category' => __('This category has expenses and cannot be deleted.'),
            ]);
        }

        $category->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category deleted.')]);

        return back();
    }

    private function ensureEditable(Category $category, User $user): void
    {
        abort_unless($category->user_id === $user->id, 404);
        abort_if($category->is_system, 403, __('System categories cannot be changed.'));
    }
}
