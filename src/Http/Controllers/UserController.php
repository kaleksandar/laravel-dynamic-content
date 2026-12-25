<?php

namespace DynamicContent\Http\Controllers;

use DynamicContent\Http\Requests\UserRequest;
use DynamicContent\Support\LinkManager;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * List the users.
     */
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(['name', 'email', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $filters = [
            'search' => $validated['search'] ?? '',
            'sort' => $validated['sort'] ?? 'name',
            'direction' => $validated['direction'] ?? 'asc',
        ];

        $users = LinkManager::userModel()::query()
            ->when($filters['search'] !== '', fn ($query) => $query->where(
                fn ($query) => $query
                    ->whereLike('name', "%{$filters['search']}%")
                    ->orWhereLike('email', "%{$filters['search']}%"),
            ))
            ->orderBy($filters['sort'], $filters['direction'])
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $user) => $this->present($user));

        return Inertia::render('dynamic-content/users/Index', [
            'users' => $users,
            'filters' => $filters,
        ]);
    }

    /**
     * Show the form for a new user.
     */
    public function create(): Response
    {
        return Inertia::render('dynamic-content/users/Form', [
            'user' => null,
        ]);
    }

    /**
     * Create a user.
     */
    public function store(UserRequest $request): RedirectResponse
    {
        $user = new (LinkManager::userModel());

        $user->forceFill([
            ...$request->safe()->only(['name', 'email']),
            // Nobody knows this password: the user sets their own through the invitation.
            'password' => Str::random(60),
            'is_admin' => $request->boolean('is_admin'),
        ])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('dynamic-content::messages.user_created')]);

        return to_route('users.edit', $user);
    }

    /**
     * Show the form for an existing user.
     */
    public function edit(string $user): Response
    {
        $user = LinkManager::userModel()::query()->findOrFail($user);

        return Inertia::render('dynamic-content/users/Form', [
            'user' => $this->present($user),
        ]);
    }

    /**
     * Update a user.
     */
    public function update(UserRequest $request, string $user): RedirectResponse
    {
        $user = LinkManager::userModel()::query()->findOrFail($user);

        $user->forceFill($request->safe()->only(['name', 'email']));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        // Admins can't demote themselves, so there is always an admin left.
        if (! $user->is($request->user())) {
            $user->is_admin = $request->boolean('is_admin');
        }

        $user->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('dynamic-content::messages.user_updated')]);

        return to_route('users.index');
    }

    /**
     * Delete a user.
     */
    public function destroy(Request $request, string $user): RedirectResponse
    {
        $user = LinkManager::userModel()::query()->findOrFail($user);

        abort_if($user->is($request->user()), 403, __('dynamic-content::messages.user_delete_self'));

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('dynamic-content::messages.user_deleted')]);

        return back();
    }

    /**
     * The user as shown in the dashboard.
     *
     * @return array<string, mixed>
     */
    private function present(User $user): array
    {
        return $user->only(['id', 'name', 'email', 'is_admin', 'email_verified_at', 'created_at']);
    }
}
