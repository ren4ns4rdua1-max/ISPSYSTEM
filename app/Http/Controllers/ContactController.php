<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessageReplyMail;
use App\Models\ContactMessage;
use App\Models\AdminNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function store(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'email'   => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        // Rate limit: max 3 messages per email address
        $count = ContactMessage::countByEmail($validated['email']);
        if ($count >= 3) {
            return response()->json([
                'success' => false,
                'message' => 'You have reached the maximum of 3 messages from this email address.',
            ], 429);
        }

        $msg = ContactMessage::create($validated);

        // Notify admins
        AdminNotification::notifyAdmins(
            'contact_message',
            'New Contact Message',
            "{$validated['name']} ({$validated['email']}) sent a message: " . \Illuminate\Support\Str::limit($validated['message'], 80),
            [
                'contact_message_id' => $msg->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'message' => $validated['message'],
            ]
        );

        return response()->json([
            'success'   => true,
            'message'   => 'Message sent! We\'ll get back to you within 24 hours.',
            'remaining' => 3 - ($count + 1),
        ]);
    }

    // Admin: list all messages
    public function index(): \Illuminate\View\View
    {
        $messages = ContactMessage::with('repliedBy')->latest()->paginate(20);
        $unread   = ContactMessage::where('is_read', false)->count();
        return view('contact.index', compact('messages', 'unread'));
    }

    // Admin: reply to a client's contact message via Gmail
    public function reply(Request $request, ContactMessage $message): \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'subject' => ['nullable', 'string', 'max:255'],
            'reply_message' => ['required', 'string', 'max:5000'],
        ]);

        try {
            Mail::to(trim((string) $message->email))->send(
                new ContactMessageReplyMail(
                    $message,
                    $validated['reply_message'],
                    $validated['subject'] ?? null,
                    auth()->user()?->name
                )
            );
        } catch (\Throwable $e) {
            Log::error('Failed to send contact message Gmail reply: ' . $e->getMessage());

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Could not send Gmail reply. Please check your mail configuration.',
                ], 500);
            }

            return back()->with('error', 'Could not send Gmail reply right now. Please check mail settings.');
        }

        $message->update([
            'reply_message' => $validated['reply_message'],
            'replied_at' => now(),
            'replied_by' => auth()->id(),
            'is_read' => true,
            'read_at' => $message->read_at ?? now(),
        ]);

        AdminNotification::where('user_id', auth()->id())
            ->where('type', 'contact_message')
            ->where('is_read', false)
            ->get()
            ->filter(fn ($n) => (int) ($n->data['contact_message_id'] ?? 0) === (int) $message->id)
            ->each(fn ($n) => $n->markAsRead());

        $successText = "Reply sent to {$message->email} via Gmail!";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successText,
            ]);
        }

        return back()->with('success', $successText);
    }

    // Admin: mark as read
    public function markRead(ContactMessage $message): \Illuminate\Http\JsonResponse
    {
        $message->markAsRead();
        return response()->json(['success' => true]);
    }

    // Admin: delete
    public function destroy(ContactMessage $message): \Illuminate\Http\RedirectResponse
    {
        $message->delete();
        return back()->with('success', 'Message deleted.');
    }
}
