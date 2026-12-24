<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMessageRequest;
use App\Models\Message;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;

class MessageController extends Controller
{
    public function store(StoreMessageRequest $request): RedirectResponse
    {
        // Allow 3 messages a minute from one visitor, to limit spam.
        $key = 'contact:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 3)) {
            return back()->withErrors(['body' => 'Too many messages. Please try again in a minute.']);
        }

        RateLimiter::hit($key, 60);
        Message::create($request->validated());

        return back();
    }

    public function index()
    {
        return Inertia::render('Messages/Index', [
            'messages' => Message::latest()->latest('id')->get(),
        ]);
    }

    public function markAsRead(Message $message): RedirectResponse
    {
        if (! $message->read_at) {
            $message->forceFill(['read_at' => now()])->save();
        }

        return back();
    }
}