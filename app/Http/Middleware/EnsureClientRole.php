<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureClientRole
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check() || auth()->user()->role !== 'client') {
            abort(403, 'Access denied.');
        }

        $client = auth()->user()->clientProfile;

        if (!$client) {
            abort(403, 'No client profile linked to this account.');
        }

        // Force clients in pending_setup to upload Valid ID & create their password first
        if ($client->status === 'pending_setup' && !$request->routeIs('portal.setup', 'portal.setup.store')) {
            return redirect()->route('portal.setup');
        }

        // While awaiting admin verification, restrict billing/payments/tickets routes to dashboard waiting screen
        if (in_array($client->status, ['pending_approval', 'pending_verification'], true)
            && !$request->routeIs('portal.dashboard', 'portal.setup', 'portal.setup.store', 'portal.location.save')) {
            return redirect()->route('portal.dashboard')
                ->with('error', 'Your account is still pending admin approval. Full portal access will unlock once verified.');
        }

        return $next($request);
    }
}
