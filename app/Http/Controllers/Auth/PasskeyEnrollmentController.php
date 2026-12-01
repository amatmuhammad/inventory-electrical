<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Laravel\Passkeys\Actions\GenerateRegistrationOptions;
use Laravel\Passkeys\Actions\StorePasskey;
use Laravel\Passkeys\Http\Requests\PasskeyRegistrationRequest;
use Laravel\Passkeys\Support\WebAuthn;

class PasskeyEnrollmentController extends Controller
{
    public function show(Request $request, User $user): View
    {
        abort_unless($user->is_active, 403);

        return view('auth.passkey-enroll', [
            'user' => $user,
            'optionsUrl' => URL::temporarySignedRoute(
                'passkeys.enroll.options',
                now()->addMinutes(30),
                ['user' => $user],
            ),
            'storeUrl' => URL::temporarySignedRoute(
                'passkeys.enroll.store',
                now()->addMinutes(30),
                ['user' => $user],
            ),
        ]);
    }

    public function options(Request $request, User $user, GenerateRegistrationOptions $generate): JsonResponse
    {
        abort_unless($user->is_active, 403);

        $options = $generate($user);

        $request->session()->put('passkey.registration_options', WebAuthn::toJson($options));
        $request->session()->put('passkey.enrollment.user_id', $user->id);

        return response()->json([
            'options' => WebAuthn::toBrowserArray($options),
        ]);
    }

    public function store(
        PasskeyRegistrationRequest $request,
        User $user,
        StorePasskey $store,
    ): JsonResponse {
        abort_unless($user->is_active, 403);
        abort_unless($request->session()->get('passkey.enrollment.user_id') === $user->id, 403);

        $store(
            $user,
            $request->string('name')->toString(),
            $request->credential(),
            $request->registrationOptions(),
        );

        return response()->json([
            'status' => 'passkey-registered',
            'redirect' => route('login', ['enrolled' => 1]),
        ]);
    }
}
