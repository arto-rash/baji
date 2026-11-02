<?php

namespace App\Http\Controllers\Api;

use App\Models\Plan;
use App\Models\User;
use App\Support\Plans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nickname' => ['required', 'string', 'min:2', 'max:40'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'age_group' => ['required', 'in:under_14,14_17,adult'],
            'reader' => ['required', 'in:self,parent,partner,other'],
            'locale' => ['required', 'in:az,ru,en'],
            'accept_terms' => ['accepted'],
        ]);

        unset($data['accept_terms']);
        $data['email'] = strtolower($data['email']);
        $user = User::create($data);
        $user->forceFill(['terms_accepted_at' => now()])->save();

        return response()->json($this->session($user), 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::where('email', strtolower($data['email']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'invalid_credentials']);
        }

        return response()->json($this->session($user));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['ok' => true]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->present($request->user())]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'nickname' => ['sometimes', 'string', 'min:2', 'max:40'],
            'locale' => ['sometimes', 'in:az,ru,en'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        if (isset($data['email'])) {
            abort_if($this->isDemo($user), 403, 'demo_account');
            $data['email'] = strtolower($data['email']);
        }
        $user->update($data);

        return response()->json(['user' => $this->present($user)]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($this->isDemo($user), 403, 'demo_account');

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'wrong_password']);
        }

        $user->update(['password' => $data['password']]);
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return response()->json(['ok' => true]);
    }

    /** Takes the small JPEG the browser resized, as a data URL. */
    public function updateAvatar(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate(['image' => ['required', 'string', 'max:2000000']]);

        $bytes = preg_match('~^data:image/(jpeg|png|webp);base64,~', $data['image'])
            ? base64_decode(substr($data['image'], strpos($data['image'], ',') + 1), true)
            : false;
        $type = $bytes ? (getimagesizefromstring($bytes)[2] ?? null) : null;
        $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$type] ?? null;

        if (! $ext) {
            throw ValidationException::withMessages(['image' => 'invalid_image']);
        }

        $path = 'avatars/'.Str::random(32).'.'.$ext;
        Storage::disk('public')->put($path, $bytes);
        $this->removeAvatar($user);
        $user->update(['avatar' => $path]);

        return response()->json(['user' => $this->present($user)]);
    }

    public function deleteAvatar(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->removeAvatar($user);
        $user->update(['avatar' => null]);

        return response()->json(['user' => $this->present($user)]);
    }

    private function removeAvatar(User $user): void
    {
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }
    }

    private function isDemo(User $user): bool
    {
        return str_ends_with($user->email, '@baji.demo');
    }

    /** Permanent: chats, messages and orders go with the account through foreign keys. */
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user->role !== 'member' || $this->isDemo($user), 403, 'cannot_delete_this_account');

        $this->removeAvatar($user);
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['ok' => true]);
    }

    /** Demo billing: flips the plan with no money moving until a payment provider is connected. */
    public function changePlan(Request $request): JsonResponse
    {
        $data = $request->validate(['plan' => ['required', 'exists:plans,key']]);
        $user = $request->user();
        $user->forceFill([
            'plan' => $data['plan'],
            'plan_renews_at' => Plans::for($user->forceFill(['plan' => $data['plan']]))->price === 0 ? null : now()->addMonth(),
        ])->save();

        return response()->json(['user' => $this->present($user)]);
    }

    public function demoAccounts(Request $request): JsonResponse
    {
        abort_unless(config('baji.demo_logins'), 404);

        $accounts = User::with('consultant')->where('email', 'like', '%@baji.demo')->orderBy('id')->get();
        $plans = Plan::pluck('name', 'key');
        $lang = $this->lang($request);

        return response()->json(['data' => $accounts->map(fn (User $u) => [
            'email' => $u->email,
            'nickname' => $u->nickname,
            'role' => $u->role,
            'plan' => $plans[$u->plan][$lang] ?? $u->plan,
            'age_group' => $u->age_group,
            'kind' => $u->consultant?->kind,
        ])]);
    }

    /** Members start clean each time, so a shared Free account never stays stuck on its chat limit. */
    public function demoLogin(Request $request): JsonResponse
    {
        abort_unless(config('baji.demo_logins'), 404);

        $data = $request->validate(['email' => ['required', 'email', 'ends_with:@baji.demo']]);
        $user = User::where('email', $data['email'])->firstOrFail();
        $plan = config('baji.demo_members')[strstr($user->email, '@', true)] ?? null;

        if ($plan) {
            $user->conversations()->delete();
            $user->orders()->delete();
            $this->removeAvatar($user);
            $user->forceFill(['plan' => $plan, 'plan_renews_at' => null, 'avatar' => null])->save();

            // A few sample months, so the tracker has something to show in a demo.
            $user->periodLogs()->delete();
            foreach ([76, 48, 20] as $daysAgo) {
                $start = now()->subDays($daysAgo);
                $user->periodLogs()->create(['started_on' => $start->toDateString(), 'ended_on' => $start->copy()->addDays(4)->toDateString()]);
            }
        }

        return response()->json($this->session($user));
    }

    private function session(User $user): array
    {
        return ['token' => $user->createToken('web')->plainTextToken, 'user' => $this->present($user)];
    }

    private function present(User $user): array
    {
        $plan = Plans::for($user);

        return [
            'id' => $user->id,
            'nickname' => $user->nickname,
            'email' => $user->email,
            'avatar' => $user->avatar ? '/storage/'.$user->avatar : null,
            'is_demo' => $this->isDemo($user),
            'role' => $user->role,
            'age_group' => $user->age_group,
            'reader' => $user->reader,
            'locale' => $user->locale,
            'plan' => $user->plan,
            'plan_name' => $plan->name[$user->locale] ?? $plan->key,
            'can_gynecologist' => $plan->gynecologist,
            'plan_renews_at' => $user->plan_renews_at?->toDateString(),
            'chats_left' => Plans::chatsLeft($user),
            'consultant_id' => $user->consultant?->id,
        ];
    }
}
