<?php

namespace App\Http\Controllers;

use App\Services\DivisionScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DivisionScopeController extends Controller
{
    public function update(Request $request, DivisionScope $scope): RedirectResponse
    {
        $data = $request->validate([
            'scope' => ['required', 'string', Rule::in($scope->allowed($request->user()))],
        ]);

        $request->session()->put(DivisionScope::SESSION_KEY, $data['scope']);

        return back();
    }
}
